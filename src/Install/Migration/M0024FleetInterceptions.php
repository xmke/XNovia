<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Interception of the market convoys (Game\Market\Interception): fleets.fleet_target_fleet holds
 * the convoy an intercepting fleet (mission 11) lies in wait for.
 */
final class M0024FleetInterceptions implements Migration
{
    public function id(): string
    {
        return '0024_fleet_interceptions';
    }

    public function description(): string
    {
        return 'Interception of the market convoys: convoy aimed at by a fleet (fleets.fleet_target_fleet)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $statement = $connection->prepare(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $statement->execute([$prefix . 'fleets', 'fleet_target_fleet']);
        if ($statement->fetchColumn() === false) {
            $connection->exec(
                "ALTER TABLE `{$prefix}fleets` ADD `fleet_target_fleet` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                 ADD KEY `fleet_target_fleet` (`universe_id`, `fleet_target_fleet`)"
            );
        }
    }
}
