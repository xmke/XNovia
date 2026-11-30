<?php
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

function CreateOneMoonRecord ( $Galaxy, $System, $Planet, $Owner, $MoonID, $MoonName, $Chance ) {
	global $lang;

	$PlanetName            = "";

	$QryGetMoonPlanetData  = "SELECT id, name, temp_max, temp_min FROM {{table}} ";
	$QryGetMoonPlanetData .= "WHERE ";
	$QryGetMoonPlanetData .= "`galaxy` = ? AND ";
	$QryGetMoonPlanetData .= "`system` = ? AND ";
	$QryGetMoonPlanetData .= "`planet` = ?;";
	$MoonPlanet = Database::fetch($QryGetMoonPlanetData, 'planets', [$Galaxy, $System, $Planet]);

	$QryGetMoonGalaxyData  = "SELECT id_luna FROM {{table}} ";
	$QryGetMoonGalaxyData .= "WHERE ";
	$QryGetMoonGalaxyData .= "`galaxy` = ? AND ";
	$QryGetMoonGalaxyData .= "`system` = ? AND ";
	$QryGetMoonGalaxyData .= "`planet` = ?;";
	$MoonGalaxy = Database::fetch($QryGetMoonGalaxyData, 'galaxy', [$Galaxy, $System, $Planet]);

	if ($MoonGalaxy['id_luna'] == 0) {
		if ($MoonPlanet['id'] != 0) {
			$SizeMin                = 2000 + ( $Chance * 100 );
			$SizeMax                = 6000 + ( $Chance * 200 );

			$PlanetName             = $MoonPlanet['name'];

			$maxtemp                = $MoonPlanet['temp_max'] - rand(10, 45);
			$mintemp                = $MoonPlanet['temp_min'] - rand(10, 45);
			$size                   = rand ($SizeMin, $SizeMax);

			$QryInsertMoonInLunas   = "INSERT INTO {{table}} SET ";
			$QryInsertMoonInLunas  .= "`name` = ?, ";
			$QryInsertMoonInLunas  .= "`galaxy` = ?, ";
			$QryInsertMoonInLunas  .= "`system` = ?, ";
			$QryInsertMoonInLunas  .= "`lunapos` = ?, ";
			$QryInsertMoonInLunas  .= "`id_owner` = ?, ";
			$QryInsertMoonInLunas  .= "`temp_max` = ?, ";
			$QryInsertMoonInLunas  .= "`temp_min` = ?, ";
			$QryInsertMoonInLunas  .= "`diameter` = ?, ";
			$QryInsertMoonInLunas  .= "`id_luna` = ?;";
			Database::query($QryInsertMoonInLunas, 'lunas', [( ($MoonName == '') ? $lang['sys_moon'] : $MoonName ), $Galaxy, $System, $Planet, $Owner, $maxtemp, $mintemp, $size, $MoonID]);

			$QryGetMoonIdFromLunas  = "SELECT id FROM {{table}} ";
			$QryGetMoonIdFromLunas .= "WHERE ";
			$QryGetMoonIdFromLunas .= "`galaxy` = ? AND ";
			$QryGetMoonIdFromLunas .= "`system` = ? AND ";
			$QryGetMoonIdFromLunas .= "`lunapos` = ?;";
			$lunarow = Database::fetch($QryGetMoonIdFromLunas, 'lunas', [$Galaxy, $System, $Planet]);

			$QryUpdateMoonInGalaxy  = "UPDATE {{table}} SET ";
			$QryUpdateMoonInGalaxy .= "`id_luna` = ?, ";
			$QryUpdateMoonInGalaxy .= "`luna` = '0' ";
			$QryUpdateMoonInGalaxy .= "WHERE ";
			$QryUpdateMoonInGalaxy .= "`galaxy` = ? AND ";
			$QryUpdateMoonInGalaxy .= "`system` = ? AND ";
			$QryUpdateMoonInGalaxy .= "`planet` = ?;";
			Database::query($QryUpdateMoonInGalaxy, 'galaxy', [$lunarow['id'], $Galaxy, $System, $Planet]);

			$QryInsertMoonInPlanet  = "INSERT INTO {{table}} SET ";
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

?>