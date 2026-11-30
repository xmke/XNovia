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

function MissionCaseColonisation ( $FleetRow ) {
	global $lang, $resource;

	$iPlanetCount = Database::fetch('SELECT count(*) AS PlanetCount FROM {{table}} WHERE `id_owner` = ? AND `planet_type` = \'1\'', 'planets', [$FleetRow['fleet_owner']]);
	if ($FleetRow['fleet_mess'] == 0) {
		// Check whether the fleet is on its outbound leg.
		$iGalaxyPlace = Database::fetch('SELECT count(*) FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'galaxy', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
		$TargetAdress = sprintf ($lang['sys_adress_planet'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);
		if ($iGalaxyPlace[0] == 0) {
			// The planet slot is still available.
			//@todo $user ici ?!
			if ($iPlanetCount[0] >= MAX_PLAYER_PLANETS) {
				$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_maxcolo'] . MAX_PLAYER_PLANETS . $lang['sys_colo_planet'];
				SendSimpleMessage ( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_start_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
				Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
			} else {
				$NewOwnerPlanet = CreateOnePlanetRecord($FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_owner'], $lang['sys_colo_defaultname'], false);
				if ( $NewOwnerPlanet == true ) {
					$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_allisok'];
					SendSimpleMessage ( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_start_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
					// Verifier ce que contient fleet_array (et le cas et cheant retirer un element '208'
					if ($FleetRow['fleet_amount'] == 1) {
						Database::query('DELETE FROM {{table}} WHERE fleet_id=?', 'fleets', [$FleetRow["fleet_id"]]);
					} else {
						$CurrentFleet = explode(";", $FleetRow['fleet_array']);
						$NewFleet     = "";
						foreach ($CurrentFleet as $Item => $Group) {
							if ($Group != '') {
								$Class = explode (",", $Group);
								if ($Class[0] == 208) {
									if ($Class[1] > 1) {
										$NewFleet  .= $Class[0].",".($Class[1] - 1).";";
									}
								} else {
									if ($Class[1] <> 0) {
									$NewFleet  .= $Class[0].",".$Class[1].";";
									}
								}
							}
						}
						$QryUpdateFleet  = "UPDATE {{table}} SET ";
						$QryUpdateFleet .= "`fleet_array` = ?, ";
						$QryUpdateFleet .= "`fleet_amount` = `fleet_amount` - 1, ";
						$QryUpdateFleet .= "`fleet_mess` = '1' ";
						$QryUpdateFleet .= "WHERE `fleet_id` = ?;";
						Database::query($QryUpdateFleet, 'fleets', [$NewFleet, $FleetRow["fleet_id"]]);
					}
				} else {
					$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_badpos'];
					SendSimpleMessage ( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_start_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
					Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
				}
			}
		} else {
			// Another player claimed the slot first.
			$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_notfree'];
			SendSimpleMessage ( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_end_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
			// Update the fleet so it returns home.
			Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);

		}
	} else {
		if ($FleetRow['fleet_end_time'] <= time()) {
		// Retour de flotte
		RestoreFleetToPlanet ( $FleetRow, true );
		Database::query('DELETE FROM {{table}} WHERE fleet_id=?', 'fleets', [$FleetRow["fleet_id"]]);
		}
	}
}

?>