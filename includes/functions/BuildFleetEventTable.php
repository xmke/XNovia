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

use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\FleetPopup;
use Xmke\Xnova\View\Links;

/**
 * Columns of a fleet event row: the fleet with its origin and target planet
 * names and its owner's name (subqueries use the planet coordinates index).
 */
function FleetEventSelect(): string
{
    return "SELECT 0 AS is_missile, f.fleet_id AS event_id, f.fleet_owner, f.fleet_mission, f.fleet_array,
                f.fleet_start_galaxy, f.fleet_start_system, f.fleet_start_planet, f.fleet_start_type,
                f.fleet_end_galaxy, f.fleet_end_system, f.fleet_end_planet, f.fleet_end_type,
                f.fleet_start_time, f.fleet_end_stay, f.fleet_end_time,
                f.fleet_resource_metal, f.fleet_resource_crystal, f.fleet_resource_deuterium,
                (SELECT p.name FROM {{table}}planets AS p
                 WHERE p.galaxy = f.fleet_start_galaxy AND p.system = f.fleet_start_system
                   AND p.planet = f.fleet_start_planet AND p.planet_type = f.fleet_start_type LIMIT 1) AS origin_name,
                (SELECT p.name FROM {{table}}planets AS p
                 WHERE p.galaxy = f.fleet_end_galaxy AND p.system = f.fleet_end_system
                   AND p.planet = f.fleet_end_planet AND p.planet_type = f.fleet_end_type LIMIT 1) AS target_name,
                u.username AS owner_name
         FROM {{table}}fleets AS f LEFT JOIN {{table}}users AS u ON u.id = f.fleet_owner";
}

function QueryFleetEvents(string $condition, array $parameters): PDOStatement
{
    return Database::query(FleetEventSelect() . " WHERE {$condition}", '', $parameters);
}

/**
 * Everything the overview lists in one query: the player's fleets, the fleets
 * heading for the player and the player's missiles in flight (is_missile = 1,
 * mapped onto the fleet columns: fleet_array = missile count, start = launch
 * coordinates, end = target, fleet_start_time = impact time).
 */
function QueryOverviewEvents(int $userId, int $now): PDOStatement
{
    return Database::query(
        '(' . FleetEventSelect() . '
          WHERE (f.fleet_owner = ? AND (f.fleet_start_time > ? OR f.fleet_end_stay > ? OR f.fleet_end_time > ?))
             OR (f.fleet_target_owner = ? AND f.fleet_owner <> ? AND f.fleet_mission <> 8
                 AND (f.fleet_start_time > ? OR (f.fleet_mission = 5 AND f.fleet_end_stay > ?))))
         UNION ALL
         (SELECT 1, i.id, i.owner, 10, i.missile_count,
                 i.attacker_galaxy, i.attacker_system, i.attacker_planet, 1,
                 i.galaxy, i.system, i.planet, 1,
                 i.impact_time, 0, 0, 0, 0, 0,
                 (SELECT p.name FROM {{table}}planets AS p
                  WHERE p.galaxy = i.attacker_galaxy AND p.system = i.attacker_system
                    AND p.planet = i.attacker_planet AND p.planet_type = 1 LIMIT 1),
                 (SELECT p.name FROM {{table}}planets AS p
                  WHERE p.galaxy = i.galaxy AND p.system = i.system AND p.planet = i.planet AND p.planet_type = 1 LIMIT 1),
                 NULL
          FROM {{table}}iraks AS i WHERE i.owner = ? AND i.impact_time > ?)
         ORDER BY is_missile, (fleet_owner = ?) DESC, event_id',
        '', [$userId, $now, $now, $now, $userId, $userId, $now, $now, $userId, $now, $userId]
    );
}

function BuildFleetEventTable ( $FleetRow, $Status, $Owner, $Label, $Record ) {
	global $lang, $MustacheEngine;

	$FleetStyle  = array (
		 1 => 'attack',
		 2 => 'federation',
		 3 => 'transport',
		 4 => 'deploy',
		 5 => 'hold',
		 6 => 'espionage',
		 7 => 'colony',
		 8 => 'harvest',
		 9 => 'destroy',
		10 => 'missile',
		15 => 'transport',
	);
	$FleetStatus = array ( 0 => 'flight', 1 => 'holding', 2 => 'return' );
	if ( $Owner == true ) {
		$FleetPrefix = 'own';
	} else {
		$FleetPrefix = '';
	}

	$RowsTPL        = Template::get('overview_fleet_event');
	$MissionType    = $FleetRow['fleet_mission'];
	$FleetContent   = FleetPopup::ships( $FleetRow, $lang['ov_fleet'], $FleetPrefix . $FleetStyle[ $MissionType ] );
	$FleetCapacity  = FleetPopup::cargo( $FleetRow, $lang['type_mission'][ $MissionType ], $FleetPrefix . $FleetStyle[ $MissionType ] );

    $StartID = '';
    $TargetID = '';
    $originName = isset($FleetRow['origin_name']) ? htmlspecialchars($FleetRow['origin_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' ' : '';
    $targetName = isset($FleetRow['target_name']) ? htmlspecialchars($FleetRow['target_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' ' : '';

	$StartType      = $FleetRow['fleet_start_type'];
	$TargetType     = $FleetRow['fleet_end_type'];

	if       ($Status != 2) {
		if       ($StartType == 1) {
			$StartID  = $lang['ov_planet_to'];
		} elseif ($StartType == 3) {
			$StartID  = $lang['ov_moon_to'];
		}
		$StartID .= $originName;
		$StartID .= Links::fleetStart( $FleetRow, $FleetPrefix . $FleetStyle[ $MissionType ] );

		if ( $MissionType != 15 ) {
			if       ($TargetType == 1) {
				$TargetID  = $lang['ov_planet_to_target'];
			} elseif ($TargetType == 2) {
				$TargetID  = $lang['ov_debris_to_target'];
			} elseif ($TargetType == 3) {
				$TargetID  = $lang['ov_moon_to_target'];
			}
		} else {
			$TargetID  = $lang['ov_explo_to_target'];
		}
		$TargetID .= $targetName;
		$TargetID .= Links::fleetTarget( $FleetRow, $FleetPrefix . $FleetStyle[ $MissionType ] );
	} else {
		if       ($StartType == 1) {
			$StartID  = $lang['ov_back_planet'];
		} elseif ($StartType == 3) {
			$StartID  = $lang['ov_back_moon'];
		}
		$StartID .= $originName;
		$StartID .= Links::fleetStart( $FleetRow, $FleetPrefix . $FleetStyle[ $MissionType ] );

		if ( $MissionType != 15 ) {
			if       ($TargetType == 1) {
				$TargetID  = $lang['ov_planet_from'];
			} elseif ($TargetType == 2) {
				$TargetID  = $lang['ov_debris_from'];
			} elseif ($TargetType == 3) {
				$TargetID  = $lang['ov_moon_from'];
			}
		} else {
			$TargetID  = $lang['ov_explo_from'];
		}
		$TargetID .= $targetName;
		$TargetID .= Links::fleetTarget( $FleetRow, $FleetPrefix . $FleetStyle[ $MissionType ] );
	}

	if ($Owner == true) {
		$EventString  = $lang['ov_une'];     // 'One of your '
		$EventString .= $FleetContent;
	} else {
		$EventString  = $lang['ov_une_hostile']; // 'A '
		$EventString .= $FleetContent;
		$EventString .= $lang['ov_hostile'];	// ' hostile, from '
		$EventString .= Links::hostilePlayer( $FleetRow );
	}

	if       ($Status == 0) {
		$Time         = $FleetRow['fleet_start_time'];
		$Rest         = $Time - time();
		$EventString .= $lang['ov_vennant']; // ' coming from '
		$EventString .= $StartID;
		$EventString .= $lang['ov_atteint']; // ' reaches '
		$EventString .= $TargetID;
		$EventString .= $lang['ov_mission']; // '. Its mission was: '
	} elseif ($Status == 1) {
		$Time         = $FleetRow['fleet_end_stay'];
		$Rest         = $Time - time();
		$EventString .= $lang['ov_vennant']; // ' coming from '
		$EventString .= $StartID;
		$EventString .= $lang['ov_explo_stay']; // ' explores '
		$EventString .= $TargetID;
		$EventString .= $lang['ov_explo_mission']; // '. Its mission is: '
	} elseif ($Status == 2) {
		$Time         = $FleetRow['fleet_end_time'];
		$Rest         = $Time - time();
		$EventString .= $lang['ov_rentrant'];// ' returning '
		$EventString .= $TargetID;
		$EventString .= $StartID;
		$EventString .= $lang['ov_mission']; // '. Its mission was: '
	}
	$EventString .= $FleetCapacity;

	$bloc['fleet_status'] = $FleetStatus[ $Status ];
	$bloc['fleet_prefix'] = $FleetPrefix;
	$bloc['fleet_style']  = $FleetStyle[ $MissionType ];
	$bloc['fleet_javai']  = InsertJavaScriptChronoApplet ( $Label, $Record, $Rest, true );
	$bloc['fleet_order']  = $Label . $Record;
	$bloc['fleet_time']   = date("H:i:s", $Time);
	$bloc['fleet_descr']  = $EventString;
	$bloc['fleet_javas']  = InsertJavaScriptChronoApplet ( $Label, $Record, $Rest, false );

	return $MustacheEngine->render($RowsTPL, $bloc);
}

?>
