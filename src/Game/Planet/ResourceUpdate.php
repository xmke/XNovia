<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Core\Database;

/**
 * Production of the planets. The resources themselves are counted by the background worker
 * (Game\Planet\ResourceWorker, install/resource-worker.php): the pages only read them.
 *
 * The worker stores, for each planet, the production per hour, the energy, the storage
 * capacities and the production per second (production()). Whatever changes them (a level, a
 * production percentage, an officer, a technology...) marks the planet with invalidatePlanet()
 * or invalidatePlayer(), or with self::INVALIDATE in its own statement: the worker computes the
 * planet again at its next tick.
 */
final class ResourceUpdate
{
    /** Assignment that marks the production of a planet to be computed again (planets table). */
    // Preserve an earlier calendar cutoff when a worker wakes after the deadline.
    public const string INVALIDATE = 'production_dirty = production_dirty + 1, rate_until = '
        . 'LEAST(UNIX_TIMESTAMP(NOW(6)), COALESCE(NULLIF(rate_until, 0), UNIX_TIMESTAMP(NOW(6))))';

    /** Capacity of a storage building: 5000 * floor(2.5 * exp(20 * level / 33)), plus the storekeeper bonus. */
    public static function storageCapacity($level, $user): float
    {
        return 5000 * floor(2.5 * exp(20 * (int) $level / 33)) * (1 + ((int) ($user['rpg_storekeeper'] ?? 0) * 0.5));
    }

    /** Percentage (0-100) at which the mines run: reduced when the energy does not cover their consumption. */
    public static function productionLevel(array $planet): int
    {
        // The mines' consumption is stored as a negative energy value.
        $needed = abs((float) $planet['energy_used']);
        if ($needed == 0 || $planet['energy_max'] >= $needed) {
            return 100;
        }
        // Not enough energy (none at all in vacation mode): production is reduced proportionally.
        // The basic income is paid in every case.
        return (int) max(0, min(100, floor(($planet['energy_max'] / $needed) * 100)));
    }

    /**
     * Production of a planet from its buildings, the officers and technologies of its owner and
     * the settings of its universe (running events included): what the worker stores.
     *
     * @param array<string, mixed> $planet planets row joined with planets_ships (solar satellites)
     * @param array<string, mixed> $player energy_tech, rpg_geologist, rpg_engineer, rpg_storekeeper
     * @param array<string, mixed> $config settings of the universe
     * @return array<string, float|int> columns of the planets table
     */
    public static function production(array $planet, array $player, array $config): array
    {
        global $ProdGrid, $resource, $reslist;
        $values = [];
        foreach (['metal' => 22, 'crystal' => 23, 'deuterium' => 24] as $type => $store) {
            $values[$type . '_max'] = self::storageCapacity($planet[$resource[$store]] ?? 0, $player);
        }
        $caps = ['metal_perhour' => 0, 'crystal_perhour' => 0, 'deuterium_perhour' => 0, 'energy_used' => 0, 'energy_max' => 0];
        $isMoon = $planet['planet_type'] == 3;
        if (!$isMoon) {
            $multiplier = (float) ($config['resource_multiplier'] ?? 1);
            $energyMultiplier = (float) ($config['energy_multiplier'] ?? 1);
            $geologist = 1 + ((int) ($player['rpg_geologist'] ?? 0) * 0.05);
            $engineer = 1 + ((int) ($player['rpg_engineer'] ?? 0) * 0.05);
            $energyTech = (int) ($player['energy_tech'] ?? 0);
            foreach ($reslist['prod'] as $id) {
                $column = $resource[$id];
                if (!isset($ProdGrid[$id]) || empty($planet[$column])) {
                    continue; // level 0 (or no satellite): no production, no consumption
                }
                $formula = static fn (string $type) => $ProdGrid[$id]['formula'][$type]($planet[$column], $planet[$column . '_percent'], $planet['temp_max'], $energyTech);
                foreach (['metal', 'crystal', 'deuterium'] as $type) {
                    $caps[$type . '_perhour'] += floor($formula($type) * $multiplier * $geologist);
                }
                $caps[$id < 4 ? 'energy_used' : 'energy_max'] += floor($formula('energy') * $energyMultiplier * $engineer);
            }
        }
        $values += $caps;
        $level = self::productionLevel($caps);
        foreach (['metal', 'crystal', 'deuterium'] as $type) {
            // Moons do not produce resources, not even the basic income.
            $values[$type . '_rate'] = $isMoon ? 0.0
                : ($caps[$type . '_perhour'] / 3600) * (0.01 * $level)
                    + ((float) ($config[$type . '_basic_income'] ?? 0) / 3600) * (float) ($config['resource_multiplier'] ?? 1);
        }
        return $values;
    }

    /**
     * Resources, gain per second and storage capacity of a planet at the time of the query:
     * lets the browser estimate the resources between two refreshes (scripts/resources.js).
     * @return array<string, array{amount: float, rate: float, max: float}>
     */
    public static function rates(array $planet): array
    {
        $rates = [];
        foreach (['metal', 'crystal', 'deuterium'] as $type) {
            $rates[$type] = ['amount' => (float) $planet[$type], 'rate' => (float) ($planet[$type . '_rate'] ?? 0), 'max' => (float) $planet[$type . '_max']];
        }
        return $rates;
    }

    /** Seconds since the worker last counted the resources of the planet (0 when unknown). */
    public static function age(array $planet, ?float $now = null): float
    {
        $producedAt = (float) ($planet['produced_at'] ?? 0);
        return $producedAt > 0 ? max(0.0, ($now ?? microtime(true)) - $producedAt) : 0.0;
    }

    /** The production of this planet changed: computed again by the worker at its next tick. */
    public static function invalidatePlanet(int $planetId): void
    {
        Database::query('UPDATE {{table}} SET ' . self::INVALIDATE . ' WHERE universe_id = {{universe}} AND id = ?', 'planets', [$planetId]);
    }

    /** Something of the player that changes the production of all its planets (officer, technology...). */
    public static function invalidatePlayer(int $playerId): void
    {
        Database::query('UPDATE {{table}} SET ' . self::INVALIDATE . ', shipyard_due = IF(shipyard_due IS NULL, NULL, 0) WHERE universe_id = {{universe}} AND id_owner = ?', 'planets', [$playerId]);
    }
}
