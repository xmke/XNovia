<?php

declare(strict_types=1);

namespace Xmke\Xnova\Security;

/**
 * PHP session of the game: cookie-only, strict ids, HttpOnly, SameSite=Lax, Secure over HTTPS,
 * and an end: after IDLE seconds without a request or ABSOLUTE seconds after it started, the
 * session is emptied and gets a new id (a remember-me cookie signs the player in again).
 *
 * PHP locks the session file from session_start() to the end of the script, so a long request
 * (statistics rebuild, many queries) would hold every other request of the same browser. The
 * session is read and released at once; the keys the request changed are written at the end,
 * in a short reopening merged with what other requests saved meanwhile.
 */
final class Session
{
    public const IDLE = 7200;
    public const ABSOLUTE = 43200;

    private const OPTIONS = [
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'use_trans_sid' => 0,
        'cookie_lifetime' => 0,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        // Session files are removed once they cannot be used any more.
        'gc_maxlifetime' => self::IDLE,
    ];

    private static bool $started = false;
    /** @var array<string, mixed> Session as saved, to find what the request changed. */
    private static array $saved = [];

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        self::$started = true;
        session_start(self::OPTIONS + ['cookie_secure' => self::https()]);
        self::expire(time());
        Csrf::token();
        self::release();
        // Shutdown functions run before the output buffers are sent: headers are still open.
        ob_start();
        register_shutdown_function(self::save(...));
    }

    /**
     * Lock the session again before session_regenerate_id() or session_destroy(): reads the
     * stored session and applies the changes of this request.
     */
    public static function reopen(): void
    {
        if (!self::$started || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $current = $_SESSION;
        session_start(self::OPTIONS + ['cookie_secure' => self::https(), 'use_strict_mode' => 0]);
        $_SESSION = self::merge($_SESSION, self::$saved, $current);
        self::$saved = $_SESSION;
    }

    /** Write the changes of the request (shutdown function). */
    public static function save(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
            return;
        }
        if (!self::$started || session_id() === '' || $_SESSION === self::$saved || headers_sent()) {
            return;
        }
        self::reopen();
        session_write_close();
    }

    /**
     * Stored session with the keys this request set or removed (from $before to $after).
     *
     * @param array<string, mixed> $stored
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @return array<string, mixed>
     */
    public static function merge(array $stored, array $before, array $after): array
    {
        foreach ($after as $key => $value) {
            if (!array_key_exists($key, $before) || $before[$key] !== $value) {
                $stored[$key] = $value;
            }
        }
        foreach (array_diff_key($before, $after) as $key => $_) {
            unset($stored[$key]);
        }
        return $stored;
    }

    private static function release(): void
    {
        self::$saved = $_SESSION;
        session_write_close();
    }

    /** Empty an expired session and record the activity of a valid one. */
    public static function expire(int $now): void
    {
        $started = (int) ($_SESSION['started_at'] ?? $now);
        $last = (int) ($_SESSION['last_seen'] ?? $now);
        if ($now - $last > self::IDLE || $now - $started > self::ABSOLUTE) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $started = $now;
        }
        $_SESSION['started_at'] = $started;
        $_SESSION['last_seen'] = $now;
    }

    public static function https(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}
