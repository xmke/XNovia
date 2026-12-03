<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Anomaly detection (admin/anomalies) and restoration after a bug: daily points of each player
 * (points_history, first snapshot taken now) and the log of the attacks with the ships lost
 * on each side (combat_log).
 */
final class M0016AnomalyTracking implements Migration
{
    public function id(): string
    {
        return '0016_anomaly_tracking';
    }

    public function description(): string
    {
        return 'Anomaly detection: daily points (points_history) and attack log with the ships lost (combat_log)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}points_history` (
                `universe_id` INT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `taken_at` INT UNSIGNED NOT NULL,
                `total_points` DOUBLE NOT NULL DEFAULT 0,
                `fleet_points` DOUBLE NOT NULL DEFAULT 0,
                PRIMARY KEY (`universe_id`, `user_id`, `taken_at`),
                KEY `points_history_time` (`universe_id`, `taken_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}combat_log` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `fought_at` INT UNSIGNED NOT NULL,
                `attacker_id` BIGINT UNSIGNED NOT NULL,
                `defender_id` BIGINT UNSIGNED NOT NULL,
                `planet_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `start_galaxy` INT NOT NULL DEFAULT 0,
                `start_system` INT NOT NULL DEFAULT 0,
                `start_planet` INT NOT NULL DEFAULT 0,
                `start_type` TINYINT NOT NULL DEFAULT 1,
                `outcome` CHAR(1) NOT NULL DEFAULT '',
                `loot_metal` DOUBLE NOT NULL DEFAULT 0,
                `loot_crystal` DOUBLE NOT NULL DEFAULT 0,
                `loot_deuterium` DOUBLE NOT NULL DEFAULT 0,
                `attacker_lost` TEXT NULL,
                `defender_lost` TEXT NULL,
                `report_rid` VARCHAR(32) NOT NULL DEFAULT '',
                `restored_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `restored_by` VARCHAR(64) NOT NULL DEFAULT '',
                KEY `combat_time` (`universe_id`, `fought_at`),
                KEY `combat_pair` (`universe_id`, `attacker_id`, `planet_id`, `fought_at`),
                KEY `combat_defender` (`universe_id`, `defender_id`, `fought_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $connection->exec(
            "INSERT IGNORE INTO `{$prefix}points_history` (universe_id, user_id, taken_at, total_points, fleet_points)
             SELECT universe_id, id_owner, UNIX_TIMESTAMP(), total_points, fleet_points FROM `{$prefix}statpoints`
             WHERE universe_id > 0 AND stat_type = 1 AND stat_code = 1"
        );
    }
}
