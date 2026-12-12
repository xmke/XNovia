<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Production per hour and energy of the planets in BIGINT: with a high resource or energy
 * multiplier (or high levels), the values computed by the resource worker go past the 2^31
 * of the former INT columns and the worker stopped on "Out of range value".
 */
final class M0029WideProduction implements Migration
{
    private const array COLUMNS = ['metal_perhour', 'crystal_perhour', 'deuterium_perhour', 'energy_used', 'energy_max'];

    public function id(): string
    {
        return '0029_wide_production';
    }

    public function description(): string
    {
        return 'Production per hour and energy in BIGINT (planets)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $table = "{$prefix}planets";
        $statement = $connection->prepare(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND DATA_TYPE <> 'bigint'"
        );
        $statement->execute([$table]);
        $narrow = array_intersect(self::COLUMNS, $statement->fetchAll(PDO::FETCH_COLUMN));
        if ($narrow === []) {
            return;
        }
        $clauses = array_map(static fn (string $column) => "MODIFY `{$column}` BIGINT NOT NULL DEFAULT 0", $narrow);
        $connection->exec("ALTER TABLE `{$table}` " . implode(', ', $clauses));
    }
}
