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

function FlyingFleetHandler (&$planet) {
	global $resource;

	Database::query("LOCK TABLE {{table}}lunas WRITE, {{table}}rw WRITE, {{table}}errors WRITE, {{table}}messages WRITE, {{table}}fleets WRITE, {{table}}planets WRITE, {{table}}galaxy WRITE ,{{table}}users WRITE", "");

	$now = time();
    $fleetquery = Database::query(
        'SELECT * FROM {{table}}
         WHERE ((fleet_start_galaxy=? AND fleet_start_system=? AND fleet_start_planet=? AND fleet_start_type=?)
             OR (fleet_end_galaxy=? AND fleet_end_system=? AND fleet_end_planet=? AND fleet_end_type=?))
           AND (fleet_start_time < ? OR fleet_end_time < ?)',
        'fleets',
        [
            $planet['galaxy'], $planet['sys'], $planet['planet'], $planet['planet_type'],
            $planet['galaxy'], $planet['sys'], $planet['planet'], $planet['planet_type'],
            $now, $now,
        ]
    );

	while ($CurrentFleet = $fleetquery->fetch(PDO::FETCH_BOTH)) {
		switch ($CurrentFleet["fleet_mission"]) {
			case 1:
				// Attaquer
				MissionCaseAttack ( $CurrentFleet );
				break;

			case 2:
				// Group attack.
				Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?;', 'fleets', [$CurrentFleet['fleet_id']]);
				break;

			case 3:
				// Transporter
				MissionCaseTransport ( $CurrentFleet );
				break;

			case 4:
				// Stationner
				MissionCaseStay ( $CurrentFleet );
				break;

			case 5:
				// Hold at an ally's planet.
			MissionCaseStayAlly ( $CurrentFleet );
				break;

			case 6:
				// Flotte d'espionnage
				MissionCaseSpy ( $CurrentFleet );
				break;

			case 7:
				// Coloniser
				MissionCaseColonisation ( $CurrentFleet );
				break;

			case 8:
				// Recyclage
				MissionCaseRecycling ( $CurrentFleet );
				break;

			case 9:
				// Destruction mission (type 9).
				MissionCaseDestruction ( $CurrentFleet );
				break;

			case 10:
				// Missiles !!

				break;

			case 15:
				// Expeditions
				MissionCaseExpedition ( $CurrentFleet );
				break;

			default: {
				Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?;', 'fleets', [$CurrentFleet['fleet_id']]);
			}
		}
	}

	Database::query("UNLOCK TABLES", "");
}

?>