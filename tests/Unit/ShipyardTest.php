<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Shipyard;

final class ShipyardTest extends TestCase
{
    private static int $planetId = 9000;

    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        $GLOBALS['resource'] = GameData::columns();
        $GLOBALS['requirements'] = GameData::requirements();
        $GLOBALS['pricelist'] = GameData::prices();
        $GLOBALS['reslist'] = GameData::types();
        // Normal speed: a light fighter takes 4000 / (2500 * 3) hours with a level 2 shipyard.
        $GLOBALS['game_config'] = ['game_speed' => 2500];
    }

    private static function shipyard(array $planet = [], array $user = []): Shipyard
    {
        $columns = [];
        foreach (array_merge($GLOBALS['reslist'][Element::TYPE_SHIP], $GLOBALS['reslist'][Element::TYPE_DEFENSE]) as $id) {
            $columns[$GLOBALS['resource'][$id]] = '0';
        }
        $planet += $columns + [
            'id' => self::$planetId++, 'id_owner' => 1, 'metal' => '100000.00000000', 'crystal' => '50000.00000000',
            'deuterium' => '0.00000000', 'hangar' => 2, 'nano_factory' => 0, 'silo' => 0,
            'b_hangar_id' => '', 'b_hangar' => 0, 'last_update' => time(),
        ];
        $user += ['combustion_tech' => 1, 'defence_tech' => 2, 'rpg_technocrat' => 0, 'rpg_defender' => 0];
        return new Shipyard($planet, $user);
    }

    public function testOrdersAreCappedByTheScarcestResource(): void
    {
        // Light fighter: 3000 metal, 1000 crystal. 100000 metal pays for 33, 50000 crystal for 50.
        $shipyard = self::shipyard();
        self::assertSame(33, $shipyard->getMaximumBuildableElementsCount(Element::ID_SHIP_LIGHT_FIGHTER));
        $shipyard->appendQueue(Element::ID_SHIP_LIGHT_FIGHTER, 150);
        self::assertSame(33, $shipyard->getQueue()[0]['qty']);
    }

    public function testResourcesNeverGoNegative(): void
    {
        $shipyard = self::shipyard(['metal' => '-500', 'crystal' => '10000']);
        self::assertSame(0, $shipyard->getMaximumBuildableElementsCount(Element::ID_SHIP_LIGHT_FIGHTER));
        $shipyard->appendQueue(Element::ID_SHIP_LIGHT_FIGHTER, 10);
        self::assertSame([], $shipyard->getQueue());
    }

    public function testLimitedDefensesCountTheQueue(): void
    {
        $shipyard = self::shipyard(['metal' => '1000000', 'crystal' => '1000000']);
        $shipyard->appendQueue(Element::ID_DEFENSE_SMALL_SHIELD_DOME, 5);
        $shipyard->appendQueue(Element::ID_DEFENSE_SMALL_SHIELD_DOME, 5);
        self::assertCount(1, $shipyard->getQueue());
        self::assertSame(1, $shipyard->getQueue()[0]['qty']);
    }

    public function testUnitsAreBuiltOverTimeAndThePartialTimeIsKept(): void
    {
        $unit = 4000 / (2500 * 3) * 3600; // 1920 seconds per light fighter
        $queue = serialize([['ship_id' => Element::ID_SHIP_LIGHT_FIGHTER, 'qty' => 10, 'created_at' => 0, 'updated_at' => 0]]);
        $start = time() - (int) (2.5 * $unit);
        $shipyard = self::shipyard(['b_hangar_id' => $queue, 'b_hangar' => $start]);
        $shipyard->updateQueue();
        self::assertSame(8, $shipyard->getQueue()[0]['qty']);

        $start = new \ReflectionProperty(Shipyard::class, '_start');
        // Half a unit already spent stays counted for the next update.
        self::assertEqualsWithDelta(time() - $unit / 2, $start->getValue($shipyard), 2);
    }

    public function testLimitIsOnlyReachedWhenTheRoomIsUsed(): void
    {
        // No resources and no dome: nothing affordable, but the limit is not reached.
        $poor = self::shipyard(['metal' => '0', 'crystal' => '0']);
        self::assertSame(0, $poor->getMaximumBuildableElementsCount(Element::ID_DEFENSE_SMALL_SHIELD_DOME));
        self::assertSame(1, $poor->remainingRoom(Element::ID_DEFENSE_SMALL_SHIELD_DOME));
        self::assertSame(1, $poor->remainingRoom(Element::ID_DEFENSE_LARGE_SHIELD_DOME));

        $built = self::shipyard(['small_protection_shield' => '1']);
        self::assertSame(0, $built->remainingRoom(Element::ID_DEFENSE_SMALL_SHIELD_DOME));
        self::assertNull($built->remainingRoom(Element::ID_SHIP_LIGHT_FIGHTER));
        // Missiles: 10 anti-ballistic and 5 interplanetary per silo level.
        $silo = self::shipyard(['silo' => 2]);
        self::assertSame(20, $silo->remainingRoom(Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE));
        self::assertSame(10, $silo->remainingRoom(Element::ID_SPECIAL_INTERPLANETARY_MISSILE));
    }

    public function testBothMissilesShareTheSlotsOfTheSilo(): void
    {
        // Level 4: 40 slots, 6 taken by 4 anti-ballistic missiles and 1 interplanetary missile.
        $silo = self::shipyard(['silo' => 4, 'metal' => '10000000', 'crystal' => '10000000', 'deuterium' => '10000000',
            'interceptor_missile' => '4', 'interplanetary_missile' => '1'], ['impulse_motor_tech' => 1]);
        self::assertSame(34, $silo->remainingRoom(Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE));
        self::assertSame(17, $silo->remainingRoom(Element::ID_SPECIAL_INTERPLANETARY_MISSILE));
        // 3 interplanetary missiles queued take 6 more slots.
        $silo->appendQueue(Element::ID_SPECIAL_INTERPLANETARY_MISSILE, 3);
        self::assertSame(28, $silo->remainingRoom(Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE));
        self::assertSame(14, $silo->remainingRoom(Element::ID_SPECIAL_INTERPLANETARY_MISSILE));
        $silo->appendQueue(Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE, 50);
        self::assertSame(28, $silo->getQueue()[1]['qty']);
        self::assertSame(0, $silo->remainingRoom(Element::ID_SPECIAL_INTERPLANETARY_MISSILE));
    }
}
