<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Game\GameData;

/** Distances, flight times, speeds and fuel consumption (OGame formulas). */
final class Navigation
{
    /** Ship ids grouped by the drive technology that boosts them. */
    private const COMBUSTION = [203, 204, 209, 210];
    private const IMPULSE = [205, 206, 208];
    private const HYPERSPACE = [207, 213, 214, 215, 216];

    public static function distance(int $fromGalaxy, int $toGalaxy, int $fromSystem, int $toSystem, int $fromPlanet, int $toPlanet): int
    {
        if ($fromGalaxy !== $toGalaxy) {
            return abs($fromGalaxy - $toGalaxy) * 20000;
        }
        if ($fromSystem !== $toSystem) {
            return abs($fromSystem - $toSystem) * 5 * 19 + 2700;
        }
        if ($fromPlanet !== $toPlanet) {
            return abs($fromPlanet - $toPlanet) * 5 + 1000;
        }
        return 5;
    }

    /** One-way flight time in seconds. $speedPercent is 1..10 (10 = 100 %). */
    public static function duration(int|float $speedPercent, int|float $maxFleetSpeed, int|float $distance, float $speedFactor): int
    {
        return (int) round((35000 / $speedPercent * sqrt($distance * 10 / $maxFleetSpeed) + 10) / $speedFactor);
    }

    /** Speed factor of the game's fleet speed setting. */
    public static function speedFactor(): float
    {
        return self::gameSpeedFactor(Config::get('fleet_speed', '2500') ?? '2500');
    }

    public static function gameSpeedFactor(int|float|string $fleetSpeed): float
    {
        return (float) $fleetSpeed / 2500;
    }

    /** Speed of one ship type with the player's drive technologies (0 if it cannot fly). */
    public static function shipSpeed(int $ship, array $player, ?array $prices = null): float
    {
        $prices ??= GameData::prices();
        $base = (float) ($prices[$ship]['speed'] ?? 0);
        $combustion = (int) ($player['combustion_tech'] ?? 0);
        $impulse = (int) ($player['impulse_motor_tech'] ?? 0);
        $hyperspace = (int) ($player['hyperspace_motor_tech'] ?? 0);

        return match (true) {
            // Small cargo switches to the impulse drive at impulse level 5.
            $ship === 202 => $impulse >= 5
                ? $prices[$ship]['speed2'] * (1 + $impulse * 0.2)
                : $base + $base * $combustion * 0.1,
            // Bomber switches to the hyperspace drive at hyperspace level 8.
            $ship === 211 => $hyperspace >= 8
                ? $prices[$ship]['speed2'] * (1 + $hyperspace * 0.3)
                : $base + $base * $impulse * 0.2,
            in_array($ship, self::COMBUSTION, true) => $base + $base * $combustion * 0.1,
            in_array($ship, self::IMPULSE, true) => $base + $base * $impulse * 0.2,
            in_array($ship, self::HYPERSPACE, true) => $base + $base * $hyperspace * 0.3,
            default => 0.0,
        };
    }

    /**
     * @param array<int, int> $fleet [shipId => count]
     * @return array<int, float> [shipId => speed]
     */
    public static function fleetSpeeds(array $fleet, array $player, ?array $prices = null): array
    {
        $prices ??= GameData::prices();
        $speeds = [];
        foreach (array_keys($fleet) as $ship) {
            $speeds[$ship] = self::shipSpeed((int) $ship, $player, $prices);
        }
        return $speeds;
    }

    public static function shipConsumption(int $ship, array $player, ?array $prices = null): float
    {
        $prices ??= GameData::prices();
        // Only the small cargo changes drive (impulse level 5) and burns more fuel with it.
        $upgraded = $ship === 202 && (int) ($player['impulse_motor_tech'] ?? 0) >= 5;
        return (float) $prices[$ship][$upgraded ? 'consumption2' : 'consumption'];
    }

    /**
     * Deuterium needed for the whole trip. $speedPercent is 1..10 (10 = 100 %).
     * @param array<int, int> $fleet [shipId => count]
     */
    public static function consumption(array $fleet, int|float $speedPercent, int|float $distance, array $player, ?array $prices = null): int
    {
        $prices ??= GameData::prices();
        $speeds = self::fleetSpeeds($fleet, $player, $prices);
        $flyableSpeeds = array_filter($speeds, static fn (float $speed): bool => $speed > 0);
        if ($flyableSpeeds === []) {
            return 1;
        }
        $maxFleetSpeed = min($flyableSpeeds);
        $maxConsumption = 0.0;
        foreach ($fleet as $ship => $count) {
            $ship = (int) $ship;
            $shipSpeed = $speeds[$ship];
            if ($ship <= 0 || $shipSpeed <= 0) {
                continue;
            }
            $maxConsumption += self::shipConsumption($ship, $player, $prices) * $count * $distance / 35000
                * (1 + sqrt($maxFleetSpeed / $shipSpeed)) ** 2;
        }
        return (int) floor($maxConsumption * ((10 + $speedPercent) / 20) ** 2) + 1;
    }
}
