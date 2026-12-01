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

use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\CostText;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;

function ResearchBuildingPage (&$CurrentPlanet, $CurrentUser, $InResearch, $ThePlanet)
{
	global $lang, $resource, $reslist, $MustacheEngine;

	$CurrentUser = Player::withTechnology($CurrentUser);

	$NoResearchMessage = "";
	$bContinue         = true;
	// A research lab is required
	if ($CurrentPlanet[$resource[31]] == 0) {
		Page::message($lang['no_laboratory'], $lang['Research']);
	}
	// Is the lab being upgraded?
	if (!CheckLabSettingsInQueue ( $CurrentPlanet )) {
		$NoResearchMessage = $lang['labo_on_update'];
		$bContinue         = false;
	}

	// Process requested construction actions.
	if (isset($_POST['cmd'])) {
		$TheCommand = $_POST['cmd'];
		$Techno     = ($_POST['tech'] ?? null);
		if ( is_numeric($Techno) ) {
			if ( in_array($Techno, $reslist['tech']) ) {
				// The technology has already been validated.
				if ( is_array ($ThePlanet) ) {
					$WorkingPlanet = $ThePlanet;
				} else {
					$WorkingPlanet = $CurrentPlanet;
				}
				switch($TheCommand){
					case 'cancel':
						if ($ThePlanet['b_tech_id'] == $Techno) {
							$costs                        = \Xmke\Xnova\Game\ElementCost::cost($CurrentUser, $WorkingPlanet, $Techno);
							$WorkingPlanet['metal']      += $costs['metal'];
							$WorkingPlanet['crystal']    += $costs['crystal'];
							$WorkingPlanet['deuterium']  += $costs['deuterium'];
							$WorkingPlanet['b_tech_id']   = 0;
							$WorkingPlanet["b_tech"]      = 0;
							$CurrentUser['b_tech_planet'] = 0;
							$UpdateData                   = true;
							$InResearch                   = false;
						}
						break;
					case 'search':
						if ( \Xmke\Xnova\Game\TechTree::isAvailable($CurrentUser, $WorkingPlanet, $Techno) &&
							 \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $WorkingPlanet, $Techno) ) {
							$costs                        = \Xmke\Xnova\Game\ElementCost::cost($CurrentUser, $WorkingPlanet, $Techno);
							$WorkingPlanet['metal']      -= $costs['metal'];
							$WorkingPlanet['crystal']    -= $costs['crystal'];
							$WorkingPlanet['deuterium']  -= $costs['deuterium'];
							$WorkingPlanet["b_tech_id"]   = $Techno;
							$WorkingPlanet["b_tech"]      = time() + \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $WorkingPlanet, $Techno);
							$CurrentUser["b_tech_planet"] = $WorkingPlanet["id"];
							$UpdateData                   = true;
							$InResearch                   = true;
						}
						break;
				}
				if ($UpdateData == true) {
					$QryUpdatePlanet  = "UPDATE {{table}} SET ";
					$QryUpdatePlanet .= "`b_tech_id` = ?, ";
					$QryUpdatePlanet .= "`b_tech` = ?, ";
					$QryUpdatePlanet .= "`metal` = ?, ";
					$QryUpdatePlanet .= "`crystal` = ?, ";
					$QryUpdatePlanet .= "`deuterium` = ? ";
					$QryUpdatePlanet .= "WHERE ";
					$QryUpdatePlanet .= "`id` = ?;";
					Database::query($QryUpdatePlanet, 'planets', [$WorkingPlanet['b_tech_id'], $WorkingPlanet['b_tech'], $WorkingPlanet['metal'], $WorkingPlanet['crystal'], $WorkingPlanet['deuterium'], $WorkingPlanet['id']]);

					$QryUpdateUser  = "UPDATE {{table}} SET ";
					$QryUpdateUser .= "`b_tech_planet` = ? ";
					$QryUpdateUser .= "WHERE ";
					$QryUpdateUser .= "`id` = ?;";
					Database::query($QryUpdateUser, 'users', [$CurrentUser['b_tech_planet'], $CurrentUser['id']]);
				}
				if ( is_array ($ThePlanet) ) {
					$ThePlanet     = $WorkingPlanet;
				} else {
					$CurrentPlanet = $WorkingPlanet;
					if ($TheCommand == 'search') {
						$ThePlanet = $CurrentPlanet;
					}
				}
			}
		} else {
			http_response_code(400);
            exit;
			$bContinue = false;
			
		}
	}

	$TechRowTPL = Template::get('buildings_research_row');
	$TechScrTPL = Template::get('buildings_research_script');
	$TechnoList = "";
	foreach($lang['tech'] as $Tech => $TechName) {
		if ($Tech > 105 && $Tech <= 199) {
			if ( \Xmke\Xnova\Game\TechTree::isAvailable($CurrentUser, $CurrentPlanet, $Tech)) {
				$RowParse                = $lang;
				$RowParse['tech_id']     = $Tech;
				$building_level          = $CurrentUser[$resource[$Tech]];
				$RowParse['tech_level']  = ($building_level == 0) ? "" : "( ". $lang['level']. " ".$building_level." )";
				$RowParse['tech_name']   = $TechName;
				$RowParse['tech_descr']  = $lang['res']['descriptions'][$Tech];
				$RowParse['tech_price']  = \Xmke\Xnova\View\CostText::price($CurrentUser, $CurrentPlanet, $Tech);
				$SearchTime              = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Tech);
				$RowParse['search_time'] = CostText::buildTime($SearchTime);
				$RowParse['tech_restp']  = $lang['Rest_ress'] ." ". \Xmke\Xnova\View\CostText::remaining($CurrentUser, $CurrentPlanet, $Tech, true);
				$CanBeDone               = \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $CurrentPlanet, $Tech);

				// Choose the contents of the last cell in the row.
				if (!$InResearch) {
					$LevelToDo = 1 + $CurrentUser[$resource[$Tech]];
					if ($CanBeDone) {
						if (!CheckLabSettingsInQueue ( $CurrentPlanet )) {
							// The lab is being built or upgraded
							// The configuration disallows research during
							// while the lab is being upgraded
							if ($LevelToDo == 1) {
								$TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."</font>";
							} else {
								$TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."<br>".$lang['level']." ".$LevelToDo."</font>";
							}
						} else {
							$TechnoLink = '<form action="buildings.php?mode=research" method="post">'
                                . '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">'
                                . '<input type="hidden" name="tech" value="' . (int) $Tech . '">'
                                . '<button type="submit" name="cmd" value="search">';
							if ($LevelToDo == 1) {
								$TechnoLink .= "<font color=#00FF00>". $lang['Rechercher'] ."</font>";
							} else {
								$TechnoLink .= "<font color=#00FF00>". $lang['Rechercher'] ."<br>".$lang['level']." ".$LevelToDo."</font>";
							}
							$TechnoLink .= "</button></form>";
						}
					} else {
						if ($LevelToDo == 1) {
							$TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."</font>";
						} else {
							$TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."<br>".$lang['level']." ".$LevelToDo."</font>";
						}
					}

				} else {
					// Construction is in progress.
					if ($ThePlanet["b_tech_id"] == $Tech) {
						// This technology is being researched
						$bloc = $lang + ['csrf_token' => Csrf::token()];
						if ($ThePlanet['id'] != $CurrentPlanet['id']) {
							// Research is taking place on another planet.
							$bloc['tech_time']  = $ThePlanet["b_tech"] - time();
							$bloc['tech_name']  = $lang['on'] ."<br />". Html::escape($ThePlanet["name"]);
							$bloc['tech_home']  = $ThePlanet["id"];
							$bloc['tech_id']    = $ThePlanet["b_tech_id"];
						} else {
							// Research on the current planet
							$bloc['tech_time']  = $CurrentPlanet["b_tech"] - time();
							$bloc['tech_name']  = "";
							$bloc['tech_home']  = $CurrentPlanet["id"];
							$bloc['tech_id']    = $CurrentPlanet["b_tech_id"];
						}
						$TechnoLink  = $MustacheEngine->render($TechScrTPL, $bloc);
					} else {
						// Technology not being researched
						$TechnoLink  = "<center>-</center>";
					}
				}
				$RowParse['tech_link']  = $TechnoLink;
				$TechnoList            .= $MustacheEngine->render($TechRowTPL, $RowParse);
			}
		}
	}

	$PageParse                = $lang;
	$PageParse['noresearch']  = $NoResearchMessage;
	$PageParse['technolist']  = $TechnoList;
	$Page                     = $MustacheEngine->render(Template::get('buildings_research'), $PageParse);

	Page::display( $Page, $lang['Research'] );
}

?>