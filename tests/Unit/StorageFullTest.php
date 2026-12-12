<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Planet\ResourceUpdate;

/**
 * Production stored by the background worker, and the storage limit of its credits.
 */
final class StorageFullTest extends TestCase
{
    private array $saved = [];

    private const array CONFIG = [
        'resource_multiplier' => 1, 'energy_multiplier' => 1,
        'metal_basic_income' => 20, 'crystal_basic_income' => 10, 'deuterium_basic_income' => 0,
    ];

    protected function setUp(): void
    {
        foreach (['resource', 'reslist', 'ProdGrid'] as $name) {
            $this->saved[$name] = $GLOBALS[$name] ?? null;
        }
        $GLOBALS['resource'] = GameData::columns();
        $GLOBALS['reslist'] = GameData::types();
        $GLOBALS['ProdGrid'] = GameData::production();
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            $GLOBALS[$name] = $value;
        }
    }

    /** A planet with level 0 storages (capacity 10 000) and running mines. */
    private static function planet(int $type = 1, int $solarPlant = 20): array
    {
        $resource = $GLOBALS['resource'];
        $planet = ['id' => 1, 'planet_type' => $type, 'temp_max' => 40, 'metal' => 0, 'crystal' => 0, 'deuterium' => 0];
        foreach ($GLOBALS['reslist']['prod'] as $id) {
            $planet[$resource[$id]] = 0;
            $planet[$resource[$id] . '_percent'] = 10;
        }
        $planet[$resource[1]] = 10;
        $planet[$resource[2]] = 10;
        $planet[$resource[3]] = 10;
        $planet[$resource[4]] = $solarPlant;
        foreach ([22, 23, 24] as $store) {
            $planet[$resource[$store]] = 0;
        }
        return $planet;
    }

    private static function production(array $planet, array $config = self::CONFIG): array
    {
        return ResourceUpdate::production($planet, ['rpg_geologist' => 0, 'rpg_engineer' => 0, 'energy_tech' => 0], $config);
    }

    public function testStorageAndRatesAreStored(): void
    {
        $values = self::production(self::planet());
        self::assertSame(10000.0, $values['metal_max']);
        self::assertGreaterThan(0, $values['metal_perhour']);
        // Enough energy: per hour / 3600, plus the basic income.
        self::assertEqualsWithDelta($values['metal_perhour'] / 3600 + 20 / 3600, $values['metal_rate'], 1e-9);
        self::assertEqualsWithDelta($values['crystal_perhour'] / 3600 + 10 / 3600, $values['crystal_rate'], 1e-9);
        self::assertLessThan(0, $values['energy_used']);
    }

    public function testMissingEnergyReducesTheMinesNotTheBasicIncome(): void
    {
        $values = self::production(self::planet(1, 0));
        self::assertSame(0, (int) $values['energy_max']);
        self::assertEqualsWithDelta(20 / 3600, $values['metal_rate'], 1e-9);
    }

    public function testMoonsProduceNothing(): void
    {
        $values = self::production(self::planet(3));
        self::assertSame([0.0, 0.0, 0.0], [$values['metal_rate'], $values['crystal_rate'], $values['deuterium_rate']]);
    }

    public function testEventsMultiplyTheProduction(): void
    {
        $normal = self::production(self::planet());
        $event = self::production(self::planet(), ['resource_multiplier' => 2] + self::CONFIG);
        self::assertGreaterThan($normal['metal_rate'] * 1.9, $event['metal_rate']);
    }

    public function testCreditsStopAtTheCapacity(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Game/Planet/ResourceWorker.php');
        // Full storage: nothing produced; otherwise never above the storage.
        self::assertStringContainsString('IF(`{$type}` >= `{$type}_max`, `{$type}`,', $source);
        self::assertStringContainsString('LEAST(`{$type}_max`,', $source);
    }

    public function testTheLiveBarReadsTheStoredValues(): void
    {
        $planet = ['metal' => '10000.5', 'crystal' => '5', 'deuterium' => '0', 'metal_max' => '10000', 'crystal_max' => '10000', 'deuterium_max' => '10000',
            'metal_rate' => '1.5', 'crystal_rate' => '0.5', 'deuterium_rate' => '0', 'produced_at' => '1000.5'];
        $rates = ResourceUpdate::rates($planet);
        self::assertSame(['amount', 'rate', 'max'], array_keys($rates['metal']));
        self::assertSame(['amount' => 10000.0, 'rate' => 1.5, 'max' => 10000.0], $rates['metal']);
        self::assertSame(2.0, ResourceUpdate::age($planet, 1002.5));
        self::assertStringContainsString('resource.amount >= resource.max', (string) file_get_contents(dirname(__DIR__, 2) . '/scripts/resources.js'));
    }
}
