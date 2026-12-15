<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

final class M0034ProductionBoundary implements Migration
{
    public function id(): string
    {
        return '0034_production_boundary';
    }

    public function description(): string
    {
        return 'Stop projection at the next production change';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $table = $prefix . 'planets';
        if (!$connection->query("SHOW COLUMNS FROM `$table` LIKE 'rate_until'")->fetch()) {
            $connection->exec("ALTER TABLE `$table` ADD rate_until DOUBLE NOT NULL DEFAULT 0");
        }
        (new M0031LiveResources())->up($connection, $prefix);
    }
}
