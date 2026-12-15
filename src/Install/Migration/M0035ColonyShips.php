<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

final class M0035ColonyShips implements Migration
{
    public function id(): string
    {
        return '0035_colony_ships';
    }

    public function description(): string
    {
        return 'Remember whether to dismantle surplus colony ships';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $table = $prefix . 'fleets';
        if (!$connection->query("SHOW COLUMNS FROM `$table` LIKE 'fleet_dismantle'")->fetch()) {
            $connection->exec("ALTER TABLE `$table` ADD fleet_dismantle TINYINT NOT NULL DEFAULT 0");
        }
    }
}
