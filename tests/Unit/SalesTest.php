<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\ElementCost;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Sales;
use Xmke\Xnova\Game\Shipyard;
use Xmke\Xnova\Http\Routes;

final class SalesTest extends TestCase
{
    private array $savedConfig = [];

    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        $GLOBALS['resource'] = GameData::columns();
        $GLOBALS['requirements'] = GameData::requirements();
        $GLOBALS['pricelist'] = GameData::prices();
        $GLOBALS['reslist'] = GameData::types();
    }

    protected function setUp(): void
    {
        $this->savedConfig = is_array($GLOBALS['game_config'] ?? null) ? $GLOBALS['game_config'] : [];
        $GLOBALS['game_config'] = ['game_speed' => 2500];
    }

    protected function tearDown(): void
    {
        $GLOBALS['game_config'] = $this->savedConfig;
    }

    public function testDiscountsAreWholePercentsUpToTheMaximum(): void
    {
        self::assertSame(0, Sales::clamp('abc'));
        self::assertSame(0, Sales::clamp('-10'));
        self::assertSame(0, Sales::clamp('12.5'));
        self::assertSame(30, Sales::clamp('30'));
        self::assertSame(Sales::MAX, Sales::clamp(100));
    }

    public function testDiscountsBelongToTheSettingsOfTheUniverse(): void
    {
        self::assertSame(0, Sales::discount(Element::ID_SHIP_LIGHT_FIGHTER));
        self::assertFalse(Sales::anyActive());
        $GLOBALS['game_config']['sale_' . Element::ID_SHIP_LIGHT_FIGHTER] = '25';
        $GLOBALS['game_config']['sale_' . Sales::MERCHANT] = '10';
        self::assertSame(25, Sales::discount(Element::ID_SHIP_LIGHT_FIGHTER));
        self::assertSame(10, Sales::discount(Sales::MERCHANT));
        self::assertSame(0, Sales::discount(Element::ID_SHIP_HEAVY_FIGHTER));
        self::assertTrue(Sales::anyActive());
    }

    public function testPriceIsDiscountedButNotTheValueNorDemolitions(): void
    {
        // Metal mine level 3 -> 4: 60 * 1.5^3 = 202 metal, 15 * 1.5^3 = 50 crystal.
        $planet = ['metal_mine' => 3];
        $GLOBALS['game_config']['sale_' . Element::ID_BUILDING_METAL_MINE] = '50';
        $cost = ElementCost::cost(null, $planet, Element::ID_BUILDING_METAL_MINE);
        $price = ElementCost::price(null, $planet, Element::ID_BUILDING_METAL_MINE);
        self::assertSame(202.0, $cost['metal']);
        self::assertSame(101.0, $price['metal']);
        self::assertSame(25.0, $price['crystal']);
        // A discount paid earlier (refund) wins over the current sale.
        self::assertSame(202.0, ElementCost::price(null, $planet, Element::ID_BUILDING_METAL_MINE, true, false, 0)['metal']);
        // Demolitions cost half the value, whatever the sale.
        self::assertSame(101.0, ElementCost::price(null, $planet, Element::ID_BUILDING_METAL_MINE, true, true)['metal']);
    }

    public function testIsBuyableUsesTheDiscountedPrice(): void
    {
        $user = ['vacation_mode' => 0];
        // Light fighter: 3000 metal, 1000 crystal.
        $planet = ['metal' => 2000, 'crystal' => 1000, 'deuterium' => 0];
        self::assertFalse(ElementCost::isBuyable($user, $planet, Element::ID_SHIP_LIGHT_FIGHTER, false));
        $GLOBALS['game_config']['sale_' . Element::ID_SHIP_LIGHT_FIGHTER] = '40';
        self::assertTrue(ElementCost::isBuyable($user, $planet, Element::ID_SHIP_LIGHT_FIGHTER, false));
    }

    public function testShipyardChargesTheDiscountedPrice(): void
    {
        $GLOBALS['game_config']['sale_' . Element::ID_SHIP_LIGHT_FIGHTER] = '50';
        $columns = [];
        foreach (array_merge($GLOBALS['reslist'][Element::TYPE_SHIP], $GLOBALS['reslist'][Element::TYPE_DEFENSE]) as $id) {
            $columns[$GLOBALS['resource'][$id]] = '0';
        }
        $planet = $columns + [
            'id' => 9500, 'id_owner' => 1, 'metal' => '15000', 'crystal' => '50000', 'deuterium' => '0',
            'hangar' => 2, 'nano_factory' => 0, 'silo' => 0, 'b_hangar_id' => '', 'b_hangar' => 0, 'last_update' => time(),
        ];
        $shipyard = new Shipyard($planet, ['combustion_tech' => 1, 'rpg_technocrat' => 0, 'rpg_defender' => 0]);
        // 1500 metal each: 15000 pays for 10 fighters instead of 5.
        self::assertSame(10, $shipyard->getMaximumBuildableElementsCount(Element::ID_SHIP_LIGHT_FIGHTER));
        $shipyard->appendQueue(Element::ID_SHIP_LIGHT_FIGHTER, 4);
        $metal = new \ReflectionProperty(Shipyard::class, '_currentPlanet');
        self::assertEqualsWithDelta(9000.0, (float) $metal->getValue($shipyard)['metal'], 0.001);
    }

    public function testTheSalesPageIsAnAdministrationPage(): void
    {
        $route = Routes::find('admin/sales');
        self::assertNotNull($route);
        self::assertTrue($route->admin);
        self::assertTrue($route->csrf);
    }
}
