<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;
use Xmke\Xnova\Install\Schema;

/**
 * Schema of version 1.0.0: creates what is missing (tables, indexes, triggers, settings) and
 * applies the upgrade steps that existed before versioned migrations (English identifiers,
 * authentication tables, points and ban list columns). Existing databases keep their data.
 */
final class M0001Baseline implements Migration
{
    public function id(): string
    {
        return '0001_baseline';
    }

    public function description(): string
    {
        return 'Schema of XNovia 1.0.0 (tables, indexes, triggers, settings, earlier upgrades)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $definitions = Schema::definitions();
        Schema::install($connection, $prefix, $definitions['tables'], $definitions['seed'], $definitions['triggers'], $definitions['foreignKeys']);
    }
}
