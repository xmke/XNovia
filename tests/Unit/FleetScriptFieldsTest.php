<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The fleet pages give scripts/fleets.js the fields its computations read: the cargo left
 * (maxResource, calculateTransportCapacity) needs the flight duration, hence the speed factor.
 */
final class FleetScriptFieldsTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function cargoTemplates(): iterable
    {
        foreach (glob(dirname(__DIR__, 2) . '/templates/OpenGame/fleet*.tpl') ?: [] as $file) {
            $source = (string) file_get_contents($file);
            if (str_contains($source, 'scripts/fleets.js') && preg_match('/data-(click|change)="[^"]*\b(maxResources?|calculateTransportCapacity|shortInfo)\b/', $source)) {
                yield basename($file) => [$source];
            }
        }
    }

    #[DataProvider('cargoTemplates')]
    public function testSpeedFactorFieldIsPresent(string $source): void
    {
        if (!preg_match('/data-(click|change)="[^"]*\b(maxResources?|calculateTransportCapacity)\b/', $source) && !str_contains($source, 'id="distance"')) {
            self::markTestSkipped('Ship choice page: shortInfo shows nothing there.');
        }
        self::assertMatchesRegularExpression('/<input type="hidden" name="speedfactor" value="\{\{speed_factor\}\}"/', $source);
    }
}
