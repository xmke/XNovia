<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\Mission\AttackMission;
use Xmke\Xnova\Game\Fleet\Mission\ColonizationMission;
use Xmke\Xnova\Game\Fleet\Mission\ExpeditionMission;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Shipyard;
use Xmke\Xnova\Game\TechTree;
use Xmke\Xnova\Tests\Support\ScriptedPdo;

/** Late fleet returns, expedition outcomes and the administrators' supernova. */
final class FleetMissionFixesTest extends TestCase
{
    /** mt_srand() seeds for which rand(0, 10) draws the expedition roll given. */
    private const array ROLL_SEED = [1 => 29, 4 => 9];

    private array $saved = [];

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        foreach (['lang', 'resource', 'reslist', 'pricelist', 'requirements', 'messfields', 'game_config'] as $name) {
            $this->saved[$name] = $GLOBALS[$name] ?? null;
        }
        $GLOBALS['resource'] = GameData::columns();
        $GLOBALS['reslist'] = GameData::types();
        $GLOBALS['pricelist'] = GameData::prices();
        $GLOBALS['requirements'] = GameData::requirements();
        $GLOBALS['messfields'] = [0 => 'new_message', 15 => 'new_message', 100 => 'new_message'];
        $GLOBALS['lang'] = ['sys_expe_report' => '', 'sys_mess_qg' => '', 'sys_expe_nothing_1' => 'nothing 1', 'sys_expe_nothing_2' => 'nothing 2',
            'sys_expe_blackholl_1' => 'black hole', 'sys_expe_blackholl_2' => 'black hole', 'sys_expe_found_goods' => 'goods', 'sys_expe_found_ships' => 'ships',
            'Metal' => '', 'Crystal' => '', 'Deuterium' => '', 'tech' => []];
    }

    protected function tearDown(): void
    {
        ScriptedPdo::reset();
        foreach ($this->saved as $name => $value) {
            $GLOBALS[$name] = $value;
        }
    }

    public static function colonies(): array
    {
        return [
            ['208,1;', 0, 1, '', 0],
            ['208,3;', 0, 1, '208,2;', 2],
            ['208,3;', 1, 3, '', 0],
            ['208,1;203,5;', 0, 1, '203,5;', 5],
            ['208,3;203,5;', 0, 1, '208,2;203,5;', 7],
            ['208,3;203,5;', 1, 3, '203,5;', 5],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('colonies')]
    public function testColonyDelivery(string $ships, int $all, int $used, string $back, int $count): void
    {
        $GLOBALS['game_config'] = ['initial_fields' => 163, 'metal_basic_income' => 20, 'crystal_basic_income' => 10, 'deuterium_basic_income' => 0];
        $GLOBALS['lang'] = json_decode(file_get_contents(dirname(__DIR__, 2) . '/language/fr/system.json'), true);
        $GLOBALS['messfields'][1] = 'new_message';
        $db = ScriptedPdo::install([
            '/SELECT count/i' => [[0 => 0]],
            '/SELECT `id` FROM game_planets/' => [['id' => 42]],
        ]);
        (new ColonizationMission())->process(self::fleet([
            'fleet_mission' => 7, 'fleet_array' => $ships, 'fleet_amount' => $used + $count,
            'fleet_dismantle' => $all, 'fleet_resource_crystal' => 20, 'fleet_resource_deuterium' => 30,
        ]));
        $delivery = self::statements($db, '/^UPDATE game_planets SET `metal`/');
        self::assertCount(1, $delivery);
        self::assertSame([100 + 3000 * $used, 20 + 6000 * $used, 30 + 3000 * $used, 1, 2, 4, 1], array_values($delivery[0]['parameters']));
        if ($count === 0) {
            self::assertCount(1, $db->matching('/^DELETE FROM game_fleets/'));
        } else {
            $return = self::statements($db, '/^UPDATE game_fleets SET fleet_array/');
            self::assertSame([$back, $count, 5], array_values($return[0]['parameters']));
            self::assertStringContainsString('fleet_resource_metal = 0, fleet_resource_crystal = 0, fleet_resource_deuterium = 0', $return[0]['sql']);
        }
    }

    public function testLaterColonyWaitsForEarlierArrival(): void
    {
        $db = ScriptedPdo::install(['/SELECT fleet_id FROM game_fleets/' => [['fleet_id' => 8]]]);
        (new ColonizationMission())->process(self::fleet(['fleet_mission' => 7, 'fleet_array' => '208,1;']));
        self::assertCount(1, $db->statements);
        self::assertStringContainsString('fleet_start_time < ?', $db->statements[0]['sql']);
    }

    public function testOccupiedColonyReturnsIntact(): void
    {
        $GLOBALS['lang'] = json_decode(file_get_contents(dirname(__DIR__, 2) . '/language/fr/system.json'), true);
        $GLOBALS['messfields'][1] = 'new_message';
        $db = ScriptedPdo::install(['/SELECT count/i' => [[0 => 1]]]);
        (new ColonizationMission())->process(self::fleet(['fleet_mission' => 7, 'fleet_array' => '208,3;203,1;', 'fleet_dismantle' => 1]));
        self::assertCount(1, $db->matching('/^UPDATE game_fleets SET `fleet_mess` = .1. WHERE/'));
        self::assertSame([], $db->matching('/fleet_resource_|^UPDATE game_planets|^DELETE FROM game_fleets/'));
    }

    private static function fleet(array $fields = []): array
    {
        return $fields + [
            'fleet_id' => 5, 'fleet_owner' => 1, 'fleet_mission' => 1, 'fleet_mess' => 0, 'fleet_amount' => 4,
            'fleet_array' => '202,4;', 'fleet_start_time' => time() - 20, 'fleet_end_time' => time() - 10, 'fleet_end_stay' => 0,
            'fleet_start_galaxy' => 1, 'fleet_start_system' => 2, 'fleet_start_planet' => 3, 'fleet_start_type' => 1,
            'fleet_end_galaxy' => 1, 'fleet_end_system' => 2, 'fleet_end_planet' => 4, 'fleet_end_type' => 1,
            'fleet_resource_metal' => '100', 'fleet_resource_crystal' => '0', 'fleet_resource_deuterium' => '0',
        ];
    }

    /** @return list<array{sql: string, parameters: array<int|string, mixed>}> */
    private static function statements(ScriptedPdo $connection, string $pattern): array
    {
        return array_values(array_filter($connection->statements, static fn (array $s): bool => (bool) preg_match($pattern, $s['sql'])));
    }

    public function testALateFleetUnloadsItsLoot(): void
    {
        $connection = ScriptedPdo::install(['/FOR UPDATE/' => [['id' => 70, 'id_owner' => 1]]]);
        $battle = ['outcome' => 'a', 'lost' => false, 'survivors' => [202 => 3], 'loot' => ['metal' => 500, 'crystal' => 40, 'deuterium_amount' => 7]];

        AttackMission::returnHome(self::fleet(), $battle);

        $unload = self::statements($connection, '/^UPDATE game_planets/');
        self::assertCount(1, $unload);
        // Ships, then metal, crystal and deuterium, then the planet id.
        self::assertSame([3, 600, 40, 7, 70], array_map('intval', array_values($unload[0]['parameters'])));
    }

    public function testALostFleetDoesNotComeHome(): void
    {
        $connection = ScriptedPdo::install(['/FOR UPDATE/' => [['id' => 70, 'id_owner' => 1]]]);

        // Death stars lost after a failed moon destruction: the battle itself was won.
        AttackMission::returnHome(self::fleet(), ['outcome' => 'a', 'lost' => true, 'survivors' => [214 => 2]]);

        self::assertCount(1, $connection->matching('/^DELETE FROM game_fleets/'));
        self::assertSame([], $connection->matching('/^UPDATE game_planets/'));
    }

    public function testResourcesWithoutRoomEndTheExpedition(): void
    {
        $connection = ScriptedPdo::install();
        mt_srand(self::ROLL_SEED[4]);

        // One espionage probe: no room for resources.
        (new ExpeditionMission())->process(self::fleet(['fleet_mission' => 15, 'fleet_array' => '210,1;', 'fleet_amount' => 1, 'fleet_end_stay' => time() - 5, 'fleet_end_time' => time() + 600]));

        self::assertCount(1, $connection->matching("/^UPDATE game_fleets SET `fleet_mess` = '1'/"));
        self::assertSame([], $connection->matching('/fleet_resource_metal/'));
        self::assertCount(1, self::statements($connection, '/^INSERT INTO game_messages/'));
    }

    public function testABlackHoleUpdatesTheShipCount(): void
    {
        $connection = ScriptedPdo::install();
        mt_srand(self::ROLL_SEED[1]);

        // 67 % lost: 2 of the 3 light cargos, none of the single supernova.
        (new ExpeditionMission())->process(self::fleet(['fleet_mission' => 15, 'fleet_array' => '202,3;216,1;', 'fleet_amount' => 4, 'fleet_end_stay' => time() - 5, 'fleet_end_time' => time() + 600]));

        $update = self::statements($connection, '/^UPDATE game_fleets SET `fleet_array` = \?, `fleet_amount` = \?/');
        self::assertCount(1, $update);
        self::assertSame(['202,1;216,1;', 2, 5], array_values($update[0]['parameters']));
    }

    public function testEveryLanguageNamesEveryShip(): void
    {
        foreach (['fr', 'en', 'it'] as $code) {
            $strings = \Xmke\Xnova\Common\Language::strings($code, ['tech', 'infos', 'fleet']);
            foreach (GameData::elementsOfType(Element::TYPE_SHIP) as $ship) {
                // The tech tree lists $lang['tech'], its links open the infos page.
                self::assertArrayHasKey($ship, $strings['tech'], "$code tech $ship");
                self::assertArrayHasKey($ship, $strings['res']['descriptions'], "$code description $ship");
                self::assertArrayHasKey($ship, $strings['info'], "$code info $ship");
            }
        }
    }

    public function testOnlyAdministratorsBuildTheSupernova(): void
    {
        foreach ([0 => false, 2 => false, 3 => true] as $authlevel => $allowed) {
            self::assertSame($allowed, TechTree::isAllowed(['authlevel' => $authlevel], Element::ID_SHIP_SUPERNOVA));
            self::assertSame($allowed, (new Shipyard(['id' => 1, 'b_hangar_id' => '', 'b_hangar' => 0, 'last_update' => time(), 'hangar' => 25], ['authlevel' => $authlevel, 'hyperspace_motor_tech' => 18, 'hyperspace_tech' => 14, 'graviton_tech' => 3]))->checkAvailability(Element::ID_SHIP_SUPERNOVA));
        }
        self::assertTrue(TechTree::isAllowed(['authlevel' => 0], Element::ID_SHIP_LIGHT_FIGHTER));
    }
}
