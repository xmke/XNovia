<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Planet\ResourceUpdate;

final class WikiFormulasTest extends TestCase
{
    public function testStorageCapacity(): void
    {
        // 5000 * floor(2.5 * exp(20 * N / 33))
        self::assertSame(10000.0, ResourceUpdate::storageCapacity(0, []));
        self::assertSame(20000.0, ResourceUpdate::storageCapacity(1, []));
        self::assertSame(40000.0, ResourceUpdate::storageCapacity(2, []));
        self::assertSame(5000 * floor(2.5 * exp(200 / 33)), ResourceUpdate::storageCapacity(10, []));
        self::assertSame(15000.0, ResourceUpdate::storageCapacity(0, ['rpg_storekeeper' => 1]));
    }

    public function testFusionPlantUsesEnergyTechnology(): void
    {
        $grid = require dirname(__DIR__, 2) . '/includes/data/production.php';
        $energy = $grid[Element::ID_BUILDING_FUSION_REACTOR][Element::RESOURCE_FORMULA][Element::RESOURCE_ENERGY];
        // 30 * N * (1.05 + 0.01 * energy tech)^N, at 100 %
        self::assertEqualsWithDelta(30 * 5 * 1.05 ** 5, $energy(5, 10, 0), 1e-9);
        self::assertEqualsWithDelta(30 * 5 * 1.15 ** 5, $energy(5, 10, 0, 10), 1e-9);
        self::assertEqualsWithDelta(15 * 1.05, $energy(1, 5, 0), 1e-9);
    }

    public function testConsumptionRoundsDown(): void
    {
        $prices = [202 => ['speed' => 5000, 'consumption' => 10]];
        $distance = Navigation::distance(1, 1, 1, 2, 1, 1); // 2795
        // 1 + floor(C * (2700 + 95 * ES) / 35000 * (P / 100 + 1)^2)
        $expected = 1 + (int) floor(10 * 2795 / 35000 * 4);
        self::assertSame($expected, Navigation::consumption([202 => 1], 10, $distance, [], $prices));
    }

    public function testFleetSpeedScalesMaximumConsumptionForMixedShips(): void
    {
        $prices = [
            202 => ['speed' => 5000, 'consumption' => 10],
            203 => ['speed' => 20000, 'consumption' => 20],
        ];
        $fleet = [202 => 100, 203 => 100];
        self::assertSame(8501, Navigation::consumption($fleet, 10, 35000, [], $prices));
        self::assertSame(4782, Navigation::consumption($fleet, 5, 35000, [], $prices));
        self::assertSame(2572, Navigation::consumption($fleet, 1, 35000, [], $prices));
    }
}
