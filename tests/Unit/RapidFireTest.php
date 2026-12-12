<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Combat\BattleEngine;
use Xmke\Xnova\Game\Combat\CombatTechnology;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

final class RapidFireTest extends TestCase
{
    public function testComparisonTableForAvailableUnits(): void
    {
        $standard = [210 => 5, 212 => 5];
        $rates = array_fill_keys([202, 203, 204, 205, 207, 208, 209], $standard);
        $rates[206] = $standard + [204 => 6, 401 => 10];
        $rates[211] = $standard + [401 => 20, 402 => 20, 403 => 10, 404 => 5, 405 => 10, 406 => 5];
        $rates[213] = $standard + [215 => 2, 402 => 10];
        $rates[214] = [
            202 => 250, 203 => 250, 204 => 200, 205 => 100, 206 => 33, 207 => 30,
            208 => 250, 209 => 250, 210 => 1250, 211 => 25, 212 => 1250, 213 => 5,
            215 => 15, 401 => 200, 402 => 200, 403 => 100, 404 => 50, 405 => 100,
        ];
        $rates[215] = $standard + [202 => 3, 203 => 3, 205 => 4, 206 => 4, 207 => 7];
        $rates += array_fill_keys([210, 212, 401, 402, 403, 404, 405, 406, 407, 408], []);

        foreach ($rates as $unit => $expected) {
            $actual = GameData::combat()[$unit][Element::ID_COMBAT_RAPID_FIRE];
            ksort($expected);
            ksort($actual);
            self::assertSame($expected, $actual, "Rapid fire for unit $unit");
        }
    }

    public function testCruisersDrawANewTargetAfterEachShot(): void
    {
        $tech = new CombatTechnology();
        $result = (new BattleEngine(seed: 42))->fight(
            [Element::ID_SHIP_CRUISER => 10000],
            $tech,
            [Element::ID_DEFENSE_ROCKET_LAUNCHER => 2, Element::ID_DEFENSE_LIGHT_LASER => 1],
            $tech,
        );

        // P(another shot) = 2/3 × 9/10 = 0.6, hence 1/(1-0.6) = 2.5 shots per cruiser.
        $round = $result->rounds[0];
        self::assertEqualsWithDelta(25000, $round->attackerFire?->shots, 1000);
        self::assertSame(3, $round->defenderFire?->shots);
    }

    public function testDefendingBombersFireRepeatedlyAgainstProbes(): void
    {
        $tech = new CombatTechnology();
        $result = (new BattleEngine(seed: 42))->fight(
            [Element::ID_SHIP_SPY_DRONE => 1],
            $tech,
            [Element::ID_SHIP_BOMBER => 10000],
            $tech,
        );
        self::assertEqualsWithDelta(50000, $result->rounds[0]->defenderFire?->shots, 2500);
    }
}
