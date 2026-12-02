<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Core\Database;

/**
 * Multiple account detection: records the addresses of the players and the resources they
 * deliver to each other, and finds the accounts linked by a shared address.
 */
final class MultiAccounts
{
    /** Addresses that many players share without being linked (local machine, unknown). */
    public const IGNORED_ADDRESSES = ['', '127.0.0.1', '::1'];

    /** Called when the online status of a player is written (address changed or interval). */
    public static function recordAddress(int $userId, string $address, int $now): void
    {
        if ($address === '') {
            return;
        }
        Database::query(
            'INSERT INTO {{table}} (universe_id, user_id, ip, first_seen, last_seen, hits) VALUES ({{universe}}, ?, ?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), hits = hits + 1',
            'ip_log', [$userId, mb_substr($address, 0, 45), $now, $now]
        );
    }

    /** Called when a transport delivers resources to the planet of another player. */
    public static function recordTransfer(int $fromUser, int $toUser, float $metal, float $crystal, float $deuterium, int $time): void
    {
        if ($fromUser <= 0 || $toUser <= 0 || $fromUser === $toUser || $metal + $crystal + $deuterium <= 0) {
            return;
        }
        Database::query(
            'INSERT INTO {{table}} (universe_id, from_user, to_user, metal, crystal, deuterium, delivered_at) VALUES ({{universe}}, ?, ?, ?, ?, ?, ?)',
            'resource_transfers', [$fromUser, $toUser, $metal, $crystal, $deuterium, $time]
        );
    }

    /**
     * SQL condition "players a and b were seen on the same address" (aliases of two user ids).
     */
    public static function linkedCondition(string $a, string $b): string
    {
        $ignored = implode(', ', array_map(static fn (string $ip): string => "'" . addslashes($ip) . "'", self::IGNORED_ADDRESSES));
        return "EXISTS (SELECT 1 FROM {{table}}ip_log AS la JOIN {{table}}ip_log AS lb ON lb.universe_id = la.universe_id AND lb.ip = la.ip
                WHERE la.universe_id = {{universe}} AND la.user_id = {$a} AND lb.user_id = {$b} AND la.ip NOT IN ({$ignored}))";
    }
}
