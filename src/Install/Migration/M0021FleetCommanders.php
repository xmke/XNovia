<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Fleet commanders (Game\Fleet\FleetCommanders): admirals recruited by a player and assigned to
 * one fleet at a time. attack/speed/fuel hold the skill points spent; captor_id the player who
 * holds a captured commander.
 */
final class M0021FleetCommanders implements Migration
{
    public function id(): string
    {
        return '0021_fleet_commanders';
    }

    public function description(): string
    {
        return 'Fleet commanders: admirals recruited by the players (fleet_commanders)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}fleet_commanders` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `name` VARCHAR(40) NOT NULL,
                `xp` INT UNSIGNED NOT NULL DEFAULT 0,
                `attack` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `speed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `fuel` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `battles` INT UNSIGNED NOT NULL DEFAULT 0,
                `status` VARCHAR(8) NOT NULL DEFAULT 'idle',
                `fleet_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `captor_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `captured_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL,
                KEY `commander_player` (`universe_id`, `user_id`, `status`),
                KEY `commander_fleet` (`universe_id`, `fleet_id`),
                KEY `commander_captor` (`universe_id`, `captor_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
