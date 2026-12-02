<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Multiple account detection (Admin\MultiAccounts): history of the addresses of each player
 * (ip_log, filled from the last address of the players) and log of the resources delivered
 * by a player to another one (resource_transfers).
 */
final class M0015MultiAccountTracking implements Migration
{
    public function id(): string
    {
        return '0015_multi_account_tracking';
    }

    public function description(): string
    {
        return 'Multiple account detection: address history (ip_log) and resource transfers (resource_transfers)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}ip_log` (
                `universe_id` INT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `ip` VARCHAR(45) NOT NULL,
                `first_seen` INT UNSIGNED NOT NULL,
                `last_seen` INT UNSIGNED NOT NULL,
                `hits` INT UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`universe_id`, `user_id`, `ip`),
                KEY `ip_log_ip` (`universe_id`, `ip`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}resource_transfers` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `from_user` BIGINT UNSIGNED NOT NULL,
                `to_user` BIGINT UNSIGNED NOT NULL,
                `metal` DOUBLE NOT NULL DEFAULT 0,
                `crystal` DOUBLE NOT NULL DEFAULT 0,
                `deuterium` DOUBLE NOT NULL DEFAULT 0,
                `delivered_at` INT UNSIGNED NOT NULL,
                KEY `transfer_pair` (`universe_id`, `from_user`, `to_user`),
                KEY `transfer_time` (`universe_id`, `delivered_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $connection->exec(
            "INSERT IGNORE INTO `{$prefix}ip_log` (universe_id, user_id, ip, first_seen, last_seen, hits)
             SELECT universe_id, id, user_lastip, GREATEST(register_time, 0), GREATEST(onlinetime, 0), 1
             FROM `{$prefix}users` WHERE universe_id > 0 AND user_lastip <> ''"
        );
    }
}
