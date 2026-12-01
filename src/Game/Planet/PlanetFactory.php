<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Core\Database;


/**
 * Creation of planets and moons.
 */
final class PlanetFactory
{
    public static function createPlanet($Galaxy, $System, $Position, $PlanetOwnerID, $PlanetName = '', $HomeWorld = false) {
        global $lang, $game_config;

        // First, check whether a planet already exists at these coordinates.
        $QrySelectPlanet  = "SELECT    `id` ";
        $QrySelectPlanet .= "FROM {{table}} ";
        $QrySelectPlanet .= "WHERE universe_id = {{universe}} AND ";
        $QrySelectPlanet .= "`galaxy` = ? AND ";
        $QrySelectPlanet .= "`system` = ? AND ";
        $QrySelectPlanet .= "`planet` = ?;";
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

            // Positions  1 -  3: 80% between  40 and  70 fields ( 55 +/- 15)
            // Positions  4 -  6: 80% between 120 and 310 fields (215 +/- 95)
            // Positions  7 -  9: 80% between 105 and 195 fields (150 +/- 45)
            // Positions 10 - 12: 80% between  75 and 125 fields (100 +/- 25)
            // Positions 13 - 15: 80% between  60 and 190 fields (125 +/- 65)

            $planet['galaxy'] = $Galaxy;
            $planet['system'] = $System;
            $planet['planet'] = $Position;

            if ($Position == 1 || $Position == 2 || $Position == 3) {
                $PlanetType         = array('trocken');
                $PlanetClass        = array('planet');
                $PlanetDesign       = array('01', '02', '03', '04', '05', '06', '07', '08', '09', '10');
                $planet['temp_min'] = rand(0, 100);
                $planet['temp_max'] = $planet['temp_min'] + 40;
            } elseif ($Position == 4 || $Position == 5 || $Position == 6) {
                $PlanetType         = array('dschjungel');
                $PlanetClass        = array('planet');
                $PlanetDesign       = array('01', '02', '03', '04', '05', '06', '07', '08', '09', '10');
                $planet['temp_min'] = rand(-25, 75);
                $planet['temp_max'] = $planet['temp_min'] + 40;
            } elseif ($Position == 7 || $Position == 8 || $Position == 9) {
                $PlanetType         = array('normaltemp');
                $PlanetClass        = array('planet');
                $PlanetDesign       = array('01', '02', '03', '04', '05', '06', '07');
                $planet['temp_min'] = rand(-50, 50);
                $planet['temp_max'] = $planet['temp_min'] + 40;
            } elseif ($Position == 10 || $Position == 11 || $Position == 12) {
                $PlanetType         = array('wasser');
                $PlanetClass        = array('planet');
                $PlanetDesign       = array('01', '02', '03', '04', '05', '06', '07', '08', '09');
                $planet['temp_min'] = rand(-75, 25);
                $planet['temp_max'] = $planet['temp_min'] + 40;
            } elseif ($Position == 13 || $Position == 14 || $Position == 15) {
                $PlanetType         = array('eis');
                $PlanetClass        = array('planet');
                $PlanetDesign       = array('01', '02', '03', '04', '05', '06', '07', '08', '09', '10');
                $planet['temp_min'] = rand(-100, 10);
                $planet['temp_max'] = $planet['temp_min'] + 40;
            } else {
                $PlanetType         = array('dschjungel', 'gas', 'normaltemp', 'trocken', 'wasser', 'wuesten', 'eis');
                $PlanetClass        = array('planet');
                $PlanetDesign       = array('01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '00',);
                $planet['temp_min'] = rand(-120, 10);
                $planet['temp_max'] = $planet['temp_min'] + 40;
            }

            $planet['image']       = $PlanetType[ rand( 0, count( $PlanetType ) -1 ) ];
            $planet['image']      .= $PlanetClass[ rand( 0, count( $PlanetClass ) - 1 ) ];
            $planet['image']      .= $PlanetDesign[ rand( 0, count( $PlanetDesign ) - 1 ) ];
            $planet['planet_type'] = 1;
            $planet['id_owner']    = $PlanetOwnerID;
            $planet['last_update'] = time();
            $planet['name']        = ($PlanetName == '') ? $lang['sys_colo_defaultname'] : $PlanetName;

            $QryInsertPlanet  = "INSERT INTO {{table}} SET universe_id = {{universe}}, ";
            $QryInsertPlanet .= "`name` = ?, ";
            $QryInsertPlanet .= "`id_owner` = ?, ";
            $QryInsertPlanet .= "`galaxy` = ?, ";
            $QryInsertPlanet .= "`system` = ?, ";
            $QryInsertPlanet .= "`planet` = ?, ";
            $QryInsertPlanet .= "`last_update` = ?, ";
            $QryInsertPlanet .= "`planet_type` = ?, ";
            $QryInsertPlanet .= "`b_building_id` = '0', ";
            $QryInsertPlanet .= "`image` = ?, ";
            $QryInsertPlanet .= "`diameter` = ?, ";
            $QryInsertPlanet .= "`field_max` = ?, ";
            $QryInsertPlanet .= "`temp_min` = ?, ";
            $QryInsertPlanet .= "`temp_max` = ?, ";
            $QryInsertPlanet .= "`metal` = ?, ";
            $QryInsertPlanet .= "`metal_perhour` = ?, ";
            $QryInsertPlanet .= "`metal_max` = ?, ";
            $QryInsertPlanet .= "`crystal` = ?, ";
            $QryInsertPlanet .= "`crystal_perhour` = ?, ";
            $QryInsertPlanet .= "`crystal_max` = ?, ";
            $QryInsertPlanet .= "`deuterium` = ?, ";
            $QryInsertPlanet .= "`deuterium_perhour` = ?, ";
            $QryInsertPlanet .= "`deuterium_max` = ?;";
            Database::query($QryInsertPlanet, 'planets', [$planet['name'], $planet['id_owner'], $planet['galaxy'], $planet['system'], $planet['planet'], $planet['last_update'], $planet['planet_type'], $planet['image'], $planet['diameter'], $planet['field_max'], $planet['temp_min'], $planet['temp_max'], $planet['metal'], $planet['metal_perhour'], $planet['metal_max'], $planet['crystal'], $planet['crystal_perhour'], $planet['crystal_max'], $planet['deuterium'], $planet['deuterium_perhour'], $planet['deuterium_max']]);

            // Fetch the id of the new planet
            $QrySelectPlanet  = "SELECT `id` ";
            $QrySelectPlanet .= "FROM {{table}} ";
            $QrySelectPlanet .= "WHERE universe_id = {{universe}} AND ";
            $QrySelectPlanet .= "`galaxy` = ? AND ";
            $QrySelectPlanet .= "`system` = ? AND ";
            $QrySelectPlanet .= "`planet` = ? AND ";
            $QrySelectPlanet .= "`id_owner` = ?;";
            $GetPlanetID      = Database::fetch($QrySelectPlanet, 'planets', [$planet['galaxy'], $planet['system'], $planet['planet'], $planet['id_owner']]);

            // Check whether a planet previously occupied this slot.
            $QrySelectGalaxy  = "SELECT 1 ";
            $QrySelectGalaxy .= "FROM {{table}} ";
            $QrySelectGalaxy .= "WHERE universe_id = {{universe}} AND ";
            $QrySelectGalaxy .= "`galaxy` = ? AND ";
            $QrySelectGalaxy .= "`system` = ? AND ";
            $QrySelectGalaxy .= "`planet` = ?;";
            $GetGalaxyID      = Database::fetch($QrySelectGalaxy, 'galaxy', [$planet['galaxy'], $planet['system'], $planet['planet']]);

            if ($GetGalaxyID) {
                // The galaxy slot already exists: attach the planet to it
                $QryUpdateGalaxy  = "UPDATE {{table}} SET ";
                $QryUpdateGalaxy .= "`id_planet` = ? ";
                $QryUpdateGalaxy .= "WHERE universe_id = {{universe}} AND ";
                $QryUpdateGalaxy .= "`galaxy` = ? AND ";
                $QryUpdateGalaxy .= "`system` = ? AND ";
                $QryUpdateGalaxy .= "`planet` = ?;";
                Database::query($QryUpdateGalaxy, 'galaxy', [$GetPlanetID['id'], $planet['galaxy'], $planet['system'], $planet['planet']]);
            } else {
                // Empty galaxy slot: create it
                $QryInsertGalaxy  = "INSERT INTO {{table}} SET universe_id = {{universe}}, ";
                $QryInsertGalaxy .= "`galaxy` = ?, ";
                $QryInsertGalaxy .= "`system` = ?, ";
                $QryInsertGalaxy .= "`planet` = ?, ";
                $QryInsertGalaxy .= "`id_planet` = ?;";
                Database::query($QryInsertGalaxy, 'galaxy', [$planet['galaxy'], $planet['system'], $planet['planet'], $GetPlanetID['id']]);
            }

            $RetValue = true;
        } else {

            $RetValue = false;
        }

        return $RetValue;
    }

    /**
     * This file is part of XNova:Legacies
     *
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
     *
     *                                --> NOTICE <--
     *  This file is part of the core development branch, changing its contents will
     * make you unable to use the automatic updates manager. Please refer to the
     * documentation for further information about customizing XNova.
     *
     */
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

    /**
     * This file is part of XNova:Legacies
     *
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
     *
     *                                --> NOTICE <--
     *  This file is part of the core development branch, changing its contents will
     * make you unable to use the automatic updates manager. Please refer to the
     * documentation for further information about customizing XNova.
     *
     */
    public static function createMoon( $Galaxy, $System, $Planet, $Owner, $MoonID, $MoonName, $Chance ) {
        global $lang;

        $PlanetName            = "";

        $QryGetMoonPlanetData  = "SELECT id, name, temp_max, temp_min FROM {{table}} ";
        $QryGetMoonPlanetData .= "WHERE universe_id = {{universe}} AND ";
        $QryGetMoonPlanetData .= "`galaxy` = ? AND ";
        $QryGetMoonPlanetData .= "`system` = ? AND ";
        $QryGetMoonPlanetData .= "`planet` = ?;";
        $MoonPlanet = Database::fetch($QryGetMoonPlanetData, 'planets', [$Galaxy, $System, $Planet]);

        $QryGetMoonGalaxyData  = "SELECT id_moon FROM {{table}} ";
        $QryGetMoonGalaxyData .= "WHERE universe_id = {{universe}} AND ";
        $QryGetMoonGalaxyData .= "`galaxy` = ? AND ";
        $QryGetMoonGalaxyData .= "`system` = ? AND ";
        $QryGetMoonGalaxyData .= "`planet` = ?;";
        $MoonGalaxy = Database::fetch($QryGetMoonGalaxyData, 'galaxy', [$Galaxy, $System, $Planet]);

        if ($MoonGalaxy['id_moon'] == 0) {
            if ($MoonPlanet['id'] != 0) {
                $SizeMin                = 2000 + ( $Chance * 100 );
                $SizeMax                = 6000 + ( $Chance * 200 );

                $PlanetName             = $MoonPlanet['name'];

                $maxtemp                = $MoonPlanet['temp_max'] - rand(10, 45);
                $mintemp                = $MoonPlanet['temp_min'] - rand(10, 45);
                $size                   = rand ($SizeMin, $SizeMax);

                $QryInsertMoonInLunas   = "INSERT INTO {{table}} SET universe_id = {{universe}}, ";
                $QryInsertMoonInLunas  .= "`name` = ?, ";
                $QryInsertMoonInLunas  .= "`galaxy` = ?, ";
                $QryInsertMoonInLunas  .= "`system` = ?, ";
                $QryInsertMoonInLunas  .= "`planet` = ?, ";
                $QryInsertMoonInLunas  .= "`id_owner` = ?, ";
                $QryInsertMoonInLunas  .= "`temp_max` = ?, ";
                $QryInsertMoonInLunas  .= "`temp_min` = ?, ";
                $QryInsertMoonInLunas  .= "`diameter` = ?, ";
                $QryInsertMoonInLunas  .= "`id_moon` = ?;";
                Database::query($QryInsertMoonInLunas, 'moons', [( ($MoonName == '') ? $lang['sys_moon'] : $MoonName ), $Galaxy, $System, $Planet, $Owner, $maxtemp, $mintemp, $size, $MoonID]);

                $QryGetMoonIdFromLunas  = "SELECT id FROM {{table}} ";
                $QryGetMoonIdFromLunas .= "WHERE universe_id = {{universe}} AND ";
                $QryGetMoonIdFromLunas .= "`galaxy` = ? AND ";
                $QryGetMoonIdFromLunas .= "`system` = ? AND ";
                $QryGetMoonIdFromLunas .= "`planet` = ?;";
                $moonRow = Database::fetch($QryGetMoonIdFromLunas, 'moons', [$Galaxy, $System, $Planet]);

                $QryUpdateMoonInGalaxy  = "UPDATE {{table}} SET ";
                $QryUpdateMoonInGalaxy .= "`id_moon` = ?, ";
                $QryUpdateMoonInGalaxy .= "`moon` = '0' ";
                $QryUpdateMoonInGalaxy .= "WHERE universe_id = {{universe}} AND ";
                $QryUpdateMoonInGalaxy .= "`galaxy` = ? AND ";
                $QryUpdateMoonInGalaxy .= "`system` = ? AND ";
                $QryUpdateMoonInGalaxy .= "`planet` = ?;";
                Database::query($QryUpdateMoonInGalaxy, 'galaxy', [$moonRow['id'], $Galaxy, $System, $Planet]);

                $QryInsertMoonInPlanet  = "INSERT INTO {{table}} SET universe_id = {{universe}}, ";
                $QryInsertMoonInPlanet .= "`name` = ?, ";
                $QryInsertMoonInPlanet .= "`id_owner` = ?, ";
                $QryInsertMoonInPlanet .= "`galaxy` = ?, ";
                $QryInsertMoonInPlanet .= "`system` = ?, ";
                $QryInsertMoonInPlanet .= "`planet` = ?, ";
                $QryInsertMoonInPlanet .= "`last_update` = ?, ";
                $QryInsertMoonInPlanet .= "`planet_type` = '3', ";
                $QryInsertMoonInPlanet .= "`image` = 'mond', ";
                $QryInsertMoonInPlanet .= "`diameter` = ?, ";
                $QryInsertMoonInPlanet .= "`field_max` = '1', ";
                $QryInsertMoonInPlanet .= "`temp_min` = ?, ";
                $QryInsertMoonInPlanet .= "`temp_max` = ?, ";
                $QryInsertMoonInPlanet .= "`metal` = '0', ";
                $QryInsertMoonInPlanet .= "`metal_perhour` = '0', ";
                $QryInsertMoonInPlanet .= "`metal_max` = ?, ";
                $QryInsertMoonInPlanet .= "`crystal` = '0', ";
                $QryInsertMoonInPlanet .= "`crystal_perhour` = '0', ";
                $QryInsertMoonInPlanet .= "`crystal_max` = ?, ";
                $QryInsertMoonInPlanet .= "`deuterium` = '0', ";
                $QryInsertMoonInPlanet .= "`deuterium_perhour` = '0', ";
                $QryInsertMoonInPlanet .= "`deuterium_max` = ?;";
                Database::query($QryInsertMoonInPlanet, 'planets', [$lang['sys_moon'], $Owner, $Galaxy, $System, $Planet, time(), $size, $maxtemp, $mintemp, BASE_STORAGE_SIZE, BASE_STORAGE_SIZE, BASE_STORAGE_SIZE]);
            }
        }

        return $PlanetName;
    }
}
