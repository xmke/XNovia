<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Migration that only adds (and possibly replaces) indexes: ADD lists table => index => columns,
 * DROP lists table => index names made useless by the new ones. Running it again changes nothing.
 * Each index added by the performance work names the statement it serves (see CHANGELOG_PERF.md).
 */
abstract class IndexMigration implements Migration
{
    /** @var array<string, array<string, string>> */
    protected const array ADD = [];

    /** @var array<string, list<string>> */
    protected const array DROP = [];

    public function up(PDO $connection, string $prefix): void
    {
        $lookup = $connection->prepare(
            'SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        foreach (array_unique([...array_keys(static::ADD), ...array_keys(static::DROP)]) as $table) {
            $lookup->execute([$prefix . $table]);
            $existing = $lookup->fetchAll(PDO::FETCH_COLUMN);
            $clauses = [];
            foreach (static::ADD[$table] ?? [] as $name => $columns) {
                if (!in_array($name, $existing, true)) {
                    $clauses[] = "ADD INDEX `{$name}` ({$columns})";
                }
            }
            foreach (static::DROP[$table] ?? [] as $name) {
                if (in_array($name, $existing, true)) {
                    $clauses[] = "DROP INDEX `{$name}`";
                }
            }
            if ($clauses !== []) {
                // One ALTER per table: the table is rebuilt (or the indexes built in place) once.
                $connection->exec("ALTER TABLE `{$prefix}{$table}` " . implode(', ', $clauses));
            }
        }
    }
}
