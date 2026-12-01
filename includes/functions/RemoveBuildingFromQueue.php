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

function RemoveBuildingFromQueue ( &$CurrentPlanet, $CurrentUser, $QueueID ) {

	$QueueID = (int) $QueueID;
	$CurrentQueue = (string) $CurrentPlanet['b_building_id'];
	$QueueArray = $CurrentQueue !== '0' && $CurrentQueue !== '' ? explode(";", $CurrentQueue) : [];
	// Entry 1 is the building in progress (cancelled with CancelBuildingFromQueue).
	if ($QueueID > 1 && $QueueID <= count($QueueArray)) {
		{
			$ActualCount   = count ( $QueueArray );
			$ListIDArray   = explode ( ",", $QueueArray[$QueueID - 2] );
			$BuildEndTime  = (int) $ListIDArray[3];
			$ListIDArray   = explode ( ",", $QueueArray[$QueueID - 1] );
			$Element = $ListIDArray[0];
			// Later entries of the same element move one level down (removed
			// construction) or up (removed demolition).
			$LevelShift = ($ListIDArray[4] ?? 'build') === 'destroy' ? 1 : -1;
			for ($ID = $QueueID; $ID < $ActualCount; $ID++ ) {
				$ListIDArray          = explode ( ",", $QueueArray[$ID] );
				if ($Element == $ListIDArray[0])
				{
					$ListIDArray[1]		  = (int) $ListIDArray[1] + $LevelShift;
					$ListIDArray[2]		  = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $ListIDArray[0], $ListIDArray[1]);
				}
				$BuildEndTime        += $ListIDArray[2];
				$ListIDArray[3]       = $BuildEndTime;
				$QueueArray[$ID - 1]  = implode ( ",", $ListIDArray );
			}
			unset ($QueueArray[$ActualCount - 1]);
			$NewQueue     = implode ( ";", $QueueArray );
		}
		$CurrentPlanet['b_building_id'] = $NewQueue;
	}

	return $QueueID;

}
?>