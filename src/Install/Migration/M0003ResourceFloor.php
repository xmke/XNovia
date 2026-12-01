<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;
use Xmke\Xnova\Install\ResourceFloor;

final class M0003ResourceFloor implements Migration
{
    public function id(): string
    {
        return '0003_resource_floor';
    }

    public function description(): string
    {
        return 'Repair negative metal, crystal and deuterium, and keep them at zero or more with triggers';
    }

    public function up(PDO $connection, string $prefix): void
    {
        ResourceFloor::apply($connection, $prefix);
    }
}
