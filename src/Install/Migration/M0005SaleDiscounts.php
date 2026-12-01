<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Sales (Game\Sales): the discount paid for the running research is kept with it, so that
 * cancelling refunds what was paid even when the sale has changed meanwhile. Buildings keep
 * theirs in the construction queue.
 */
final class M0005SaleDiscounts implements Migration
{
    public function id(): string
    {
        return '0005_sale_discounts';
    }

    public function description(): string
    {
        return 'Sales: discount paid for the running research (planets.b_tech_discount)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $statement = $connection->prepare(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $statement->execute([$prefix . 'planets', 'b_tech_discount']);
        if ($statement->fetchColumn() === false) {
            $connection->exec("ALTER TABLE `{$prefix}planets` ADD `b_tech_discount` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `b_tech_id`");
        }
    }
}
