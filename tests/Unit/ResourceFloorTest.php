<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Install\Migration\M0003ResourceFloor;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Install\ResourceFloor;

final class ResourceFloorTest extends TestCase
{
    public function testEveryResourceColumnIsFloored(): void
    {
        self::assertSame(['metal', 'crystal', 'deuterium'], ResourceFloor::COLUMNS['planets']);
        self::assertSame(['metal', 'crystal'], ResourceFloor::COLUMNS['galaxy']);
        self::assertSame(['fleet_resource_metal', 'fleet_resource_crystal', 'fleet_resource_deuterium'], ResourceFloor::COLUMNS['fleets']);
        self::assertContains('0003_resource_floor', array_map(static fn ($m): string => $m->id(), Migrator::all()));
        self::assertSame('0003_resource_floor', (new M0003ResourceFloor())->id());
    }

    public function testTriggersAndRepairUseTheFloor(): void
    {
        $connection = new class extends \PDO {
            public array $statements = [];
            public function __construct() {}
            public function exec(string $statement): int|false
            {
                $this->statements[] = $statement;
                return 0;
            }
        };
        ResourceFloor::apply($connection, 'game_');
        $sql = implode("\n", $connection->statements);
        self::assertStringContainsString('UPDATE `game_planets` SET `metal` = GREATEST(`metal`, 0)', $sql);
        self::assertStringContainsString('CREATE TRIGGER `game_planets_resources_floor_upd` BEFORE UPDATE ON `game_planets` FOR EACH ROW SET NEW.`metal` = GREATEST(NEW.`metal`, 0), NEW.`crystal` = GREATEST(NEW.`crystal`, 0), NEW.`deuterium` = GREATEST(NEW.`deuterium`, 0)', $sql);
        self::assertSame(6, substr_count($sql, 'CREATE TRIGGER'));
        self::assertSame(6, substr_count($sql, 'DROP TRIGGER IF EXISTS'));
    }

    private static function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    public function testCodeDebitsStopAtZero(): void
    {
        $production = self::source('src/Game/Planet/ResourceUpdate.php');
        foreach (['Metal', 'Crystal', 'Deuterium'] as $resource) {
            self::assertMatchesRegularExpression("~\\\${$resource}Theoretical  = max\\(0, ~", $production);
        }
        // The moon destruction updates its target with the attack's query.
        self::assertSame(3, substr_count(self::source('src/Game/Fleet/Mission/AttackMission.php'), '= GREATEST(`'));
        self::assertStringContainsString('AttackMission::updateTarget(', self::source('src/Game/Fleet/Mission/MoonDestructionMission.php'));
        self::assertSame(2, substr_count(self::source('src/Game/Fleet/Mission/RecyclingMission.php'), '= GREATEST(`'));
        self::assertSame(3, substr_count(self::source('src/Controller/Admin/PlayerToolsController.php'), '= GREATEST(`'));
        self::assertSame(3, substr_count(self::source('src/Game/Queue/BuildingQueue.php'), '= max(0, $CurrentPlanet['));
        self::assertSame(3, substr_count(self::source('src/View/ConstructionPages.php'), '= max(0, $WorkingPlanet['));
    }

    public function testNoUnguardedResourceDebitRemains(): void
    {
        // A debit of a resource column must be floored (GREATEST) or conditional (WHERE ... >= ?).
        $unguarded = [];
        foreach (SourceScanTest::sources() as $path => $source) {
            if (preg_match_all('~`(metal|crystal|deuterium)` = `\1` - \?~', $source) && !str_contains($source, '>= ?')) {
                $unguarded[] = $path;
            }
        }
        self::assertSame([], $unguarded);
    }
}
