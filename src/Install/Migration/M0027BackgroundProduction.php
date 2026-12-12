<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Resources produced by the background worker (install/resource-worker.php) instead of the pages:
 *
 * - produced_at: time (with microseconds) up to which the resources of the planet are counted.
 *   last_update stays the activity time shown by the galaxy and the administration.
 * - metal_rate, crystal_rate, deuterium_rate: production per second, energy and basic income
 *   included, computed by the worker from the buildings, officers and settings.
 * - production_dirty: above 0 when something that changes the production (a level, a
 *   percentage, an officer...) changed since the rates were computed. The pages add 1, the
 *   worker computes the rates again and clears it only when nobody added to it meanwhile.
 *   1 for every planet here and for a new planet: the worker computes all of them first.
 */
final class M0027BackgroundProduction implements Migration
{
    public function id(): string
    {
        return '0027_background_production';
    }

    public function description(): string
    {
        return 'Resources produced by the background worker: produced_at, rates per second, production_dirty (planets)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $table = "{$prefix}planets";
        $statement = $connection->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $statement->execute([$table]);
        $present = $statement->fetchAll(PDO::FETCH_COLUMN);
        $columns = [
            'produced_at' => 'DOUBLE NOT NULL DEFAULT 0',
            'metal_rate' => 'DOUBLE NOT NULL DEFAULT 0',
            'crystal_rate' => 'DOUBLE NOT NULL DEFAULT 0',
            'deuterium_rate' => 'DOUBLE NOT NULL DEFAULT 0',
            'production_dirty' => 'INT UNSIGNED NOT NULL DEFAULT 1',
        ];
        $clauses = [];
        foreach ($columns as $name => $definition) {
            if (!in_array($name, $present, true)) {
                $clauses[] = "ADD `{$name}` {$definition}";
            }
        }
        $index = $connection->prepare(
            "SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = 'planet_production_dirty'"
        );
        $index->execute([$table]);
        if ($index->fetchColumn() === false) {
            $clauses[] = 'ADD INDEX `planet_production_dirty` (universe_id, production_dirty)';
        }
        if ($clauses !== []) {
            $connection->exec("ALTER TABLE `{$table}` " . implode(', ', $clauses));
        }
        // Production counted from the last time a page brought the planet up to date.
        $connection->exec("UPDATE `{$table}` SET produced_at = COALESCE(last_update, 0), production_dirty = 1 WHERE produced_at = 0");
    }
}
