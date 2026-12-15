<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;
use Xmke\Xnova\Game\Planet\LiveResources;

final class M0031LiveResources implements Migration
{
    public function id(): string
    {
        return '0031_live_resources';
    }

    public function description(): string
    {
        return 'Project planetary resources at the SQL statement timestamp';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $table = $prefix . 'planets';
        $columns = $connection->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
        $fields = [];
        foreach ($columns as $column) {
            $name = '`' . str_replace('`', '``', $column) . '`';
            $fields[] = in_array($column, LiveResources::TYPES, true)
                ? LiveResources::amount($column, 'p.', in_array('rate_until', $columns, true)) . " AS $name"
                : "p.$name";
        }
        $connection->exec("CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `{$table}_live` AS SELECT "
            . implode(', ', $fields) . " FROM `$table` AS p");
    }
}
