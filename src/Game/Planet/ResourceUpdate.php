<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Game\Shipyard;

/**
 * Resource production of a planet since its last update.
 */
final class ResourceUpdate
{
    /**
     * Capacity of a storage building: 5000 * floor(2.5 * exp(20 * level / 33)), plus the storekeeper bonus.
     */
    public static function storageCapacity($level, $user): float
    {
        return 5000 * floor(2.5 * exp(20 * (int) $level / 33)) * (1 + ((int) ($user['rpg_storekeeper'] ?? 0) * 0.5));
    }

    /**
     * Percentage (0-100) at which the mines run: reduced when the energy does not cover their consumption.
     */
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
     * Resources, gain per second and storage limits (overflow included) of a planet that
     * update() has just brought up to date: lets the browser estimate the resources between
     * two refreshes (scripts/resources.js).
     *
     * @return array<string, array{amount: float, rate: float, max: float, limit: float}>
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
            $rates[$type] = ['amount' => floor((float) $planet[$type]), 'rate' => $rate, 'max' => (float) $planet[$type . '_max'], 'limit' => $planet[$type . '_max'] * MAX_OVERFLOW];
        }
        return $rates;
    }

    public static function update( $CurrentUser, &$CurrentPlanet, $UpdateTime, $Simulation = false ) {
        global $ProdGrid, $resource, $reslist, $game_config;

        // Update storage capacity.
        $CurrentPlanet['metal_max']     = self::storageCapacity($CurrentPlanet[ $resource[22] ], $CurrentUser);
        $CurrentPlanet['crystal_max']   = self::storageCapacity($CurrentPlanet[ $resource[23] ], $CurrentUser);
        $CurrentPlanet['deuterium_max'] = self::storageCapacity($CurrentPlanet[ $resource[24] ], $CurrentUser);

        // Calculate storage limits, including allowed overflow.
        $MaxMetalStorage                = $CurrentPlanet['metal_max']     * MAX_OVERFLOW;
        $MaxCristalStorage              = $CurrentPlanet['crystal_max']   * MAX_OVERFLOW;
        $MaxDeuteriumStorage            = $CurrentPlanet['deuterium_max'] * MAX_OVERFLOW;

        // Calculate linear production by resource type.
        //$Caps is set to null to prevent NOTICE errors
        $Caps             = array('metal_perhour' => 0, 'crystal_perhour' => 0, 'deuterium_perhour' => 0, 'energy_used' => 0, 'energy_max' => 0);
        $BuildTemp        = $CurrentPlanet[ 'temp_max' ];

        for ( $ProdID = 0; $ProdID < 300; $ProdID++ ) {
            if ( in_array( $ProdID, $reslist['prod']) ) {
                $BuildLevelFactor = $CurrentPlanet[ $resource[$ProdID]."_percent" ];
                $BuildLevel       = $CurrentPlanet[ $resource[$ProdID] ];
                $Caps['metal_perhour']     +=  floor( $ProdGrid[$ProdID]['formula']['metal']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * ( $game_config['resource_multiplier'] ) * ( 1 + ( $CurrentUser['rpg_geologist']  * 0.05 ) ) );
                $Caps['crystal_perhour']   +=  floor( $ProdGrid[$ProdID]['formula']['crystal']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * ( $game_config['resource_multiplier'] ) * ( 1 + ( $CurrentUser['rpg_geologist']  * 0.05 ) ) );
                $Caps['deuterium_perhour'] +=  floor( $ProdGrid[$ProdID]['formula']['deuterium']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * ( $game_config['resource_multiplier'] ) * ( 1 + ( $CurrentUser['rpg_geologist']  * 0.05 ) ) );
                if ($ProdID < 4) {
                    $Caps['energy_used']   +=  floor( $ProdGrid[$ProdID]['formula']['energy']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * (float) ( $game_config['energy_multiplier'] ?? 1 ) * ( 1 + ( $CurrentUser['rpg_engineer'] * 0.05 ) ) );
                } elseif ($ProdID >= 4 ) {
                    $Caps['energy_max']    +=  floor( $ProdGrid[$ProdID]['formula']['energy']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * (float) ( $game_config['energy_multiplier'] ?? 1 ) * ( 1 + ( $CurrentUser['rpg_engineer'] * 0.05 ) ) );
                }
            }
        }

        // Moons do not produce resources.
        if ($CurrentPlanet['planet_type'] == 3) {
            $game_config['metal_basic_income']     = 0;
            $game_config['crystal_basic_income']   = 0;
            $game_config['deuterium_basic_income'] = 0;
            $CurrentPlanet['metal_perhour']        = 0;
            $CurrentPlanet['crystal_perhour']      = 0;
            $CurrentPlanet['deuterium_perhour']    = 0;
            $CurrentPlanet['energy_used']          = 0;
            $CurrentPlanet['energy_max']           = 0;
        } else {
            $CurrentPlanet['metal_perhour']        = $Caps['metal_perhour'];
            $CurrentPlanet['crystal_perhour']      = $Caps['crystal_perhour'];
            $CurrentPlanet['deuterium_perhour']    = $Caps['deuterium_perhour'];
            $CurrentPlanet['energy_used']          = $Caps['energy_used'];
            $CurrentPlanet['energy_max']           = $Caps['energy_max'];
        }

        // Calculate elapsed time since the last resource update.
        $ProductionTime               = ($UpdateTime - $CurrentPlanet['last_update']);
        $CurrentPlanet['last_update'] = $UpdateTime;

        $production_level = self::productionLevel($CurrentPlanet);

        if ( $CurrentPlanet['metal'] <= $MaxMetalStorage ) {
            $MetalProduction = $ProductionTime * ($CurrentPlanet['metal_perhour'] / 3600) * (0.01 * $production_level);
            $MetalBaseProduction = (($ProductionTime * ($game_config['metal_basic_income'] / 3600 )) * $game_config['resource_multiplier']);
            $MetalTheoretical  = max(0, $CurrentPlanet['metal'] + $MetalProduction  +  $MetalBaseProduction);
            if ( $MetalTheoretical <= $MaxMetalStorage ) {
                $CurrentPlanet['metal']  = $MetalTheoretical;
            } else {
                $CurrentPlanet['metal']  = $MaxMetalStorage;
            }
        }

        if ( $CurrentPlanet['crystal'] <= $MaxCristalStorage ) {
            $CrystalProduction = $ProductionTime * ($CurrentPlanet['crystal_perhour'] / 3600) * (0.01 * $production_level);
            $CrystalBaseProduction = (($ProductionTime * ($game_config['crystal_basic_income'] / 3600 )) * $game_config['resource_multiplier']);
            $CrystalTheoretical  = max(0, $CurrentPlanet['crystal'] + $CrystalProduction  +  $CrystalBaseProduction);
            if ( $CrystalTheoretical <= $MaxCristalStorage ) {
                $CurrentPlanet['crystal']  = $CrystalTheoretical;
            } else {
                $CurrentPlanet['crystal']  = $MaxCristalStorage;
            }
        }

        if ( $CurrentPlanet['deuterium'] <= $MaxDeuteriumStorage ) {
            $DeuteriumProduction = $ProductionTime * ($CurrentPlanet['deuterium_perhour'] / 3600) * (0.01 * $production_level);
            $DeuteriumBaseProduction = (($ProductionTime * ($game_config['deuterium_basic_income'] / 3600 )) * $game_config['resource_multiplier']);
            // The fusion reactor consumes deuterium: never below zero.
            $DeuteriumTheoretical  = max(0, $CurrentPlanet['deuterium'] + $DeuteriumProduction  +  $DeuteriumBaseProduction);
            if ( $DeuteriumTheoretical <= $MaxDeuteriumStorage ) {
                $CurrentPlanet['deuterium']  = $DeuteriumTheoretical;
            } else {
                $CurrentPlanet['deuterium']  = $MaxDeuteriumStorage;
            }
        }

        if ($Simulation == false) {
            // A cached instance (overview queue) holds the planet before this update.
            $shipyard = Shipyard::reload($CurrentPlanet, $CurrentUser);
            $shipyard->updateQueue();
            $CurrentPlanet = $shipyard->save();
        }

    }
}
