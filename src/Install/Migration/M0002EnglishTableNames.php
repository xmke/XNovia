<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;
use Xmke\Xnova\Install\QueryIndexes;
use Xmke\Xnova\Install\TableRenames;

final class M0002EnglishTableNames implements Migration
{
    public function id(): string
    {
        return '0002_english_table_names';
    }

    public function description(): string
    {
        return 'Rename the acs and iraks tables to fleet_groups and missile_attacks';
    }

    public function up(PDO $connection, string $prefix): void
    {
        TableRenames::apply($connection, $prefix);
        // Indexes of the renamed tables (an old database may never have had them).
        QueryIndexes::install($connection, $prefix);
    }
}
