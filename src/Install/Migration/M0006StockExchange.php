<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Stock exchange (Game\StockExchange): one savings account per planet. The amounts earn the
 * daily rate at each close; the *_pending amounts were deposited since the last close and only
 * earn from the next one. last_* hold the dividends of the last close (or closes caught up).
 */
final class M0006StockExchange implements Migration
{
    public function id(): string
    {
        return '0006_stock_exchange';
    }

    public function description(): string
    {
        return 'Stock exchange: savings accounts of the planets (stock_accounts)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}stock_accounts` (
                `universe_id` INT UNSIGNED NOT NULL,
                `planet_id` BIGINT UNSIGNED NOT NULL,
                `owner_id` BIGINT UNSIGNED NOT NULL,
                `metal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `crystal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `deuterium` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `metal_pending` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `crystal_pending` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `deuterium_pending` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `opened_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_metal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `last_crystal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `last_deuterium` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`universe_id`, `planet_id`),
                KEY `stock_owner` (`universe_id`, `owner_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
