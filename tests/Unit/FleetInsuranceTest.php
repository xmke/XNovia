<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Fleet\FleetInsurance;

final class FleetInsuranceTest extends TestCase
{
    private const array PRICES = [
        202 => ['metal' => 2000, 'crystal' => 2000, 'deuterium' => 0],
        204 => ['metal' => 3000, 'crystal' => 1000, 'deuterium' => 0],
    ];

    public function testValueIsTheCostOfTheShips(): void
    {
        self::assertSame(
            ['metal' => 2 * 2000 + 3 * 3000, 'crystal' => 2 * 2000 + 3 * 1000, 'deuterium' => 0],
            FleetInsurance::value([202 => 2, 204 => 3], self::PRICES)
        );
        self::assertSame(['metal' => 0, 'crystal' => 0, 'deuterium' => 0], FleetInsurance::value([], self::PRICES));
    }

    public function testHistoryFactorGoesFromOneToThree(): void
    {
        self::assertSame(1.0, FleetInsurance::historyFactor(0, 100000));
        self::assertEqualsWithDelta(2.0, FleetInsurance::historyFactor(100000, 100000), 1e-9);
        self::assertLessThan(3.0, FleetInsurance::historyFactor(1e12, 1));
        self::assertGreaterThan(2.9, FleetInsurance::historyFactor(1e12, 1));
    }

    public function testTargetFactorFollowsTheScoreRatio(): void
    {
        self::assertSame(0.5, FleetInsurance::targetFactor(1000, null));
        self::assertSame(1.0, FleetInsurance::targetFactor(1000, 1000));
        self::assertSame(2.0, FleetInsurance::targetFactor(1000, 4000));
        self::assertSame(2.0, FleetInsurance::targetFactor(1000, 1e9));
        self::assertSame(0.5, FleetInsurance::targetFactor(1000, 0));
        self::assertSame(2.0, FleetInsurance::targetFactor(0, 10));
    }

    public function testRateStaysWithinBounds(): void
    {
        self::assertSame(FleetInsurance::BASE_RATE, FleetInsurance::rate(1.0, 1.0));
        self::assertSame(250, FleetInsurance::rate(1.0, 0.5));
        self::assertSame(FleetInsurance::MAX_RATE, FleetInsurance::rate(3.0, 2.0));
        self::assertSame(FleetInsurance::MIN_RATE, FleetInsurance::rate(0.01, 0.5));
    }

    public function testPremiumIsRoundedUpAndPayoutDown(): void
    {
        $value = ['metal' => 13001, 'crystal' => 7, 'deuterium' => 0];
        self::assertSame(['metal' => 651, 'crystal' => 1, 'deuterium' => 0], FleetInsurance::premium($value, 500));
        self::assertSame(['metal' => 6500, 'crystal' => 3, 'deuterium' => 0], FleetInsurance::payout($value));
    }

    public function testEveryLanguageDefinesTheMessages(): void
    {
        $english = self::strings('en');
        $french = self::strings('fr');
        self::assertSame(array_keys($english), array_keys($french));
        foreach ($english as $key => $text) {
            self::assertSame(substr_count($text, '%s'), substr_count($french[$key], '%s'), $key);
        }
    }

    private static function strings(string $language): array
    {
        $lang = [];
        include dirname(__DIR__, 2) . "/language/{$language}/insurance.mo";
        return $lang;
    }
}
