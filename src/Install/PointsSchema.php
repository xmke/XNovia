<?php

// Installer code moved from install/: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Install;

use PDO;
use InvalidArgumentException;

/**
 * Statistics columns and settings of the points updated with each game event.
 */
final class PointsSchema
{
    /**
     * Points are kept up to date by each game event instead of the statistics builder:
     * they become fractional (DOUBLE) and the ranking refresh settings are added.
     * Existing points are recalculated once by the game (points_version).
     */
    public static function install(PDO $connection, string $prefix): void
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }

        $types = $connection->prepare(
            "SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME LIKE '%\\_points'"
        );
        $types->execute([$prefix . 'statpoints']);
        $changes = [];
        foreach ($types->fetchAll(PDO::FETCH_KEY_PAIR) as $column => $type) {
            if (strtolower($type) !== 'double') {
                $changes[] = "MODIFY `{$column}` DOUBLE NOT NULL DEFAULT 0";
            }
        }
        if ($changes !== []) {
            $connection->exec("ALTER TABLE `{$prefix}statpoints` " . implode(', ', $changes));
        }

        // Upgraded games recalculate their points once (points_version 0); new games start at 1.
        $hasPlayers = $connection->query("SELECT 1 FROM `{$prefix}users` LIMIT 1")->fetchColumn() !== false;
        $defaults = ['stats' => '', 'stats_ranked_at' => '0', 'stats_snapshot_at' => '0', 'points_version' => $hasPlayers ? '0' : '1'];
        $exists = $connection->prepare("SELECT 1 FROM `{$prefix}config` WHERE config_name = ?");
        $insert = $connection->prepare("INSERT INTO `{$prefix}config` (config_name, config_value) VALUES (?, ?)");
        foreach ($defaults as $name => $value) {
            $exists->execute([$name]);
            if ($exists->fetchColumn() === false) {
                $insert->execute([$name, $value]);
            }
        }
    }
}
