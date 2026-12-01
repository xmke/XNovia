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

use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\CostText;
use Xmke\Xnova\View\Page;

function BuildingConstructionPage (&$CurrentPlanet, $CurrentUser) {
	global $lang, $resource, $reslist, $game_config, $MustacheEngine;

	PlanetFields::refresh( $CurrentPlanet );
	// The queue and the player are saved only when this page changed them.
	$QueueBefore = [(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']];
	$XpBefore    = $CurrentUser['xp_miner'];

	// Available buildings by planet type.
	$Allowed['1'] = array(  1,  2,  3,  4, 12, 14, 15, 21, 22, 23, 24, 31, 33, 34, 44);
	$Allowed['3'] = array( 12, 14, 21, 22, 23, 24, 34, 41, 42, 43);

	// Process requested construction actions.
	if (isset($_POST['cmd'])) {
		// Handle a construction request.
		$bThisIsCheated = false;
		$bDoItNow       = false;
		$TheCommand     = $_POST['cmd'];
		$Element        = isset($_POST['building']) ? $_POST['building'] : "";
		$ListID         = isset($_POST['listid']) ? $_POST['listid'] : "";
		if ( !empty ( $Element )) {
			if ( !strchr ( $Element, " ") ) {
				if ( !strchr ( $Element, ",") ) {
				if ( !strchr ( $Element, ";") ) {
					if (in_array( trim($Element), $Allowed[$CurrentPlanet['planet_type']])) {
						$bDoItNow = true;
					} else {
						$bThisIsCheated = true;
					}
				} else {
					$bThisIsCheated = true;
				}
				} else {
                $bThisIsCheated = true;
            }
			} else {
				$bThisIsCheated = true;
			}
		} elseif ( isset ( $ListID ) && !empty($ListID)) {
			$bDoItNow = true;
		}
		if ($bDoItNow == true) {
			switch($TheCommand){
				case 'cancel':
					// Cancel the first building of the queue
					CancelBuildingFromQueue ( $CurrentPlanet, $CurrentUser );
					break;
				case 'remove':
					// Remove a queue entry (not the first one)

					RemoveBuildingFromQueue ( $CurrentPlanet, $CurrentUser, $ListID );
					break;
				case 'insert':
					// Add an item to the queue.
					AddBuildingToQueue ( $CurrentPlanet, $CurrentUser, $Element, true );
					break;
				case 'destroy':
					// Tear down a building already present on the planet
					AddBuildingToQueue ( $CurrentPlanet, $CurrentUser, $Element, false );
					break;
				default:
					break;
			} // switch
		} elseif ($bThisIsCheated == true) {
			http_response_code(400);
            exit;
		}
	}

	SetNextQueueElementOnTop ( $CurrentPlanet, $CurrentUser );

	$Queue = ShowBuildingQueue ( $CurrentPlanet, $CurrentUser );

	if ([(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']] !== $QueueBefore) {
		BuildingSavePlanetRecord ( $CurrentPlanet );
	}
	if ($CurrentUser['xp_miner'] != $XpBefore) {
		BuildingSaveUserRecord ( $CurrentUser );
	}

	if ($Queue['lenght'] < MAX_BUILDING_QUEUE_SIZE) {
		$CanBuildElement = true;
	} else {
		$CanBuildElement = false;
	}

	$SubTemplate         = Template::get('buildings_builds_row');
	$BuildingPage        = "";
	foreach($lang['tech'] as $Element => $ElementName) {
		if (in_array($Element, $Allowed[$CurrentPlanet['planet_type']])) {
			$CurrentMaxFields      = PlanetFields::max($CurrentPlanet);
			if ($CurrentPlanet["field_current"] < ($CurrentMaxFields - $Queue['lenght'])) {
				$RoomIsOk = true;
			} else {
				$RoomIsOk = false;
			}

			if (\Xmke\Xnova\Game\TechTree::isAvailable($CurrentUser, $CurrentPlanet, $Element)) {
				$HaveResources        = \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $CurrentPlanet, $Element, true, false);
				$parse                 = array();
				$parse['i'] = $Element;
                $parse['csrf_token'] = Csrf::token();
				$BuildingLevel         = $CurrentPlanet[$resource[$Element]];
				$parse['nivel']        = ($BuildingLevel == 0) ? "" : " (". $lang['level'] ." ". $BuildingLevel .")";
				$parse['n']            = $ElementName;
				$parse['descriptions'] = $lang['res']['descriptions'][$Element];
				$ElementBuildTime      = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element);
				$parse['time']         = CostText::buildTime($ElementBuildTime);
				$parse['price']        = \Xmke\Xnova\View\CostText::price($CurrentUser, $CurrentPlanet, $Element);
				$parse['rest_price']   = \Xmke\Xnova\View\CostText::remaining($CurrentUser, $CurrentPlanet, $Element);
				$NextBuildLevel        = $CurrentPlanet[$resource[$Element]] + 1;

				$parse["BuildClickLabel"] = $lang['BuildFirstLevel'];
				$parse["BuildStartOK"]    = false;

				if ($Element == 31) {
					// Research lab special case
					if ($CurrentUser["b_tech_planet"] != 0 &&     // Non-zero while a research is running
						$game_config['BuildLabWhileRun'] != 1) {  // Holds the parameter
						// Check whether the configuration allows building during research.
						$parse["BuildClickLabel"] = $lang['in_working'];
						$parse["BuildStartOK"]    = false;
					}
				}
				if ($RoomIsOk && $CanBuildElement) {
					if ($Queue['lenght'] == 0) {
						if ($NextBuildLevel == 1) {
							$parse["BuildClickLabel"] = $lang['BuildFirstLevel'];
							if ( $HaveResources == true ) {
								$parse["BuildStartOK"]    = true;
							} else {
								$parse["BuildStartOK"]    = false;
							}
						} else {
							$parse["BuildClickLabel"] = $lang['BuildNextLevel'] ." ". $NextBuildLevel;
							if ( $HaveResources == true ) {
								$parse["BuildStartOK"]    = true;
							} else {
								$parse["BuildStartOK"]    = false;
							}
						}
					} else {
						$parse["BuildClickLabel"] = $lang['InBuildQueue'];
						$parse["BuildStartOK"]    = true;
					}
				} elseif ($RoomIsOk && !$CanBuildElement) {
					if ($NextBuildLevel == 1) {
						$parse["BuildClickLabel"] = $lang['BuildFirstLevel'];
						$parse["BuildStartOK"]    = false;
					} else {
						$parse["BuildClickLabel"] = $lang['BuildNextLevel'] ." ". $NextBuildLevel;
						$parse["BuildStartOK"]    = false;
					}
				} else {
					$parse["BuildClickLabel"] = $lang['NoMoreSpace'];
					$parse["BuildStartOK"]    = false;
				}

				$BuildingPage .= $MustacheEngine->render($SubTemplate, $parse);
			}
		}
	}

	$parse                         = $lang;

	// Show the construction queue when it is not empty
	if ($Queue['lenght'] > 0) {
		$parse['BuildListScript']  = InsertBuildListScript ( "buildings", $lang);
		$parse['BuildList']        = $Queue['buildlist'];
	} else {
		$parse['BuildListScript']  = "";
		$parse['BuildList']        = "";
	}

    $parse['planet_field_current'] = $CurrentPlanet["field_current"];
    $parse['planet_field_max']     = $CurrentPlanet['field_max'] + ($CurrentPlanet[$resource[33]] * 5);
    $parse['field_libre']          = $parse['planet_field_max']  - $CurrentPlanet['field_current'];

	$parse['BuildingsList']        = $BuildingPage;

	$page                          = $MustacheEngine->render(Template::get('buildings_builds'), $parse);

	Page::display($page, $lang['BuildNextLevel']);
}
?>
