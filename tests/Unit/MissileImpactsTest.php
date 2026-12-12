<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Missile\MissileAttack;
use Xmke\Xnova\Game\Missile\MissileImpacts;
use Xmke\Xnova\Tests\Support\ScriptedPdo;

final class MissileImpactsTest extends TestCase
{
    private const array DEFENSES = [
        'missile_launcher' => 50, 'small_laser' => 40, 'big_laser' => 30, 'gauss_cannon' => 20, 'ion_cannon' => 10,
        'plasma_cannon' => 5, 'small_protection_shield' => 1, 'big_protection_shield' => 1,
        'interplanetary_missile' => 0, 'interceptor_missile' => 2,
    ];

    private mixed $savedLang = null;
    private mixed $savedFields = null;

    protected function setUp(): void
    {
        $this->savedLang = $GLOBALS['lang'] ?? null;
        $this->savedFields = $GLOBALS['messfields'] ?? null;
        $GLOBALS['messfields'] = [0 => 'mnl_spy', 100 => 'new_message'];
    }

    protected function tearDown(): void
    {
        ScriptedPdo::reset();
        $GLOBALS['lang'] = $this->savedLang;
        $GLOBALS['messfields'] = $this->savedFields;
    }

    public function testReadsBothTechnologiesInOneQuery(): void
    {
        global $lang;
        $lang['missile_attack_report'] = '%s %s %s %s';
        $connection = ScriptedPdo::install([
            '/FROM game_missile_attacks/' => [[
                'id' => 7, 'galaxy' => 1, 'system' => 2, 'planet' => 3, 'owner' => 20, 'target_id' => 10,
                'missile_count' => 12, 'primary_target' => 0,
            ]],
            '/JOIN game_planets_defense/' => [['id' => 99, 'name' => 'Target'] + self::DEFENSES],
            '/FROM game_users_tech/' => [
                ['uid' => 10, 'defence_tech' => 3, 'military_tech' => 1],
                ['uid' => 20, 'defence_tech' => 0, 'military_tech' => 5],
            ],
        ]);

        MissileImpacts::process([7], time());

        self::assertCount(1, $connection->matching('/game_users_tech/'));
        $expected = MissileAttack::resolve(3, 5, 12, array_values(self::DEFENSES), 0);
        $update = array_values(array_filter($connection->statements, static fn (array $s): bool => str_starts_with($s['sql'], 'UPDATE game_planets_defense')));
        self::assertSame(array_map('strval', array_map('intval', array_slice($expected['remaining'], 0, 10))), array_slice(array_values($update[0]['parameters']), 0, 10));
    }

    public function testTheReportRaisesTheUnreadCounterOfItsType(): void
    {
        global $lang;
        $lang['missile_attack_report'] = '%s %s %s %s';
        $connection = ScriptedPdo::install([
            '/FROM game_missile_attacks/' => [[
                'id' => 7, 'galaxy' => 1, 'system' => 2, 'planet' => 3, 'owner' => 20, 'target_id' => 10,
                'missile_count' => 12, 'primary_target' => 0,
            ]],
            '/JOIN game_planets_defense/' => [['id' => 99, 'name' => 'Target'] + self::DEFENSES],
        ]);

        MissileImpacts::process([7], time());

        $counters = array_values(array_filter($connection->statements, static fn (array $s): bool => str_contains($s['sql'], 'JOIN game_users_mnl')));
        self::assertCount(1, $counters);
        self::assertStringContainsString('`mnl_spy` = `mnl_spy` + 1', $counters[0]['sql']);
        self::assertSame([10], array_values($counters[0]['parameters']));
    }
}
