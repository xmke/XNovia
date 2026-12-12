<?php

declare(strict_types=1);

/**
 * Background worker of the resources (Game\Planet\ResourceWorker): adds the production of every
 * planet of every universe in real time. The pages only read the resources.
 *
 *   php install/resource-worker.php                    runs until stopped (Ctrl+C, SIGTERM)
 *   php install/resource-worker.php --interval=0.5     tick every half second (default 1)
 *   php install/resource-worker.php --idle-interval=30 planets of absent players every 30 s
 *   php install/resource-worker.php --sweep=300        every rate computed again every 300 s
 *   php install/resource-worker.php --universe=2       one universe only
 *   php install/resource-worker.php --once             one tick, then exit (tests, cron)
 *   php install/resource-worker.php --quiet            errors and start/stop only
 *   php install/resource-worker.php --max-runtime=3600 exits after one hour (a supervisor restarts it)
 *
 * One worker works at a time per database (MySQL lock): others started on other containers or
 * by mistake wait as standbys and take over when it stops. Run it as the account of the web
 * server (it reads and writes the settings cache). The Docker images start it with the
 * container (docker/entrypoint.sh, XNOVIA_WORKER); see help/tech/maintenance.md.
 * Exit code: 0 stopped, 1 error, 2 database migrations pending (--once only; otherwise it waits).
 */

use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Planet\ResourceWorker;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Lobby\Universes;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/constants.php';
require ROOT_PATH . 'includes/vars.php'; // $resource, $reslist, $ProdGrid: production formulas
set_time_limit(0);

$options = getopt('', ['interval:', 'idle-interval:', 'sweep:', 'universe:', 'once', 'quiet', 'max-runtime:']);
$interval = max(0.1, (float) ($options['interval'] ?? 1));
$only = isset($options['universe']) ? (int) $options['universe'] : null;
$once = isset($options['once']);
$quiet = isset($options['quiet']);
$maxRuntime = max(0, (int) ($options['max-runtime'] ?? 0));
$worker = new ResourceWorker(
    idleInterval: max($interval, (float) ($options['idle-interval'] ?? 30)),
    sweepInterval: max(10.0, (float) ($options['sweep'] ?? 300)),
);

$say = static function (string $message, bool $important = false) use ($quiet): void {
    if ($important || !$quiet) {
        fwrite(STDOUT, '[xnovia] ' . date('Y-m-d H:i:s') . ' resource worker: ' . $message . PHP_EOL);
    }
};
$fail = static function (string $message): void {
    fwrite(STDERR, '[xnovia] ' . date('Y-m-d H:i:s') . ' resource worker: ' . $message . PHP_EOL);
};

if (!Config::exists()) {
    $fail('the game is not installed.');
    exit(1);
}

// Stop between two ticks: a tick is a series of short statements, each complete in itself.
$running = true;
$stop = static function () use (&$running): void {
    $running = false;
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

$sleep = static function (float $seconds) use (&$running): void {
    $until = microtime(true) + $seconds;
    while ($running && ($left = $until - microtime(true)) > 0) {
        usleep((int) (min($left, 0.5) * 1e6));
    }
};

$prefix = (string) (Config::installation()['global']['database']['table_prefix'] ?? '');
$lockName = substr('xnovia_resource_worker_' . $prefix, 0, 64);
$hasLock = false;
$universes = [];
$universesAt = 0.0;
$startedAt = microtime(true);
$reportAt = $startedAt;
$ticks = 0;
$credited = 0;
$rates = 0;
$busy = 0.0;
$errors = 0;
$waiting = '';

$say("started (tick {$interval} s).", true);
while ($running) {
    $tickStart = microtime(true);
    try {
        if (!$hasLock) {
            Database::reset();
            ResourceWorker::prepareSession();
            if ((int) Database::fetchColumn('SELECT GET_LOCK(?, 0)', '', [$lockName]) !== 1) {
                if ($waiting !== 'lock') {
                    $say('another worker is running on this database: standing by.', true);
                    $waiting = 'lock';
                }
                $sleep(5);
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
            if ($once) {
                $fail('database migrations are pending: run php install/cli.php first.');
                exit(2);
            }
            if ($waiting !== 'migrations') {
                $say('database migrations are pending (php install/cli.php): waiting.', true);
                $waiting = 'migrations';
            }
            $sleep(10);
            continue;
        }
        if ($waiting !== '') {
            $say('working.', true);
            $waiting = '';
        }

        if ($tickStart - $universesAt >= 60) {
            $universes = [];
            foreach (Universes::all() as $universe) {
                $id = (int) $universe['id'];
                if (($only === null && !Universes::isArchived($universe)) || $id === $only) {
                    $universes[] = $id;
                }
            }
            $universesAt = $tickStart;
        }

        $worker->tick($universes, $tickStart);
        $ticks++;
        $credited += $worker->stats['credited'];
        $rates += $worker->stats['rates'];
        $busy += microtime(true) - $tickStart;
        $errors = 0;
    } catch (Throwable $error) {
        $errors++;
        $hasLock = false;
        $fail(get_class($error) . ': ' . $error->getMessage() . ($error->getPrevious() ? ' (' . $error->getPrevious()->getMessage() . ')' : ''));
        if ($once) {
            exit(1);
        }
        $sleep(min(30, $errors * 2)); // the database may be restarting
        continue;
    }

    if ($once) {
        break;
    }
    $now = microtime(true);
    if ($now - $reportAt >= 300) {
        $say(sprintf('%d ticks, %d planet credits, %d rates computed, %.1f ms per tick.', $ticks, $credited, $rates, $ticks > 0 ? $busy / $ticks * 1000 : 0));
        [$reportAt, $ticks, $credited, $rates, $busy] = [$now, 0, 0, 0, 0.0];
    }
    if ($maxRuntime > 0 && $now - $startedAt >= $maxRuntime) {
        break;
    }
    $sleep($interval - ($now - $tickStart));
}

if ($hasLock) {
    try {
        Database::fetchColumn('SELECT RELEASE_LOCK(?)', '', [$lockName]);
    } catch (Throwable) {
        // The lock goes with the connection anyway.
    }
}
$say('stopped.', true);
exit(0);
