<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use InvalidArgumentException;
use PDO;
use RuntimeException;

/**
 * Tables renamed to clearer English names. Safe to run on any database and any number of times:
 * old table only → renamed; new table only → nothing to do; both (a new empty table created next
 * to the old one) → the empty one is dropped and the old one renamed, so no data is lost.
 */
final class TableRenames
{
    public const RENAMES = [
        'acs' => 'fleet_groups',        // grouped attacks (formerly "Allianz-Kampf-System")
        'iraks' => 'missile_attacks',   // interplanetary missiles in flight
    ];

    /** @return list<string> renames done, e.g. "acs -> fleet_groups" */
    public static function apply(PDO $connection, string $prefix): array
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }
        $done = [];
        foreach (self::RENAMES as $old => $new) {
            $from = $prefix . $old;
            $to = $prefix . $new;
            if (!self::exists($connection, $from)) {
                continue;
            }
            if (self::exists($connection, $to)) {
                if ($connection->query("SELECT 1 FROM `{$to}` LIMIT 1")->fetchColumn() !== false) {
                    throw new RuntimeException("Tables {$from} and {$to} both contain rows: merge them by hand, then drop {$from}.");
                }
                $connection->exec("DROP TABLE `{$to}`");
            }
            $connection->exec("RENAME TABLE `{$from}` TO `{$to}`");
            $done[] = "{$old} -> {$new}";
        }
        return $done;
    }

    private static function exists(PDO $connection, string $table): bool
    {
        $statement = $connection->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $statement->execute([$table]);
        return $statement->fetchColumn() !== false;
    }
}
