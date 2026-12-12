<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Combat\BattleEngine;
use Xmke\Xnova\Game\Combat\BattleOutcome;
use Xmke\Xnova\Game\Combat\CombatTechnology;
use Xmke\Xnova\Game\Element;

final class BattleEngineTest extends TestCase
{
    public function testUndefendedPlanetYieldsHalfItsStockWithinCargoLimits(): void
    {
        $tech = new CombatTechnology();
        $battle = (new BattleEngine())->fight([Element::ID_SHIP_LIGHT_TRANSPORT => 1], $tech, [], $tech);
        self::assertSame(BattleOutcome::AttackerWins, $battle->outcome);
        self::assertCount(1, $battle->rounds);
        self::assertTrue($battle->rounds[0]->isFinal());
        self::assertSame(['metal' => 50, 'crystal' => 5, 'deuterium_amount' => 1], $battle->loot(56, 101, 11, 3));
        self::assertSame(55, array_sum($battle->loot(55, 101, 11, 3)));
        self::assertSame(0, array_sum($battle->loot(-1, 101, 11, 3)));
    }

    public function testRicochetIsPerShotAndStrictlyBelowOnePercent(): void
    {
        $tech = new CombatTechnology();
        $fleet = [Element::ID_SHIP_LIGHT_FIGHTER => 1000];
        $dome = [Element::ID_DEFENSE_LARGE_SHIELD_DOME => 1];
        $blocked = (new BattleEngine(seed: 1))->fight($fleet, $tech, $dome, $tech);
        self::assertSame(BattleOutcome::Draw, $blocked->outcome);
        self::assertCount(7, $blocked->rounds);
        self::assertTrue($blocked->rounds[6]->isFinal());
        self::assertSame(0, array_sum($blocked->loot(100, 100, 100, 100)));

        // 100 damage is exactly 1% of the dome's 10,000 shield points.
        $pierced = (new BattleEngine(seed: 1))->fight($fleet, new CombatTechnology(weapons: 10), $dome, $tech);
        self::assertSame(BattleOutcome::AttackerWins, $pierced->outcome);
        self::assertSame(1, $pierced->rounds[0]->defenderFire?->shots);
    }

    public function testShieldHitCanTriggerExplosionOnDamagedHull(): void
    {
        // The cruiser damages the heavy fighter and dies. Only the cargo fires next round.
        $battle = (new BattleEngine(seed: 10))->fight(
            [Element::ID_SHIP_CRUISER => 1, Element::ID_SHIP_LIGHT_TRANSPORT => 1],
            new CombatTechnology(),
            [Element::ID_SHIP_HEAVY_FIGHTER => 1],
            new CombatTechnology(weapons: 200),
        );
        self::assertSame(5.0, $battle->rounds[1]->attackerFire?->damage);
        self::assertSame(5.0, $battle->rounds[1]->attackerFire?->absorbed);
        self::assertSame(0, array_sum($battle->defenderSurvivors));
        self::assertSame(0, array_sum($battle->attackerSurvivors));
        self::assertSame(BattleOutcome::DefenderWins, $battle->outcome);
        self::assertFalse($battle->lostContact());
        self::assertSame(8400.0, $battle->debrisMetal);
        self::assertSame(3900.0, $battle->debrisCrystal);
    }

    public function testAttackerLosesContactOnFirstRoundDestruction(): void
    {
        $tech = new CombatTechnology();
        $battle = (new BattleEngine())->fight([Element::ID_SHIP_SPY_DRONE => 1], $tech, [Element::ID_SHIP_CRUISER => 1], $tech);
        self::assertTrue($battle->lostContact());
        self::assertSame(300.0, $battle->debrisCrystal);
    }

    public function testGroundDefensesAreRepairedAfterDeterminingTheWinner(): void
    {
        $tech = new CombatTechnology();
        $battle = (new BattleEngine(seed: 10))->fight(
            [Element::ID_SHIP_DEATH_STAR => 50],
            $tech,
            [Element::ID_DEFENSE_ROCKET_LAUNCHER => 2000],
            $tech,
        );
        self::assertSame(BattleOutcome::AttackerWins, $battle->outcome);
        self::assertSame($battle->repairedDefenses, $battle->defenderSurvivors);
        self::assertEqualsWithDelta(1400, array_sum($battle->repairedDefenses), 100);
        self::assertSame(0.0, $battle->debrisMetal + $battle->debrisCrystal);
    }
}
