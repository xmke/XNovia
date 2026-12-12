<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Shipyard;
use Xmke\Xnova\Tests\Support\ScriptedPdo;
use Xmke\Xnova\View\ConstructionPages;

/** Missile silo: 10 slots per level shared by both missiles, 1 per anti-ballistic, 2 per interplanetary. */
final class MissileSiloTest extends TestCase
{
    private const int MI = Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE;
    private const int MIP = Element::ID_SPECIAL_INTERPLANETARY_MISSILE;

    private static int $planetId = 19000;

    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        $GLOBALS['resource'] = GameData::columns();
        $GLOBALS['requirements'] = GameData::requirements();
        $GLOBALS['pricelist'] = GameData::prices();
        $GLOBALS['reslist'] = GameData::types();
        $GLOBALS['game_config'] = ['game_speed' => 2500];
    }

    protected function tearDown(): void
    {
        ScriptedPdo::reset();
    }

    /** Planet with a silo, the missiles owned and queued ([element, count] pairs), resources to spare. */
    private static function silo(int $level, int $mi = 0, int $mip = 0, array $queue = [], int $start = 0): Shipyard
    {
        $planet = [];
        foreach (array_merge($GLOBALS['reslist'][Element::TYPE_SHIP], $GLOBALS['reslist'][Element::TYPE_DEFENSE]) as $id) {
            $planet[$GLOBALS['resource'][$id]] = '0';
        }
        $planet = [
            'interceptor_missile' => (string) $mi, 'interplanetary_missile' => (string) $mip,
            'id' => self::$planetId++, 'id_owner' => 1, 'metal' => '1000000000', 'crystal' => '1000000000',
            'deuterium' => '1000000000', 'hangar' => 2, 'nano_factory' => 0, 'silo' => $level,
            'b_hangar_id' => $queue === [] ? '' : serialize(array_map(
                static fn (array $order): array => ['ship_id' => $order[0], 'qty' => $order[1], 'created_at' => 0, 'updated_at' => 0],
                $queue
            )),
            'b_hangar' => $start ?: time(), 'last_update' => time(),
        ] + $planet;
        return new Shipyard($planet, ['impulse_motor_tech' => 1, 'rpg_technocrat' => 0, 'rpg_defender' => 0]);
    }

    /** @return array{int, int, int, int, int} capacity, used, free, MI possible, MIP possible */
    private static function state(Shipyard $shipyard): array
    {
        $silo = $shipyard->missileSilo();
        return [$silo['capacity'], $silo['used'], $silo['free'], $silo['max'][self::MI], $silo['max'][self::MIP]];
    }

    /** @return array<int, int> element => count queued */
    private static function queued(Shipyard $shipyard): array
    {
        $counts = [];
        foreach ($shipyard->getQueue() as $order) {
            $counts[$order['ship_id']] = ($counts[$order['ship_id']] ?? 0) + $order['qty'];
        }
        return $counts;
    }

    public static function fullLevel6(): array
    {
        return [[60, 0], [0, 30], [30, 15], [40, 10], [20, 20]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fullLevel6')]
    public function testAFullSiloTakesNoMoreMissiles(int $mi, int $mip): void
    {
        $silo = self::silo(6, $mi, $mip);
        self::assertSame([60, 60, 0, 0, 0], self::state($silo));
        $silo->appendQueue(self::MI, 1)->appendQueue(self::MIP, 1);
        self::assertSame([], $silo->getQueue());
    }

    public function testFreeSlotsGiveEitherType(): void
    {
        // 15 + 2 x 10 = 35 slots taken: 25 anti-ballistic or 12 interplanetary missiles.
        self::assertSame([60, 35, 25, 25, 12], self::state(self::silo(6, 15, 10)));
        self::assertSame(25, self::silo(6, 15, 10)->getMaximumBuildableElementsCount(self::MI));
        self::assertSame(12, self::silo(6, 15, 10)->getMaximumBuildableElementsCount(self::MIP));
    }

    public function testAnOrderNeverGoesBeyondTheCapacity(): void
    {
        // 25 + 2 x 17 = 59: the interplanetary missile that would make 61 is not ordered.
        $silo = self::silo(6, 25, 17);
        $silo->appendQueue(self::MIP, 1);
        self::assertSame([], $silo->getQueue());
        $silo->appendQueue(self::MI, 5);
        self::assertSame([self::MI => 1], self::queued($silo));
        self::assertSame([60, 60, 0, 0, 0], self::state($silo));
    }

    public function testLevelsAndRequirements(): void
    {
        self::assertFalse(self::silo(1)->checkAvailability(self::MI));
        self::assertFalse(self::silo(1)->checkAvailability(self::MIP));
        foreach ([2, 3] as $level) {
            self::assertTrue(self::silo($level)->checkAvailability(self::MI));
            self::assertFalse(self::silo($level)->checkAvailability(self::MIP));
            $silo = self::silo($level);
            $silo->appendQueue(self::MIP, 1);
            self::assertSame([], $silo->getQueue());
        }
        self::assertTrue(self::silo(4)->checkAvailability(self::MI));
        self::assertTrue(self::silo(4)->checkAvailability(self::MIP));
        self::assertSame([40, 0, 40, 40, 20], self::state(self::silo(4)));
    }

    public function testSevenFreeSlots(): void
    {
        // Level 6, 53 slots taken.
        self::assertSame([60, 53, 7, 7, 3], self::state(self::silo(6, 53)));
        $both = self::silo(6, 53);
        $both->appendQueue(self::MIP, 3)->appendQueue(self::MI, 1);
        self::assertSame([self::MIP => 3, self::MI => 1], self::queued($both));
        self::assertSame([60, 60, 0, 0, 0], self::state($both));
        $one = self::silo(6, 59);
        self::assertSame([60, 59, 1, 1, 0], self::state($one));
    }

    public function testQueuedMissilesAreReservedAndCountedOnce(): void
    {
        // 20 + 2 x 10 owned, 5 interplanetary queued: 50 slots taken, 10 free.
        self::assertSame([60, 50, 10, 10, 5], self::state(self::silo(6, 20, 10, [[self::MIP, 5]])));

        // The 5 missiles completed move from the queue to the stock: still 50 slots taken.
        $done = self::silo(6, 20, 10, [[self::MIP, 5]], time() - 86400 * 30);
        $done->updateQueue();
        self::assertSame([], $done->getQueue());
        self::assertSame([60, 50, 10, 10, 5], self::state($done));
    }

    public function testMissilesGoneFreeTheirSlots(): void
    {
        // Launched or destroyed: 4 interplanetary missiles fewer free 8 slots.
        self::assertSame([60, 50, 10, 10, 5], self::state(self::silo(6, 20, 15)));
        self::assertSame([60, 42, 18, 18, 9], self::state(self::silo(6, 20, 11)));
        // An order taken out of the queue frees its slots.
        self::assertSame([60, 40, 20, 20, 10], self::state(self::silo(6, 20, 10)));
    }

    public function testAStockAboveTheCapacityIsKeptAndBlocksOrders(): void
    {
        // Silo torn down from 6 to 2: 60 slots of missiles for 20.
        $silo = self::silo(2, 20, 20);
        self::assertSame([20, 60, 0, 0, 0], self::state($silo));
        $silo->appendQueue(self::MI, 1);
        self::assertSame([], $silo->getQueue());
    }

    public function testEachLevelAddsTenSlots(): void
    {
        self::assertSame([60, 60, 0, 0, 0], self::state(self::silo(6, 60)));
        self::assertSame([70, 60, 10, 10, 5], self::state(self::silo(7, 60)));
    }

    public function testConcurrentOrdersAreSavedOnTheQueueReadOnly(): void
    {
        // Two requests read the same queue and each order fills the silo: both updates require the
        // queue they read, so once the first is saved the second changes nothing (MySQL matches no
        // row) and the page orders again on the queue read again (ConstructionPages::order()).
        $connection = ScriptedPdo::install();
        $start = time() - 10;
        $first = self::silo(6, 0, 0, [], $start);
        $second = self::silo(6, 0, 0, [], $start);
        $first->appendQueue(self::MIP, 30)->save();
        $second->appendQueue(self::MI, 60)->save();
        foreach ($connection->statements as $update) {
            self::assertStringContainsString('b_hangar_id <=> ? AND b_hangar <=> ?', $update['sql']);
            // The queue read (empty) and its start follow the planet id, before the resources paid.
            $parameters = array_values($update['parameters']);
            $at = array_search('', $parameters, true);
            self::assertNotFalse($at);
            self::assertSame($start, $parameters[$at + 1]);
        }
        self::assertCount(2, $connection->statements);
    }

    public static function invalidQuantities(): array
    {
        return [['-1'], ['1.5'], ['2e3'], ['abc'], [[3]], ['0x10']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidQuantities')]
    public function testAnInvalidQuantityRefusesTheWholeOrder(mixed $count): void
    {
        self::assertNull(ConstructionPages::quantities([self::MI => '5', self::MIP => $count]));
    }

    public function testValidQuantities(): void
    {
        self::assertSame([self::MI => 5, self::MIP => 2], ConstructionPages::quantities([self::MI => ' 5 ', self::MIP => '2', 401 => '', 402 => '0']));
        self::assertNull(ConstructionPages::quantities('5'));
    }
}
