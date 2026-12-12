<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\FleetInsurance;
use Xmke\Xnova\Game\Market\Market;
use Xmke\Xnova\Http\Routes;
use Xmke\Xnova\Lobby\UniverseSettings;

final class FeaturesTest extends TestCase
{
    private array $savedConfig = [];

    protected function setUp(): void
    {
        $this->savedConfig = is_array($GLOBALS['game_config'] ?? null) ? $GLOBALS['game_config'] : [];
        $GLOBALS['game_config'] = [];
    }

    protected function tearDown(): void
    {
        $GLOBALS['game_config'] = $this->savedConfig;
    }

    public function testTheThreeListsDescribeTheSameSettings(): void
    {
        self::assertSame(array_keys(Features::SETTINGS), array_keys(Features::DEFAULTS));
        self::assertSame(array_keys(Features::SETTINGS), array_keys(Features::EDITABLE));
        foreach (Features::SETTINGS as $name => $setting) {
            self::assertSame((string) $setting[0], Features::DEFAULTS[$name], $name);
            self::assertSame(isset($setting[1]) ? [$setting[1], $setting[2]] : null, Features::EDITABLE[$name], $name);
            self::assertNotNull(Features::groupOf($name), $name);
            if (isset($setting[1])) {
                self::assertLessThanOrEqual(9999999999, $setting[2], $name);
                self::assertTrue($setting[0] >= $setting[1] && $setting[0] <= $setting[2], $name);
            }
        }
        self::assertSame('', Features::inconsistent(Features::DEFAULTS));
    }

    public function testUniversesGetTheSettings(): void
    {
        foreach (Features::DEFAULTS as $name => $value) {
            self::assertSame($value, UniverseSettings::DEFAULTS[$name]);
            self::assertArrayHasKey($name, UniverseSettings::EDITABLE);
        }
        self::assertSame('75', UniverseSettings::clean('ins_coverage', '75'));
        self::assertNull(UniverseSettings::clean('ins_coverage', '0'));
        self::assertSame('0', UniverseSettings::clean('mkt_enabled', ''));
        self::assertNotNull(Routes::find('admin/features'));
    }

    public function testValuesAreReadSafely(): void
    {
        self::assertSame(50, Features::int('ins_coverage'));
        self::assertTrue(Features::enabled('market'));
        $GLOBALS['game_config'] = ['ins_coverage' => '500', 'cmd_max' => 'x', 'mkt_enabled' => '0', 'mkt_intercept' => '1', 'cmd_enabled' => '7'];
        self::assertSame(100, Features::int('ins_coverage'));
        self::assertSame(5, Features::int('cmd_max'));
        self::assertFalse(Features::enabled('market'));
        self::assertFalse(Features::enabled('intercept'), 'no interception without the market');
        self::assertFalse(Features::enabled('commanders'));
        $this->expectException(\InvalidArgumentException::class);
        Features::int('nothing');
    }

    public function testTheGameFollowsTheSettings(): void
    {
        $GLOBALS['game_config'] = [
            'ins_coverage' => '80', 'ins_base_rate' => '1000', 'ins_max_rate' => '1500', 'ins_free_target' => '100',
            'cmd_xp_level' => '50', 'cmd_cost_growth' => '150', 'cmd_bonus_attack' => '5', 'cmd_xp_win' => '10',
            'mkt_min_ratio' => '90', 'mkt_max_ratio' => '110', 'mkt_min_amount' => '10',
        ];
        self::assertSame(['metal' => 800, 'crystal' => 0, 'deuterium' => 0], FleetInsurance::payout(['metal' => 1000, 'crystal' => 0, 'deuterium' => 0]));
        self::assertSame(1000, FleetInsurance::rate(1.0, FleetInsurance::targetFactor(1000, null)));
        self::assertSame(1500, FleetInsurance::rate(2.0, 1.0));
        self::assertSame(2, FleetCommanders::level(200));
        self::assertSame(45000, FleetCommanders::recruitCost(2)['metal']);
        self::assertEqualsWithDelta(0.5, FleetCommanders::bonus(['attack' => 10, 'speed' => 0, 'fuel' => 0])['attack'], 1e-9);
        self::assertSame(10, FleetCommanders::experience('a', 0));
        self::assertSame('ratio', Market::validate('metal', 100000, 'crystal', 40000));
        self::assertSame('', Market::validate('metal', 100, 'crystal', 50));
    }

    public function testInconsistentValuesAreNamed(): void
    {
        self::assertSame('ins_min_rate', Features::inconsistent(['ins_min_rate' => 5000, 'ins_max_rate' => 100] + Features::DEFAULTS));
        self::assertSame('cmd_bonus_fuel', Features::inconsistent(['cmd_bonus_fuel' => 10] + Features::DEFAULTS));
        self::assertSame('mkt_min_ratio', Features::inconsistent(['mkt_min_ratio' => 150] + Features::DEFAULTS));
        self::assertSame('mkt_max_ratio', Features::inconsistent(['mkt_max_ratio' => 90] + Features::DEFAULTS));
    }

    public function testEveryLanguageLabelsEverySetting(): void
    {
        foreach (['en', 'fr'] as $language) {
            $lang = [];
            $lang = \Xmke\Xnova\Common\Language::strings($language, ['features']);
            foreach (array_keys(Features::SETTINGS) as $name) {
                self::assertArrayHasKey('feat_' . $name, $lang, "{$language} {$name}");
            }
            foreach (array_keys(Features::GROUPS) as $group) {
                self::assertArrayHasKey('feat_group_' . $group, $lang);
            }
            $groups = Features::formGroups([], $lang);
            self::assertCount(3, $groups);
            self::assertSame(count(Features::SETTINGS), array_sum(array_map(static fn (array $g): int => count($g['fields']), $groups)));
        }
    }
}
