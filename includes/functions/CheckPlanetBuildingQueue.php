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

function CheckPlanetBuildingQueue ( &$CurrentPlanet, &$CurrentUser ) {
	global $lang, $resource;

	// Buildings that award mining experience.
	$XPBuildings  = array(  1,  2,  3, 22, 23, 24);

	$RetValue     = false;
	if ($CurrentPlanet['b_building_id'] != 0) {
		$CurrentQueue  = $CurrentPlanet['b_building_id'];
		if ($CurrentQueue != 0) {
			$QueueArray    = explode ( ";", $CurrentQueue );
			$ActualCount   = count ( $QueueArray );
		}

		$BuildArray   = explode (",", $QueueArray[0]);
		$BuildEndTime = floor($BuildArray[3]);
		$BuildMode    = $BuildArray[4];
		$Element      = $BuildArray[0];
		array_shift ( $QueueArray );

		if ($BuildMode == 'destroy') {
			$ForDestroy = true;
		} else {
			$ForDestroy = false;
		}

		if ($BuildEndTime <= time()) {
			// Update points.
			$Needed                        = \Xmke\Xnova\Game\ElementCost::cost($CurrentUser, $CurrentPlanet, $Element, true, $ForDestroy);
			$Units                         = $Needed['metal'] + $Needed['crystal'] + $Needed['deuterium'];
			if ($ForDestroy == false) {
				// Update mining experience.
				if (in_array($Element, $XPBuildings)) {
					$AddedXp                        = $Units / 1000;
					$CurrentUser['xp_miner']       += $AddedXp;
				}
			} else {
				// Update mining experience.
				if (in_array($Element, $XPBuildings)) {
					$AddedXp                        = ($Units * 3) / 1000;
					$CurrentUser['xp_miner']       -= $AddedXp;
				}
			}

			$current = intval($CurrentPlanet['field_current']);
			$max     = intval($CurrentPlanet['field_max']);
			// Handle a moon.
			if ($CurrentPlanet['planet_type'] == 3) {
				if ($Element == 41) {
					// Base Lunaire
					$current += 1;
					$max     += FIELDS_BY_MOONBASIS_LEVEL;
					$CurrentPlanet[$resource[$Element]]++;
				} elseif ($Element != 0) {
					if ($ForDestroy == false) {
						$current += 1;
						$CurrentPlanet[$resource[$Element]]++;
					} else {
						$current -= 1;
						$CurrentPlanet[$resource[$Element]]--;
					}
				}
			} elseif ($CurrentPlanet['planet_type'] == 1) {
				if ($ForDestroy == false) {
					$current += 1;
					$CurrentPlanet[$resource[$Element]]++;
				} else {
					$current -= 1;
					$CurrentPlanet[$resource[$Element]]--;
				}
			}
			if (count ( $QueueArray ) == 0) {
				$NewQueue = 0;
			} else {
				$NewQueue = implode (";", $QueueArray );
			}
			$CurrentPlanet['b_building']    = 0;
			$CurrentPlanet['b_building_id'] = $NewQueue;
			$CurrentPlanet['field_current'] = $current;
			$CurrentPlanet['field_max']     = $max;

			$QryUpdatePlanet  = "UPDATE {{table}} SET ";
			$QryUpdatePlanet .= Database::identifier($resource[$Element]) . ' = ?, ';
			// Reset the completion time.
			// This starts the next building in the queue.
			$QryUpdatePlanet .= "`b_building` = ? , ";
			$QryUpdatePlanet .= "`b_building_id` = ? , ";
			$QryUpdatePlanet .= "`field_current` = ?, ";
			$QryUpdatePlanet .= "`field_max` = ? ";
			$QryUpdatePlanet .= "WHERE ";
			// Only the request that completes this queue entry applies it (no double level or points).
			$QryUpdatePlanet .= "`id` = ? AND `b_building_id` = ?;";
			$completed = Database::query($QryUpdatePlanet, 'planets', [$CurrentPlanet[$resource[$Element]], $CurrentPlanet['b_building'], $CurrentPlanet['b_building_id'], $CurrentPlanet['field_current'], $CurrentPlanet['field_max'], $CurrentPlanet['id'], $CurrentQueue])->rowCount() === 1;
			if (!$completed) {
				return false;
			}
			$newLevel = (int) $CurrentPlanet[$resource[$Element]];
			$oldLevel = $ForDestroy && $Element != 41 ? $newLevel + 1 : $newLevel - 1;
			(new \Xmke\Xnova\Game\Score\ScoreChange())->levels((int) $Element, $oldLevel, $newLevel)->apply((int) $CurrentUser['id']);

			$QryUpdateUser    = "UPDATE {{table}} SET ";
			$QryUpdateUser   .= "`xp_miner` = ? ";
			$QryUpdateUser   .= "WHERE ";
			$QryUpdateUser   .= "`id` = ?;";
			Database::query($QryUpdateUser, 'users', [$CurrentUser['xp_miner'], $CurrentUser['id']]);

			$RetValue = true;
		} else {
			$RetValue = false;
		}
	} else {
		$CurrentPlanet['b_building']    = 0;
		$CurrentPlanet['b_building_id'] = 0;

		$QryUpdatePlanet  = "UPDATE {{table}} SET ";
		$QryUpdatePlanet .= "`b_building` = ? , ";
		$QryUpdatePlanet .= "`b_building_id` = ? ";
		$QryUpdatePlanet .= "WHERE ";
		$QryUpdatePlanet .= "`id` = ?;";
		Database::query($QryUpdatePlanet, 'planets', [$CurrentPlanet['b_building'], $CurrentPlanet['b_building_id'], $CurrentPlanet['id']]);

		$RetValue = false;
	}

	return $RetValue;
}

?>