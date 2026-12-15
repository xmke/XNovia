<?php

declare(strict_types=1);

namespace Xmke\Xnova\Core;

use React\EventLoop\StreamSelectLoop;
use RuntimeException;

/** A datagram only means "read the schedule again". MySQL owns all event data. */
final class WorkerWakeup
{
    private readonly StreamSelectLoop $loop;
    /** @var resource */
    private $socket;
    private static ?string $listening = null;
    /** @var array<string, true> */
    private static array $pending = [];
    private static bool $invalidate = false;

    private static function path(string $name): string
    {
        return dirname(__DIR__, 2) . "/cache/$name.sock";
    }

    /** Bind only after acquiring the database lock, before reading any deadlines. */
    public function __construct(private readonly string $name)
    {
        $path = self::path($name);
        if (@filetype($path) === 'socket') {
            unlink($path);
        }
        $socket = stream_socket_server("udg://$path", $errno, $error, STREAM_SERVER_BIND);
        if (!$socket) {
            throw new RuntimeException("Cannot bind $path: $error");
        }
        chmod($path, 0600);
        stream_set_blocking($socket, false);
        $this->socket = $socket;
        self::$listening = $name;
        $this->loop = new StreamSelectLoop();
        $this->loop->addReadStream($socket, function ($stream): void {
            // Coalesce bursts, but never starve the next database pass.
            for ($i = 0; $i < 64 && @stream_socket_recvfrom($stream, 1) !== false; $i++) {
            }
            $this->stop();
        });
    }

    public function wait(float $seconds): void
    {
        $timer = $this->loop->addTimer(max(0.001, $seconds), $this->stop(...));
        $this->loop->run();
        $this->loop->cancelTimer($timer);
    }

    public function stop(): void
    {
        $this->loop->stop();
    }

    public function close(): void
    {
        $this->loop->removeReadStream($this->socket);
        fclose($this->socket);
        @unlink(self::path($this->name));
        self::$listening = null;
    }

    public static function changed(string $table, string $sql, bool $transaction): void
    {
        if (in_array($table, ['config', 'game_events'], true)) {
            self::$invalidate = true;
        }
        if (in_array($table, ['config', 'game_events'], true)
            || ($table === 'planets' && preg_match('/^\s*INSERT/i', $sql))
            || str_contains($sql, 'production_dirty = production_dirty + 1')) {
            self::signal('resource_worker', $transaction);
        }
        if (in_array($table, ['config', 'game_events'], true)
            || preg_match('/\b(rpg_technocrat|rpg_defender)\b/i', $sql)) {
            self::signal('queue_worker', $transaction);
        }
        if (in_array($table, ['fleets', 'missile_attacks'], true)
            || ($table === '' && preg_match('/{{table}}(fleets|missile_attacks)\b/i', $sql))) {
            self::signal('fleet_worker', $transaction);
        } elseif (($table === 'planets' || $table === '')
            && preg_match('/\b(shipyard_due|b_(building|tech|hangar)(_id)?)\x60?\s*=/i', $sql)) {
            self::signal('queue_worker', $transaction);
        }
    }

    private static function signal(string $name, bool $transaction): void
    {
        if ($name === self::$listening && !$transaction && self::$invalidate) {
            self::finish(true);
        }
        if ($name !== self::$listening) {
            self::$pending[$name] = true;
            if (!$transaction) {
                self::finish(true);
            }
        }
    }

    public static function finish(bool $commit): void
    {
        if (self::$invalidate) {
            self::$invalidate = false;
            if ($commit) {
                Config::forgetCache();
            }
        }
        $pending = self::$pending;
        self::$pending = [];
        if (!$commit || !function_exists('stream_socket_client') || PHP_OS_FAMILY === 'Windows') {
            return;
        }
        foreach ($pending as $name => $_) {
            $socket = @stream_socket_client('udg://' . self::path($name), $errno, $error, 0.05);
            if ($socket) {
                stream_set_blocking($socket, false);
                @fwrite($socket, '1');
                fclose($socket);
            }
        }
    }
}
