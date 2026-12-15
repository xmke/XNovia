<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

final class M0032ProductionVersion implements Migration
{
    public function id(): string
    {
        return '0032_production_version';
    }

    public function description(): string
    {
        return 'Version production snapshots across concurrent workers';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $table = $prefix . 'planets';
        if (!$connection->query("SHOW COLUMNS FROM `$table` LIKE 'production_version'")->fetch()) {
            $connection->exec("ALTER TABLE `$table` ADD production_version BIGINT UNSIGNED NOT NULL DEFAULT 0");
        }
    }
}
