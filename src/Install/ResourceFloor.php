<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use InvalidArgumentException;
use PDO;

/**
 * Metal, crystal and deuterium never below zero, whatever the code does: negative values are
 * repaired, then triggers raise any negative value written to 0 (planets and moons, debris
 * fields, fleet cargo). Safe to run any number of times.
 */
final class ResourceFloor
{
    /** table => resource columns */
    public const COLUMNS = [
        'planets' => ['metal', 'crystal', 'deuterium'],
        'galaxy' => ['metal', 'crystal'],
        'fleets' => ['fleet_resource_metal', 'fleet_resource_crystal', 'fleet_resource_deuterium'],
    ];

    /** @return int rows repaired */
    public static function apply(PDO $connection, string $prefix): int
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }
        $repaired = 0;
        foreach (self::COLUMNS as $table => $columns) {
            $set = implode(', ', array_map(static fn (string $c): string => "`{$c}` = GREATEST(`{$c}`, 0)", $columns));
            $where = implode(' OR ', array_map(static fn (string $c): string => "`{$c}` < 0", $columns));
            $repaired += (int) $connection->exec("UPDATE `{$prefix}{$table}` SET {$set} WHERE {$where}");

            $floor = implode(', ', array_map(static fn (string $c): string => "NEW.`{$c}` = GREATEST(NEW.`{$c}`, 0)", $columns));
            foreach (['INSERT' => 'ins', 'UPDATE' => 'upd'] as $event => $suffix) {
                $trigger = "{$prefix}{$table}_resources_floor_{$suffix}";
                $connection->exec("DROP TRIGGER IF EXISTS `{$trigger}`");
                $connection->exec("CREATE TRIGGER `{$trigger}` BEFORE {$event} ON `{$prefix}{$table}` FOR EACH ROW SET {$floor}");
            }
        }
        return $repaired;
    }
}
