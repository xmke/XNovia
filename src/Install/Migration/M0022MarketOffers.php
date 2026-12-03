<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Player market (Game\Market\Market): offers of one resource against another. The offered
 * amount is held in escrow from the publication (taken from planet_id) until it is delivered or
 * the offer cancelled.
 */
final class M0022MarketOffers implements Migration
{
    public function id(): string
    {
        return '0022_market_offers';
    }

    public function description(): string
    {
        return 'Player market: offers with their resources in escrow (market_offers)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}market_offers` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `seller_id` BIGINT UNSIGNED NOT NULL,
                `planet_id` BIGINT UNSIGNED NOT NULL,
                `offer_resource` VARCHAR(10) NOT NULL,
                `offer_amount` BIGINT UNSIGNED NOT NULL,
                `want_resource` VARCHAR(10) NOT NULL,
                `want_amount` BIGINT UNSIGNED NOT NULL,
                `status` VARCHAR(10) NOT NULL DEFAULT 'open',
                `buyer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `buyer_planet_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL,
                `closed_at` INT UNSIGNED NOT NULL DEFAULT 0,
                KEY `market_open` (`universe_id`, `status`, `offer_resource`),
                KEY `market_seller` (`universe_id`, `seller_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
