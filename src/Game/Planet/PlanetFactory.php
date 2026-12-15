<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

/**
 * This file is part of XNova:Legacies
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Core\Database;

/** Creation of planets and moons. */
final class PlanetFactory
{
    public static function createPlanet($Galaxy, $System, $Position, $PlanetOwnerID, $PlanetName = '', $HomeWorld = false) {
        global $lang, $game_config;
        // First, check whether a planet already exists at these coordinates.
        $QrySelectPlanet = "SELECT    `id` FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;";
        $PlanetExist = Database::fetch($QrySelectPlanet, 'planets', [$Galaxy, $System, $Position]);
        // Something already exists at these coordinates,
        // so no planet can be created there.
        if (!$PlanetExist) {
            $planet                      = PlanetFactory::randomSize($Position, $HomeWorld);
            $planet['metal']             = BUILD_METAL;
            $planet['crystal']           = BUILD_CRYSTAL;
            $planet['deuterium']         = BUILD_DEUTERIUM;
            $planet['metal_perhour']     = $game_config['metal_basic_income'];
            $planet['crystal_perhour']   = $game_config['crystal_basic_income'];
            $planet['deuterium_perhour'] = $game_config['deuterium_basic_income'];
            $planet['metal_max']         = BASE_STORAGE_SIZE;
            $planet['crystal_max']       = BASE_STORAGE_SIZE;
            $planet['deuterium_max']     = BASE_STORAGE_SIZE;

            $planet['galaxy'] = $Galaxy;
            $planet['system'] = $System;
            $planet['planet'] = $Position;
            // Type, designs and lowest temperature range by position (3 by 3).
            $designs = static fn (int $count): array => array_map(static fn (int $n): string => sprintf('%02d', $n), range(1, $count));
            [$PlanetType, $PlanetDesign, $temperature] = match (true) {
                $Position >= 1 && $Position <= 3 => [['trocken'], $designs(10), [0, 100]],
                $Position >= 4 && $Position <= 6 => [['dschjungel'], $designs(10), [-25, 75]],
                $Position >= 7 && $Position <= 9 => [['normaltemp'], $designs(7), [-50, 50]],
                $Position >= 10 && $Position <= 12 => [['wasser'], $designs(9), [-75, 25]],
                $Position >= 13 && $Position <= 15 => [['eis'], $designs(10), [-100, 10]],
                default => [['dschjungel', 'gas', 'normaltemp', 'trocken', 'wasser', 'wuesten', 'eis'], [...$designs(10), '00'], [-120, 10]],
            };
            $planet['temp_min'] = rand(...$temperature);
            $planet['temp_max'] = $planet['temp_min'] + 40;
            $planet['image'] = $PlanetType[rand(0, count($PlanetType) - 1)];
            $planet['image'] .= ['planet'][rand(0, 0)];
            $planet['image'] .= $PlanetDesign[rand(0, count($PlanetDesign) - 1)];
            $planet['planet_type'] = 1;
            $planet['id_owner']    = $PlanetOwnerID;
            $planet['last_update'] = time();
            $planet['name']        = ($PlanetName == '') ? $lang['sys_colo_defaultname'] : $PlanetName;

            $rates = array_map(static fn ($type) => (float) $planet[$type . '_perhour']
                * (float) ($game_config['resource_multiplier'] ?? 1) / 3600, LiveResources::TYPES);
            $QryInsertPlanet = "INSERT INTO {{table}} SET universe_id = {{universe}}, `name` = ?, `id_owner` = ?, `galaxy` = ?, `system` = ?, `planet` = ?, `last_update` = ?, `planet_type` = ?, `b_building_id` = '0', `image` = ?, `diameter` = ?, `field_max` = ?, `temp_min` = ?, `temp_max` = ?, `metal` = ?, `metal_perhour` = ?, `metal_max` = ?, `crystal` = ?, `crystal_perhour` = ?, `crystal_max` = ?, `deuterium` = ?, `deuterium_perhour` = ?, `deuterium_max` = ?, produced_at = UNIX_TIMESTAMP(NOW(6)), metal_rate = ?, crystal_rate = ?, deuterium_rate = ?, rate_until = ?;";
            Database::query($QryInsertPlanet, 'planets', [$planet['name'], $planet['id_owner'], $planet['galaxy'], $planet['system'], $planet['planet'], $planet['last_update'], $planet['planet_type'], $planet['image'], $planet['diameter'], $planet['field_max'], $planet['temp_min'], $planet['temp_max'], $planet['metal'], $planet['metal_perhour'], $planet['metal_max'], $planet['crystal'], $planet['crystal_perhour'], $planet['crystal_max'], $planet['deuterium'], $planet['deuterium_perhour'], $planet['deuterium_max'], ...$rates, ResourceWorker::boundary($game_config, time())]);
            // Fetch the id of the new planet
            $QrySelectPlanet = "SELECT `id` FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `id_owner` = ?;";
            $GetPlanetID      = Database::fetch($QrySelectPlanet, 'planets', [$planet['galaxy'], $planet['system'], $planet['planet'], $planet['id_owner']]);
            // Check whether a planet previously occupied this slot.
            $QrySelectGalaxy = "SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;";
            $GetGalaxyID      = Database::fetch($QrySelectGalaxy, 'galaxy', [$planet['galaxy'], $planet['system'], $planet['planet']]);

            if ($GetGalaxyID) {
                // The galaxy slot already exists: attach the planet to it
                $QryUpdateGalaxy = "UPDATE {{table}} SET `id_planet` = ? WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;";
                Database::query($QryUpdateGalaxy, 'galaxy', [$GetPlanetID['id'], $planet['galaxy'], $planet['system'], $planet['planet']]);
            } else {
                // Empty galaxy slot: create it
                $QryInsertGalaxy = "INSERT INTO {{table}} SET universe_id = {{universe}}, `galaxy` = ?, `system` = ?, `planet` = ?, `id_planet` = ?;";
                Database::query($QryInsertGalaxy, 'galaxy', [$planet['galaxy'], $planet['system'], $planet['planet'], $GetPlanetID['id']]);
            }

            $RetValue = true;
        } else {
            $RetValue = false;
        }

        return $RetValue;
    }

    /** Diameter and fields of a new planet (a home world has the configured fields). */
    public static function randomSize($Position, $HomeWorld = false) {
        global $game_config;
        if (!$HomeWorld) {
            $ClassicBase      = 163;
            $SettingSize      = $game_config['initial_fields'];
            $PlanetRatio      = floor ( ($ClassicBase / $SettingSize) * 10000 ) / 100;
            $RandomMin        = array (  40,  50,  55, 100,  95,  80, 115, 120, 125,  75,  80,  85,  60,  40,  50);
            $RandomMax        = array (  90,  95,  95, 240, 240, 230, 180, 180, 190, 125, 120, 130, 160, 300, 150);
            $CalculMin        = floor ( $RandomMin[$Position - 1] + ( $RandomMin[$Position - 1] * $PlanetRatio ) / 100 );
            $CalculMax        = floor ( $RandomMax[$Position - 1] + ( $RandomMax[$Position - 1] * $PlanetRatio ) / 100 );
            $RandomSize       = mt_rand($CalculMin, $CalculMax);
            $MaxAddon         = mt_rand(0, 110);
            $MinAddon         = mt_rand(0, 100);
            $Addon            = ($MaxAddon - $MinAddon);
            $PlanetFields     = ($RandomSize + $Addon);
        } else {
            $PlanetFields     = $game_config['initial_fields'];
        }
        // Preserve the legacy XOR formula and its integer operands.
        $PlanetSize           = ((int) $PlanetFields ^ 9) * 75;

        $return['diameter']   = $PlanetSize;
        $return['field_max']  = $PlanetFields;
        return $return;
    }

    public static function createMoon( $Galaxy, $System, $Planet, $Owner, $MoonID, $MoonName, $Chance ) {
        global $lang;
        $PlanetName            = "";

        $QryGetMoonPlanetData = "SELECT id, name, temp_max, temp_min FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;";
        $MoonPlanet = Database::fetch($QryGetMoonPlanetData, 'planets', [$Galaxy, $System, $Planet]);

        $QryGetMoonGalaxyData = "SELECT id_moon FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;";
        $MoonGalaxy = Database::fetch($QryGetMoonGalaxyData, 'galaxy', [$Galaxy, $System, $Planet]);

        if ($MoonGalaxy['id_moon'] == 0) {
            if ($MoonPlanet['id'] != 0) {
                $SizeMin                = 2000 + ( $Chance * 100 );
                $SizeMax                = 6000 + ( $Chance * 200 );

                $PlanetName             = $MoonPlanet['name'];

                $maxtemp                = $MoonPlanet['temp_max'] - rand(10, 45);
                $mintemp                = $MoonPlanet['temp_min'] - rand(10, 45);
                $size                   = rand ($SizeMin, $SizeMax);

                $QryInsertMoonInLunas = "INSERT INTO {{table}} SET universe_id = {{universe}}, `name` = ?, `galaxy` = ?, `system` = ?, `planet` = ?, `id_owner` = ?, `temp_max` = ?, `temp_min` = ?, `diameter` = ?, `id_moon` = ?;";
                Database::query($QryInsertMoonInLunas, 'moons', [( ($MoonName == '') ? $lang['sys_moon'] : $MoonName ), $Galaxy, $System, $Planet, $Owner, $maxtemp, $mintemp, $size, $MoonID]);

                $QryGetMoonIdFromLunas = "SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;";
                $moonRow = Database::fetch($QryGetMoonIdFromLunas, 'moons', [$Galaxy, $System, $Planet]);

                $QryUpdateMoonInGalaxy = "UPDATE {{table}} SET `id_moon` = ?, `moon` = '0' WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;";
                Database::query($QryUpdateMoonInGalaxy, 'galaxy', [$moonRow['id'], $Galaxy, $System, $Planet]);

                $QryInsertMoonInPlanet = "INSERT INTO {{table}} SET universe_id = {{universe}}, `name` = ?, `id_owner` = ?, `galaxy` = ?, `system` = ?, `planet` = ?, `last_update` = ?, `planet_type` = '3', `image` = 'mond', `diameter` = ?, `field_max` = '1', `temp_min` = ?, `temp_max` = ?, `metal` = '0', `metal_perhour` = '0', `metal_max` = ?, `crystal` = '0', `crystal_perhour` = '0', `crystal_max` = ?, `deuterium` = '0', `deuterium_perhour` = '0', `deuterium_max` = ?;";
                Database::query($QryInsertMoonInPlanet, 'planets', [$lang['sys_moon'], $Owner, $Galaxy, $System, $Planet, time(), $size, $mintemp, $maxtemp, BASE_STORAGE_SIZE, BASE_STORAGE_SIZE, BASE_STORAGE_SIZE]);
            }
        }

        return $PlanetName;
    }
}
