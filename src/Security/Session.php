<?php

declare(strict_types=1);

namespace Xmke\Xnova\Security;

/**
 * PHP session of the game: cookie-only, strict ids, HttpOnly, SameSite=Lax, Secure over HTTPS,
 * and an end: after IDLE seconds without a request or ABSOLUTE seconds after it started, the
 * session is emptied and gets a new id (a remember-me cookie signs the player in again).
 */
final class Session
{
    public const IDLE = 7200;
    public const ABSOLUTE = 43200;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_start([
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'use_trans_sid' => 0,
            'cookie_lifetime' => 0,
            'cookie_httponly' => 1,
            'cookie_secure' => self::https(),
            'cookie_samesite' => 'Lax',
            // Session files are removed once they cannot be used any more.
            'gc_maxlifetime' => self::IDLE,
        ]);
        self::expire(time());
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
