<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Planet\LiveResources;
use Xmke\Xnova\Game\Planet\PlanetUnits;

final class LiveResourcesTest extends TestCase
{
    public function testTheViewStillRequiresAUniverse(): void
    {
        $this->expectException(\LogicException::class);
        \Xmke\Xnova\Core\Database::requireUniverseFilter('SELECT metal FROM {{table}}planets_live', '');
    }

    public function testReadsOnlyChangePlanetStocks(): void
    {
        $sql = 'SELECT p.metal, g.metal FROM ' . PlanetUnits::JOIN . ' JOIN {{table}}galaxy g ON g.id_planet = p.id';
        self::assertSame(str_replace('planets AS p', 'planets_live AS p', $sql), LiveResources::statement($sql, ''));
        foreach (['galaxy', 'stock_accounts', 'fleets', 'planets_ships'] as $table) {
            $sql = 'UPDATE {{table}} SET metal = metal + ? WHERE universe_id = {{universe}}';
            self::assertSame($sql, LiveResources::statement($sql, $table));
        }
        foreach (['SELECT metal_mine, metal_rate FROM {{table}}', 'UPDATE {{table}} SET metal_mine = ? WHERE id = ?',
            'UPDATE {{table}} SET metal = ?, produced_at = ? WHERE id = ?'] as $sql) {
            self::assertSame($sql, LiveResources::statement($sql, 'planets'));
        }
    }

    public function testShipyardPaymentAndFleetLaunchUseOneClock(): void
    {
        $sql = 'UPDATE ' . PlanetUnits::JOIN_SHIPS . ' SET `metal` = GREATEST(`metal` - ?, 0),
            light_fighter = light_fighter - ? WHERE p.id = ? AND `metal` >= ? AND light_fighter >= ?';
        $live = LiveResources::statement($sql, '');
        self::assertSame(2, substr_count($live, LiveResources::amount('metal', 'p.')));
        self::assertStringContainsString('p.crystal = ' . LiveResources::amount('crystal', 'p.'), $live);
        self::assertStringContainsString('p.deuterium = ' . LiveResources::amount('deuterium', 'p.'), $live);
        self::assertStringContainsString('light_fighter = light_fighter - ?', $live);
        self::assertSame(5, substr_count($live, '?'));
        self::assertSame(1, substr_count($live, 'p.produced_at = GREATEST'));
    }

    public function testCheckpointFilterDoesNotBypassSettlement(): void
    {
        $sql = 'UPDATE {{table}}planets AS home SET home.metal = home.metal - ? WHERE home.produced_at > 0';
        $live = LiveResources::statement($sql, '');
        self::assertStringContainsString('home.metal = ' . LiveResources::amount('metal', 'home.'), $live);
        self::assertStringContainsString('home.produced_at = GREATEST', $live);
    }

    public function testMerchantAndAdminKeepTheOtherBalances(): void
    {
        $sql = 'UPDATE {{table}} SET crystal = crystal + ?, `deuterium` = `deuterium` - ?
            WHERE id = ? AND `deuterium` >= ?';
        $live = LiveResources::statement($sql, 'planets');
        self::assertStringContainsString('crystal = ' . LiveResources::amount('crystal') . ' + ?', $live);
        self::assertSame(2, substr_count($live, LiveResources::amount('deuterium')));
        self::assertStringContainsString('metal = ' . LiveResources::amount('metal'), $live);
        $admin = LiveResources::statement('UPDATE {{table}} SET `metal` = ? WHERE id = ?', 'planets');
        self::assertStringContainsString('SET `metal` = ?, crystal = ', $admin);
    }
}
