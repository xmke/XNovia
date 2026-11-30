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

function ShowGalaxyRows ($Galaxy, $System) {
	global $lang, $planetcount, $CurrentRC, $user;

	$Result = "";
	for ($Planet = 1; $Planet < 16; $Planet++) {
		unset($GalaxyRowPlanet);
		unset($GalaxyRowMoon);
		unset($GalaxyRowPlayer);
		unset($GalaxyRowAlly);

		$GalaxyRow = Database::fetch('SELECT * FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'galaxy', [$Galaxy, $System, $Planet]);

		$Result .= "\n";
		$Result .= "<tr>"; // Depart de ligne
		$GalaxyRowPlayer = array();
		$GalaxyRowPlanet = array();
		$GalaxyRowMoon = array();
		if ($GalaxyRow) {
			// The planet row contains data.
			if ($GalaxyRow["id_planet"] != 0) {
				$GalaxyRowPlanet = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'planets', [$GalaxyRow["id_planet"]]);

				if ($GalaxyRowPlanet['destruyed'] != 0 AND
					$GalaxyRowPlanet['id_owner'] != '' AND
					$GalaxyRow["id_planet"] != '') {
					CheckAbandonPlanetState ($GalaxyRowPlanet);
				} else {
					$planetcount++;
					$GalaxyRowPlayer = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'users', [$GalaxyRowPlanet["id_owner"]]);
				}

				if ($GalaxyRow["id_luna"] != 0) {
					$GalaxyRowMoon   = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'lunas', [$GalaxyRow["id_luna"]]);
					if (isset($GalaxyRowMoon) && isset($GalaxyRowMoon['destruyed']) && $GalaxyRowMoon["destruyed"] != 0) {
						CheckAbandonMoonState ($GalaxyRowMoon);
					}
				}
				$GalaxyRowPlanet = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'planets', [$GalaxyRow["id_planet"]]);
				if ($GalaxyRowPlanet['id_owner'] <> 0) {
					$GalaxyRowUser     = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'users', [$GalaxyRowPlanet['id_owner']]);
				} else {
					$GalaxyRowUser     = array();
				}
			}
		}
		$Result .= "\n";
		$Result .= GalaxyRowPos        ( $Planet, $GalaxyRow );
		$Result .= "\n";
		$Result .= GalaxyRowPlanet     ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 1 );
		$Result .= "\n";
		$Result .= GalaxyRowPlanetName ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 1 );
		$Result .= "\n";
		$Result .= GalaxyRowMoon       ( $GalaxyRow, $GalaxyRowMoon  , $GalaxyRowPlayer, $Galaxy, $System, $Planet, 3 );
		$Result .= "\n";
		$Result .= GalaxyRowDebris     ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 2 );
		$Result .= "\n";
		$Result .= GalaxyRowUser       ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 0 );
		$Result .= "\n";
		$Result .= GalaxyRowAlly       ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 0 );
		$Result .= "\n";
		$Result .= GalaxyRowActions    ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 0 );
		$Result .= "\n";
		$Result .= "</tr>";
	}

	return $Result;
}

?>