<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\View\CostText;

final class EnergyCostTextTest extends TestCase
{
    private array $saved = [];

    protected function setUp(): void
    {
        foreach (['lang', 'resource', 'ProdGrid', 'game_config'] as $name) {
            $this->saved[$name] = $GLOBALS[$name] ?? null;
        }
        $GLOBALS['lang'] = ['EnergyNeeded' => 'Energy needed', 'EnergyProduced' => 'Energy production'];
        $GLOBALS['resource'] = [
            Element::ID_BUILDING_METAL_MINE => 'metal_mine',
            Element::ID_BUILDING_SOLAR_PLANT => 'solar_plant',
            Element::ID_BUILDING_ROBOTIC_FACTORY => 'robot_factory',
        ];
        $GLOBALS['ProdGrid'] = GameData::production();
        $GLOBALS['game_config'] = ['resource_multiplier' => 1];
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            $GLOBALS[$name] = $value;
        }
    }

    public function testMineShowsNextLevelNeedAndDelta(): void
    {
        // Consumption is floored like the resources page: level 1 needs 11, level 2 floor(-24.2) = 25.
        $planet = ['metal_mine' => 1, 'temp_max' => 20, 'energy_max' => 100, 'energy_used' => -11];
        $text = CostText::energy([], $planet, Element::ID_BUILDING_METAL_MINE);
        self::assertSame('<br>Energy needed: <b style="color:lime;">25</b> (+14)', $text);
    }

    public function testNeedAboveFreeEnergyIsRed(): void
    {
        $planet = ['metal_mine' => 1, 'temp_max' => 20, 'energy_max' => 20, 'energy_used' => -11];
        self::assertStringContainsString('color:red', CostText::energy([], $planet, Element::ID_BUILDING_METAL_MINE));
    }

    public function testEnergyMultiplierAppliesButNotResourceMultiplier(): void
    {
        // Level 1 needs 11 at x1: x2 energy gives 22; the resource multiplier changes nothing.
        $GLOBALS['game_config'] = ['resource_multiplier' => 5, 'energy_multiplier' => 2];
        $planet = ['metal_mine' => 0, 'temp_max' => 20, 'energy_max' => 0, 'energy_used' => 0];
        self::assertStringEndsWith('22</b> (+22)', CostText::energy([], $planet, Element::ID_BUILDING_METAL_MINE));
    }

    public function testFirstLevelDeltaIsTheWholeNeed(): void
    {
        $planet = ['metal_mine' => 0, 'temp_max' => 20, 'energy_max' => 0, 'energy_used' => 0];
        self::assertStringEndsWith('11</b> (+11)', CostText::energy([], $planet, Element::ID_BUILDING_METAL_MINE));
    }

    public function testPlantShowsProduction(): void
    {
        // Level 2: floor(20*2*1.21) = 48; level 1: 22.
        $planet = ['solar_plant' => 1, 'temp_max' => 20];
        $text = CostText::energy([], $planet, Element::ID_BUILDING_SOLAR_PLANT);
        self::assertSame('<br>Energy production: <b style="color:lime;">48</b> (+26)', $text);
    }

    public function testBuildingWithoutEnergyShowsNothing(): void
    {
        $planet = ['robot_factory' => 3];
        self::assertSame('', CostText::energy([], $planet, Element::ID_BUILDING_ROBOTIC_FACTORY));
    }
}
