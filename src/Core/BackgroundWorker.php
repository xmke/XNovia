<?php

declare(strict_types=1);

namespace Xmke\Xnova\Core;

use RuntimeException;
use Throwable;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Lobby\Universes;

/**
 * Loop of a background worker run from the command line (install/resource-worker.php,
 * install/queue-worker.php): one tick every interval over every universe that is not archived,
 * one worker of each kind per database (MySQL lock: others stand by), waits while database
 * migrations are pending, reconnects after a lost connection, stops between two ticks on
 * SIGTERM / Ctrl+C.
 *
 * A tick is a series of short statements, each complete in itself: stopping or crashing the
 * process at any moment leaves the game consistent.
 */
final class BackgroundWorker
{
    /** MySQL errors retried: deadlock, lock wait timeout. */
    private const array RETRY = [1213, 1205];
    /** MySQL/client errors of a lost connection. */
    private const array GONE = [2006, 2013, 4031];

    private bool $running = true;
    private ?WorkerWakeup $wakeup = null;

    public function __construct(
        private readonly string $name,
        private readonly float $interval = 1.0,
        private readonly ?int $only = null,
        private readonly bool $once = false,
        private readonly bool $quiet = false,
        private readonly int $maxRuntime = 0,
    ) {
    }

    /**
     * Options shared by the worker scripts.
     * @param list<string> $extra other long options of the script (getopt syntax)
     * @return array<string, mixed>
     */
    public static function options(array $extra = []): array
    {
        return getopt('', ['interval:', 'universe:', 'once', 'quiet', 'max-runtime:', ...$extra]) ?: [];
    }

    /** Worker configured from the shared options. */
    public static function fromOptions(string $name, array $options): self
    {
        return new self(
            $name,
            max(0.1, (float) ($options['interval'] ?? 1)),
            isset($options['universe']) ? (int) $options['universe'] : null,
            isset($options['once']),
            isset($options['quiet']),
            max(0, (int) ($options['max-runtime'] ?? 0)),
        );
    }

    public function interval(): float
    {
        return $this->interval;
    }

    /** Session settings of a worker's connection (after each new connection). */
    public static function prepareSession(): void
    {
        // A statement locks only the rows it changes.
        Database::query('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED', '');
        // Never stay behind a long transaction of a page: retried at the next tick instead.
        Database::query('SET SESSION innodb_lock_wait_timeout = 5', '');
    }

    /**
     * Runs a statement (or a transaction) again after a deadlock or a lock wait timeout (a few
     * times), or after a lost connection (opened again once). The operation must be safe to run
     * again: a transaction rolled back, or a guarded statement.
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public static function retry(callable $operation): mixed
    {
        $reconnected = false;
        for ($attempt = 1; ; $attempt++) {
            try {
                return $operation();
            } catch (RuntimeException $error) {
                $code = self::driverCode($error);
                if (in_array($code, self::RETRY, true) && $attempt < 4) {
                    usleep(20000 * $attempt);
                    continue;
                }
                if (in_array($code, self::GONE, true) && !$reconnected) {
                    $reconnected = true;
                    Database::reset();
                    self::prepareSession();
                    continue;
                }
                throw $error;
            }
        }
    }

    /** Whether the error is a deadlock or a lock wait timeout (retried, but still lost). */
    public static function isLockConflict(Throwable $error): bool
    {
        return in_array(self::driverCode($error), self::RETRY, true);
    }

    /** MySQL error number of a failed statement (Database wraps the PDOException). */
    public static function driverCode(Throwable $error): int
    {
        for ($cause = $error; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof \PDOException) {
                return (int) ($cause->errorInfo[1] ?? 0);
            }
        }
        return 0;
    }

    /**
     * Runs the loop until stopped.
     * @param callable(list<int>, float): array<string, int|float> $tick one pass over the universes; returns counters
     * @param null|callable(list<int>): (int|float|null) $next earliest Unix timestamp after the pass
     * @return int exit code: 0 stopped, 1 error, 2 migrations pending (--once)
     */
    public function run(callable $tick, bool $recordLastRun = false, ?callable $next = null): int
    {
        if (!Config::exists()) {
            $this->fail('the game is not installed.');
            return 1;
        }
        $this->handleSignals();

        $prefix = (string) (Config::installation()['global']['database']['table_prefix'] ?? '');
        $lockName = self::lockName($this->name, $prefix);
        $hasLock = false;
        $universes = [];
        $universesAt = 0.0;
        $startedAt = microtime(true);
        $reportAt = $startedAt;
        $totals = [];
        $ticks = 0;
        $busy = 0.0;
        $errors = 0;
        $waiting = '';

        $realtime = $next !== null && !$this->once && PHP_OS_FAMILY !== 'Windows';
        $this->say($realtime ? 'started (ReactPHP, Unix socket).' : "started (tick {$this->interval} s).", true);
        while ($this->running) {
            $tickStart = microtime(true);
            $deadline = $tickStart + $this->interval;
            try {
                if (!$hasLock) {
                    $this->closeSocket();
                    Database::reset();
                    self::prepareSession();
                    if ((int) Database::fetchColumn('SELECT GET_LOCK(?, 0)', '', [$lockName]) !== 1) {
                        if ($waiting !== 'lock') {
                            $this->say('another worker is running on this database: standing by.', true);
                            $waiting = 'lock';
                        }
                        $this->sleep(5);
                        continue;
                    }
                    $hasLock = true;
                }
                // The lock belongs to the connection: lost with it (reconnection after an error).
                if ((int) Database::fetchColumn('SELECT IS_USED_LOCK(?) = CONNECTION_ID()', '', [$lockName]) !== 1) {
                    $hasLock = false;
                    continue;
                }

                Config::forgetMemory();
                if (Migrator::isPending(Config::forUniverse(0))) {
                    if ($this->once) {
                        $this->fail('database migrations are pending: run php install/cli.php first.');
                        return 2;
                    }
                    if ($waiting !== 'migrations') {
                        $this->say('database migrations are pending (php install/cli.php): waiting.', true);
                        $waiting = 'migrations';
                    }
                    $this->sleep(10);
                    continue;
                }
                if ($waiting !== '') {
                    $this->say('working.', true);
                    $waiting = '';
                }

                if ($tickStart - $universesAt >= 60) {
                    $universes = [];
                    foreach (Universes::all() as $universe) {
                        $id = (int) $universe['id'];
                        if (($this->only === null && !Universes::isArchived($universe)) || $id === $this->only) {
                            $universes[] = $id;
                        }
                    }
                    $universesAt = $tickStart;
                }

                if ($realtime) {
                    $this->wakeup ??= new WorkerWakeup($this->name);
                }
                foreach ($tick($universes, $tickStart) as $key => $value) {
                    $totals[$key] = ($totals[$key] ?? 0) + $value;
                }
                if ($realtime) {
                    // Bound recovery time for missed notifications and refresh the heartbeat.
                    $deadline = min($tickStart + (getenv('XNOVIA_DISTRIBUTED') === '1' ? 1 : 30), $next($universes) ?? INF);
                }
                if ($recordLastRun) {
                    $completedAt = time();
                    foreach ($universes as $universe) {
                        $file = self::lastRunFile($this->name, $universe);
                        if (!@touch($file, $completedAt)) {
                            $this->fail("could not record the last run for universe {$universe}.");
                        }
                    }
                }
                $ticks++;
                $busy += microtime(true) - $tickStart;
                $errors = 0;
            } catch (Throwable $error) {
                // An SQL error was logged with its codes and statement under the reference of its message.
                $database = DatabaseException::find($error);
                $this->fail($database !== null ? "SQL error [{$database->reference}] {$database->summary()}"
                    : get_class($error) . ': ' . $error->getMessage() . ($error->getPrevious() ? ' (' . $error->getPrevious()->getMessage() . ')' : ''));
                if ($this->once) {
                    return 1;
                }
                if (!self::isLockConflict($error)) {
                    $errors++;
                    $hasLock = false;
                    $this->sleep(min(30, $errors * 2)); // the database may be restarting
                    continue;
                }
                // A row held too long by another transaction: the connection and the worker's
                // lock are sound, so neither is dropped (a new connection, the lock taken again
                // and a pause cost seconds without any tick); the next tick runs on time.
            }

            if ($this->once) {
                break;
            }
            $now = microtime(true);
            if ($now - $reportAt >= 300) {
                $counters = implode(', ', array_map(static fn (string $key, int|float $value): string => "{$value} {$key}", array_keys($totals), $totals));
                $this->say(sprintf('%d ticks, %s, %.1f ms per tick.', $ticks, $counters !== '' ? $counters : 'nothing done', $ticks > 0 ? $busy / $ticks * 1000 : 0));
                [$reportAt, $ticks, $totals, $busy] = [$now, 0, [], 0.0];
            }
            if ($this->maxRuntime > 0 && $now - $startedAt >= $this->maxRuntime) {
                break;
            }
            if ($this->wakeup && $this->running) {
                $delay = $deadline > $now ? $deadline - $now : 0.05;
                if ($this->maxRuntime > 0) {
                    $delay = min($delay, $startedAt + $this->maxRuntime - $now);
                }
                $this->wakeup->wait($delay);
            } else {
                $this->sleep($this->interval - ($now - $tickStart));
            }
        }

        $this->closeSocket();
        if ($hasLock) {
            try {
                Database::fetchColumn('SELECT RELEASE_LOCK(?)', '', [$lockName]);
            } catch (Throwable) {
                // The lock goes with the connection anyway.
            }
        }
        $this->say('stopped.', true);
        return 0;
    }

    /** MySQL lock held by the running worker of this kind (the administration reads it). */
    public static function lockName(string $name, string $prefix): string
    {
        return substr("xnovia_{$name}_" . $prefix, 0, 64);
    }

    /** Whether a worker of this kind runs on the database of the game. */
    public static function isRunning(string $name): bool
    {
        $prefix = (string) (Config::installation()['global']['database']['table_prefix'] ?? '');
        return Database::fetchColumn('SELECT IS_USED_LOCK(?)', '', [self::lockName($name, $prefix)]) !== null;
    }

    public static function lastRun(string $name, int $universe): int
    {
        $file = self::lastRunFile($name, $universe);
        clearstatcache(false, $file);
        return (int) @filemtime($file);
    }

    private static function lastRunFile(string $name, int $universe): string
    {
        return dirname(__DIR__, 2) . "/cache/{$name}-{$universe}.heartbeat";
    }

    private function closeSocket(): void
    {
        $this->wakeup?->close();
        $this->wakeup = null;
    }

    private function handleSignals(): void
    {
        $stop = function (): void {
            $this->running = false;
            $this->wakeup?->stop();
        };
        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, $stop);
            pcntl_signal(SIGINT, $stop);
        } elseif (function_exists('sapi_windows_set_ctrl_handler')) {
            sapi_windows_set_ctrl_handler(static function (int $event) use ($stop): void {
                $stop();
            });
        }
    }

    private function sleep(float $seconds): void
    {
        $until = microtime(true) + $seconds;
        while ($this->running && ($left = $until - microtime(true)) > 0) {
            usleep((int) (min($left, 0.5) * 1e6));
        }
    }

    private function say(string $message, bool $important = false): void
    {
        if ($important || !$this->quiet) {
            fwrite(STDOUT, '[xnovia] ' . date('Y-m-d H:i:s') . " {$this->label()}: {$message}" . PHP_EOL);
        }
    }

    private function fail(string $message): void
    {
        fwrite(STDERR, '[xnovia] ' . date('Y-m-d H:i:s') . " {$this->label()}: {$message}" . PHP_EOL);
    }

    private function label(): string
    {
        return str_replace('_', ' ', $this->name);
    }
}
