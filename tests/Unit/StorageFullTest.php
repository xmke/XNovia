<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Planet\ResourceUpdate;

/**
 * A resource is no longer produced once its storage is full.
 */
final class StorageFullTest extends TestCase
{
    private array $saved = [];

    protected function setUp(): void
    {
        foreach (['resource', 'reslist', 'ProdGrid', 'game_config'] as $name) {
            $this->saved[$name] = $GLOBALS[$name] ?? null;
        }
        $GLOBALS['resource'] = GameData::columns();
        $GLOBALS['reslist'] = GameData::types();
        $GLOBALS['ProdGrid'] = GameData::production();
        $GLOBALS['game_config'] = [
            'resource_multiplier' => 1, 'energy_multiplier' => 1,
            'metal_basic_income' => 20, 'crystal_basic_income' => 10, 'deuterium_basic_income' => 0,
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            $GLOBALS[$name] = $value;
        }
    }

    /** A planet with level 0 storages (capacity 10 000) and running mines, updated one hour later. */
    private function update(float $metal, float $crystal, float $deuterium): array
    {
        $resource = $GLOBALS['resource'];
        $planet = ['id' => 1, 'planet_type' => 1, 'temp_max' => 40, 'last_update' => 1000, 'metal' => $metal, 'crystal' => $crystal, 'deuterium' => $deuterium];
        foreach ($GLOBALS['reslist']['prod'] as $id) {
            $planet[$resource[$id]] = 0;
            $planet[$resource[$id] . '_percent'] = 10;
        }
        $planet[$resource[1]] = 10;
        $planet[$resource[2]] = 10;
        $planet[$resource[3]] = 10;
        $planet[$resource[4]] = 20;
        foreach ([22, 23, 24] as $store) {
            $planet[$resource[$store]] = 0;
        }
        $user = ['rpg_geologist' => 0, 'rpg_engineer' => 0, 'energy_tech' => 0];
        ResourceUpdate::update($user, $planet, 1000 + 3600, true);
        return $planet;
    }

    public function testProductionStopsAtTheCapacity(): void
    {
        $planet = $this->update(9990, 10000, 12000);
        self::assertSame(10000.0, $planet['metal_max']);
        self::assertEquals(10000, $planet['metal'], 'capped at the capacity');
        self::assertEquals(10000, $planet['crystal'], 'full: no production');
        self::assertEquals(12000, $planet['deuterium'], 'above the capacity: no production, nothing lost');
    }

    public function testEachResourceStopsOnItsOwn(): void
    {
        $planet = $this->update(10000, 0, 0);
        self::assertEquals(10000, $planet['metal']);
        self::assertGreaterThan(0, $planet['crystal']);
        self::assertGreaterThan(0, $planet['deuterium']);
    }

    public function testTheLiveBarStopsAtTheCapacity(): void
    {
        $rates = ResourceUpdate::rates($this->update(10000, 0, 0));
        self::assertSame(['amount', 'rate', 'max'], array_keys($rates['metal']));
        self::assertSame(10000.0, $rates['metal']['max']);
        self::assertStringContainsString('resource.amount >= resource.max', (string) file_get_contents(dirname(__DIR__, 2) . '/scripts/resources.js'));
    }
}
