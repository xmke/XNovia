<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Game\Shipyard;

/** Resource production of a planet since its last update. */
final class ResourceUpdate
{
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
     * Resources, gain per second and storage capacity of a planet that
     * update() has just brought up to date: lets the browser estimate the resources between
     * two refreshes (scripts/resources.js).
     * @return array<string, array{amount: float, rate: float, max: float}>
     */
    public static function rates(array $planet): array
    {
        global $game_config;
        $level = self::productionLevel($planet);
        $isMoon = $planet['planet_type'] == 3;
        $rates = [];
        foreach (['metal', 'crystal', 'deuterium'] as $type) {
            $rate = 0.0;
            if (!$isMoon) {
                $rate = ($planet[$type . '_perhour'] / 3600) * (0.01 * $level)
                    + ((float) $game_config[$type . '_basic_income'] / 3600) * $game_config['resource_multiplier'];
            }
            $rates[$type] = ['amount' => floor((float) $planet[$type]), 'rate' => $rate, 'max' => (float) $planet[$type . '_max']];
        }
        return $rates;
    }

    public static function update( $CurrentUser, &$CurrentPlanet, $UpdateTime, $Simulation = false ) {
        global $ProdGrid, $resource, $reslist, $game_config;
        // Storage capacity: a resource is no longer produced once its storage is full.
        $CurrentPlanet['metal_max']     = self::storageCapacity($CurrentPlanet[ $resource[22] ], $CurrentUser);
        $CurrentPlanet['crystal_max']   = self::storageCapacity($CurrentPlanet[ $resource[23] ], $CurrentUser);
        $CurrentPlanet['deuterium_max'] = self::storageCapacity($CurrentPlanet[ $resource[24] ], $CurrentUser);
        [$MaxMetalStorage, $MaxCristalStorage, $MaxDeuteriumStorage] = [$CurrentPlanet['metal_max'], $CurrentPlanet['crystal_max'], $CurrentPlanet['deuterium_max']];
        // Production by hour of every production building (mines, plants and satellites).
        $Caps = ['metal_perhour' => 0, 'crystal_perhour' => 0, 'deuterium_perhour' => 0, 'energy_used' => 0, 'energy_max' => 0];
        for ($ProdID = 0; $ProdID < 300; $ProdID++) {
            if (in_array($ProdID, $reslist['prod'])) {
                $formula = static fn (string $type) => $ProdGrid[$ProdID]['formula'][$type]($CurrentPlanet[$resource[$ProdID]], $CurrentPlanet[$resource[$ProdID] . '_percent'], $CurrentPlanet['temp_max'], (int) ($CurrentUser['energy_tech'] ?? 0));
                foreach (['metal', 'crystal', 'deuterium'] as $type) {
                    $Caps[$type . '_perhour'] += floor($formula($type) * ($game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist'] * 0.05)));
                }
                $Caps[$ProdID < 4 ? 'energy_used' : 'energy_max'] += floor($formula('energy') * (float) ($game_config['energy_multiplier'] ?? 1) * (1 + ($CurrentUser['rpg_engineer'] * 0.05)));
            }
        }
        // Moons do not produce resources.
        if ($CurrentPlanet['planet_type'] == 3) {
            $game_config['metal_basic_income'] = $game_config['crystal_basic_income'] = $game_config['deuterium_basic_income'] = 0;
            $Caps = array_map(static fn () => 0, $Caps);
        }
        foreach ($Caps as $key => $value) {
            $CurrentPlanet[$key] = $value;
        }
        // Resources produced since the last update, without going over the storage.
        $ProductionTime               = ($UpdateTime - $CurrentPlanet['last_update']);
        $CurrentPlanet['last_update'] = $UpdateTime;
        $production_level = self::productionLevel($CurrentPlanet);
        $produced = static fn (string $type) => $ProductionTime * ($CurrentPlanet[$type . '_perhour'] / 3600) * (0.01 * $production_level);
        $base = static fn (string $type) => (($ProductionTime * ($game_config[$type . '_basic_income'] / 3600 )) * $game_config['resource_multiplier']);
        if ($CurrentPlanet['metal'] < $MaxMetalStorage) {
            $MetalTheoretical  = max(0, $CurrentPlanet['metal'] + $produced('metal') + $base('metal'));
            $CurrentPlanet['metal'] = $MetalTheoretical <= $MaxMetalStorage ? $MetalTheoretical : $MaxMetalStorage;
        }
        if ($CurrentPlanet['crystal'] < $MaxCristalStorage) {
            $CrystalTheoretical  = max(0, $CurrentPlanet['crystal'] + $produced('crystal') + $base('crystal'));
            $CurrentPlanet['crystal'] = $CrystalTheoretical <= $MaxCristalStorage ? $CrystalTheoretical : $MaxCristalStorage;
        }
        if ($CurrentPlanet['deuterium'] < $MaxDeuteriumStorage) {
            // The fusion reactor consumes deuterium: never below zero.
            $DeuteriumTheoretical  = max(0, $CurrentPlanet['deuterium'] + $produced('deuterium') + $base('deuterium'));
            $CurrentPlanet['deuterium'] = $DeuteriumTheoretical <= $MaxDeuteriumStorage ? $DeuteriumTheoretical : $MaxDeuteriumStorage;
        }

        if ($Simulation == false) {
            // A cached instance (overview queue) holds the planet before this update.
            $shipyard = Shipyard::reload($CurrentPlanet, $CurrentUser);
            $shipyard->updateQueue();
            $CurrentPlanet = $shipyard->save();
        }
    }
}
