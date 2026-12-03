<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Convoys of the player market (Game\Market\Convoys): each accepted offer sends two fleets of
 * large cargos owned by nobody (fleet_owner 0, mission 12), one per side. The row keeps the
 * delivery after the fleet is gone: amount loaded, amount delivered, status.
 */
final class M0023MarketConvoys implements Migration
{
    public function id(): string
    {
        return '0023_market_convoys';
    }

    public function description(): string
    {
        return 'Player market: convoys carrying the goods of the accepted offers (market_convoys)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}market_convoys` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `fleet_id` BIGINT UNSIGNED NOT NULL,
                `offer_id` BIGINT UNSIGNED NOT NULL,
                `sender_id` BIGINT UNSIGNED NOT NULL,
                `recipient_id` BIGINT UNSIGNED NOT NULL,
                `recipient_planet_id` BIGINT UNSIGNED NOT NULL,
                `resource` VARCHAR(10) NOT NULL,
                `amount` BIGINT UNSIGNED NOT NULL,
                `delivered` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `status` VARCHAR(10) NOT NULL DEFAULT 'transit',
                `departed_at` INT UNSIGNED NOT NULL,
                `arrival_at` INT UNSIGNED NOT NULL,
                UNIQUE KEY `convoy_fleet` (`universe_id`, `fleet_id`),
                KEY `convoy_status` (`universe_id`, `status`, `arrival_at`),
                KEY `convoy_offer` (`universe_id`, `offer_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
