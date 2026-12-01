<?php

declare(strict_types=1);

namespace Xmke\Xnova\Security;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\View\Page;

/**
 * Fixed-window counters (table auth_attempts) for sign-in and the other sensitive actions.
 * Keys are hashed, so no username or address is stored in clear.
 */
final class RateLimit
{
    /**
     * Count one attempt in every bucket; false when one of them is over its limit.
     *
     * @param array<string, int> $buckets "action:subject" => attempts allowed per window
     */
    public static function hit(array $buckets, int $window = 900): bool
    {
        $limits = [];
        foreach ($buckets as $key => $limit) {
            $limits[hash('sha256', $key)] = $limit;
        }
        // Same lock order in every request: no deadlock between concurrent attempts.
        ksort($limits);
        $now = time();
        if (random_int(1, 100) === 1) {
            Database::query('DELETE FROM {{table}} WHERE expires_at <= ? LIMIT 500', 'auth_attempts', [$now]);
        }
        return Database::transaction(static function () use ($limits, $now, $window): bool {
            $allowed = true;
            foreach ($limits as $bucket => $limit) {
                Database::query(
                    'INSERT INTO {{table}} (bucket, attempts, expires_at) VALUES (?, 1, ?)
                     ON DUPLICATE KEY UPDATE
                     attempts = IF(expires_at <= ?, 1, LEAST(attempts + 1, ?)),
                     expires_at = IF(expires_at <= ?, ?, expires_at)',
                    'auth_attempts', [$bucket, $now + $window, $now, $limit + 1, $now, $now + $window]
                );
                $row = Database::fetch('SELECT attempts FROM {{table}} WHERE bucket = ?', 'auth_attempts', [$bucket]);
                $allowed = $allowed && (int) $row['attempts'] <= $limit;
            }
            return $allowed;
        });
    }

    /** Address of the client, part of the per-address buckets. */
    public static function address(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /** HTTP 429 with the "too many attempts" page. */
    public static function refuse(int $retryAfter = 900): never
    {
        global $lang;
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        Page::message($lang['sys_too_many_requests'] ?? 'Too many attempts, please try again later.', $lang['sys_too_many_requests_title'] ?? 'Error');
    }
}
