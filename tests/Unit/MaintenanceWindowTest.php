<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Admin\Announcements;

final class MaintenanceWindowTest extends TestCase
{
    public function testTheGameClosesOnlyBetweenStartAndEnd(): void
    {
        $config = ['maintenance_start' => '1000', 'maintenance_end' => '2000'];

        self::assertFalse(Announcements::maintenanceRunning($config, 999));
        self::assertTrue(Announcements::maintenanceRunning($config, 1000));
        self::assertTrue(Announcements::maintenanceRunning($config, 1999));
        self::assertFalse(Announcements::maintenanceRunning($config, 2000));
    }

    public function testWithoutEndTheMaintenanceRunsUntilCancelled(): void
    {
        self::assertTrue(Announcements::maintenanceRunning(['maintenance_start' => '1000', 'maintenance_end' => '0'], 99999));
        self::assertFalse(Announcements::maintenanceRunning(['maintenance_start' => '0', 'maintenance_end' => '0'], 99999));
        self::assertFalse(Announcements::maintenanceRunning([], 99999));
    }
}
