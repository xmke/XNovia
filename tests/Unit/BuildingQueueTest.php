<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Queue\BuildingQueue;
use Xmke\Xnova\Tests\Support\ScriptedPdo;

final class BuildingQueueTest extends TestCase
{
    private const int MINE = 1;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        ScriptedPdo::install();
        (new \ReflectionProperty(Config::class, 'values'))->setValue(null, [1 => ['game_speed' => '2500']]);
        $GLOBALS['resource'] = GameData::columns();
    }

    protected function tearDown(): void
    {
        (new \ReflectionProperty(Config::class, 'values'))->setValue(null, []);
        unset($GLOBALS['resource']);
        ScriptedPdo::reset();
    }

    /** @return list<array{int, string}> level and mode of each entry */
    private static function entries(array $planet): array
    {
        return array_map(static function (string $entry): array {
            $fields = explode(',', $entry);
            return [(int) $fields[1], $fields[4]];
        }, explode(';', $planet['b_building_id']));
    }

    private static function planet(int $level): array
    {
        return ['id' => 1, 'b_building_id' => '0', 'b_building' => '0', GameData::column(self::MINE) => $level];
    }

    public function testQueuedDemolitionsGoDownOneLevelEach(): void
    {
        $planet = self::planet(10);
        BuildingQueue::add($planet, [], self::MINE, false);
        BuildingQueue::add($planet, [], self::MINE, false);
        BuildingQueue::add($planet, [], self::MINE, false);

        self::assertSame([[9, 'destroy'], [8, 'destroy'], [7, 'destroy']], self::entries($planet));
    }

    public function testLevelsFollowMixedConstructionsAndDemolitions(): void
    {
        $planet = self::planet(10);
        BuildingQueue::add($planet, [], self::MINE, true);
        BuildingQueue::add($planet, [], self::MINE, false);
        BuildingQueue::add($planet, [], self::MINE, true);
        BuildingQueue::add($planet, [], self::MINE, true);

        self::assertSame([[11, 'build'], [10, 'destroy'], [11, 'build'], [12, 'build']], self::entries($planet));
    }

    public function testRemovingAnEntryKeepsTheDurationOfALaterDemolition(): void
    {
        $expected = self::planet(10);
        BuildingQueue::add($expected, [], self::MINE, true);
        BuildingQueue::add($expected, [], self::MINE, false);

        $planet = self::planet(10);
        BuildingQueue::add($planet, [], self::MINE, true);
        BuildingQueue::add($planet, [], self::MINE, true);
        BuildingQueue::add($planet, [], self::MINE, false);
        BuildingQueue::remove($planet, [], 2);

        self::assertSame(self::entries($expected), self::entries($planet));
        self::assertEquals(
            (float) explode(',', explode(';', $expected['b_building_id'])[1])[2],
            (float) explode(',', explode(';', $planet['b_building_id'])[1])[2]
        );
    }
}
