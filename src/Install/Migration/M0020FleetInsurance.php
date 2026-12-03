<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Fleet insurance (Game\Fleet\FleetInsurance): one policy per fleet sent, bought with a premium
 * at departure. value_* hold the cost of the insured ships, payout_* what was refunded after
 * a combat (status claimed).
 */
final class M0020FleetInsurance implements Migration
{
    public function id(): string
    {
        return '0020_fleet_insurance';
    }

    public function description(): string
    {
        return 'Fleet insurance: policies bought when a fleet leaves (fleet_insurances)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}fleet_insurances` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `fleet_id` BIGINT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `planet_id` BIGINT UNSIGNED NOT NULL,
                `rate` SMALLINT UNSIGNED NOT NULL,
                `value_metal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `value_crystal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `value_deuterium` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `premium_metal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `premium_crystal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `premium_deuterium` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `payout_metal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `payout_crystal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `payout_deuterium` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `status` VARCHAR(8) NOT NULL DEFAULT 'active',
                `created_at` INT UNSIGNED NOT NULL,
                `settled_at` INT UNSIGNED NOT NULL DEFAULT 0,
                UNIQUE KEY `insurance_fleet` (`universe_id`, `fleet_id`),
                KEY `insurance_player` (`universe_id`, `user_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
