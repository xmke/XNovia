<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Combat\CombatTechnology;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Http\Routes;

final class FleetCommandersTest extends TestCase
{
    public function testLevelsFollowTheSquareOfTheExperience(): void
    {
        self::assertSame(0, FleetCommanders::level(0));
        self::assertSame(0, FleetCommanders::level(99));
        self::assertSame(1, FleetCommanders::level(100));
        self::assertSame(2, FleetCommanders::level(400));
        self::assertSame(FleetCommanders::maxLevel(), FleetCommanders::level(PHP_INT_MAX >> 8));
        for ($level = 0; $level <= FleetCommanders::maxLevel(); $level++) {
            self::assertSame($level, FleetCommanders::level(FleetCommanders::xpFor($level)));
        }
    }

    public function testEachLevelGivesOneSkillPoint(): void
    {
        $commander = ['xp' => FleetCommanders::xpFor(5), 'attack' => 2, 'speed' => 1, 'fuel' => 0];
        self::assertSame(2, FleetCommanders::freePoints($commander));
        self::assertSame(0, FleetCommanders::freePoints(['xp' => 0, 'attack' => 3, 'speed' => 0, 'fuel' => 0]));
    }

    public function testRecruitmentCostDoublesWithEachCommander(): void
    {
        self::assertSame(['metal' => 20000, 'crystal' => 20000, 'deuterium' => 10000], FleetCommanders::recruitCost(0));
        self::assertSame(['metal' => 80000, 'crystal' => 80000, 'deuterium' => 40000], FleetCommanders::recruitCost(2));
    }

    public function testBonusesAreThreePercentPerPoint(): void
    {
        self::assertSame(['attack' => 0.0, 'speed' => 0.0, 'fuel' => 0.0], FleetCommanders::bonus(null));
        $bonus = FleetCommanders::bonus(['attack' => 10, 'speed' => 1, 'fuel' => 4]);
        self::assertEqualsWithDelta(0.30, $bonus['attack'], 1e-9);
        self::assertEqualsWithDelta(0.03, $bonus['speed'], 1e-9);
        self::assertEqualsWithDelta(0.12, $bonus['fuel'], 1e-9);
    }

    public function testExperienceDependsOnTheOutcomeAndTheEnemyLosses(): void
    {
        self::assertSame(60, FleetCommanders::experience('a', 0));
        self::assertSame(40, FleetCommanders::experience('r', 9999));
        self::assertSame(21, FleetCommanders::experience('w', 10000));
        self::assertSame(260, FleetCommanders::experience('a', 1e12));
    }

    public function testRansomGrowsWithTheLevel(): void
    {
        self::assertSame(['metal' => 10000, 'crystal' => 10000, 'deuterium' => 5000], FleetCommanders::ransom(['xp' => 0]));
        self::assertSame(['metal' => 40000, 'crystal' => 40000, 'deuterium' => 20000], FleetCommanders::ransom(['xp' => FleetCommanders::xpFor(3)]));
    }

    public function testAttackBonusAddsToTheResearch(): void
    {
        $research = new CombatTechnology(weapons: 5, shielding: 2, armour: 1, admiral: 2);
        $led = $research->withAttackBonus(0.3);
        self::assertEqualsWithDelta($research->attackFactor() + 0.3, $led->attackFactor(), 1e-9);
        self::assertSame($research->shieldFactor(), $led->shieldFactor());
        self::assertSame($research->hullFactor(), $led->hullFactor());
    }

    public function testNamesAndPage(): void
    {
        self::assertMatchesRegularExpression('/^\S+ \S+$/', FleetCommanders::randomName());
        self::assertLessThanOrEqual(40, strlen(FleetCommanders::randomName()));
        self::assertNotNull(Routes::find('commanders'));
    }

    public function testEveryLanguageDefinesTheMessages(): void
    {
        $english = self::strings('en');
        $french = self::strings('fr');
        self::assertSame(array_keys($english), array_keys($french));
        foreach ($english as $key => $text) {
            self::assertSame(preg_match_all('/%(\d\$)?s/', $text), preg_match_all('/%(\d\$)?s/', $french[$key]), $key);
        }
    }

    private static function strings(string $language): array
    {
        $lang = [];
        $lang = \Xmke\Xnova\Common\Language::strings($language, ['commanders']);
        return $lang;
    }
}
