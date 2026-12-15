<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

final class M0033ShipyardDeadline implements Migration
{
    public function id(): string
    {
        return '0033_shipyard_deadline';
    }

    public function description(): string
    {
        return 'Index shipyard completion times';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $table = $prefix . 'planets';
        if (!$connection->query("SHOW COLUMNS FROM `$table` LIKE 'shipyard_due'")->fetch()) {
            $connection->exec("ALTER TABLE `$table` ADD shipyard_due BIGINT NULL,
                ADD INDEX shipyard_schedule (universe_id, destroyed, shipyard_due)");
        }
        $connection->exec("UPDATE `$table` SET shipyard_due = 0 WHERE b_hangar_id > ''");
    }
}
