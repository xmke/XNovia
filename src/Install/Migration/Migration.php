<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * One change of the database schema or data, applied once per database by Install\Migrator.
 *
 * MySQL and MariaDB commit each DDL statement on its own, so a migration cannot be rolled
 * back: write it so that running it again after a failure finishes the job (check
 * information_schema before adding or renaming, use CREATE TABLE IF NOT EXISTS...).
 */
interface Migration
{
    /** Sortable identifier, also the class name suffix: "0002_add_something". */
    public function id(): string;

    /** One line shown by the installers and the administration page. */
    public function description(): string;

    /** @param string $prefix validated table prefix */
    public function up(PDO $connection, string $prefix): void;
}
