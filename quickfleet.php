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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Format;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

Language::load('fleet');
Csrf::requirePost();

    $Mode = (int) ($_POST['mode'] ?? 0);
    $Galaxy = (int) ($_POST['g'] ?? 0);
    $System = (int) ($_POST['s'] ?? 0);
    $Planet = (int) ($_POST['p'] ?? 0);
    $PlanetTypeId = (int) ($_POST['t'] ?? 0);
    if ($Mode !== 8 || $PlanetTypeId !== 2 || min($Galaxy, $System, $Planet) < 1
        || $Galaxy > MAX_GALAXY_IN_WORLD || $System > MAX_SYSTEM_IN_GALAXY || $Planet > MAX_PLANET_IN_SYSTEM) {
        header('Location: fleet.php');
        exit;
    }
    $page = '';

	// Cadre liste de flottes ...
	$missiontype = array(
		1 => $lang['type_mission'][1],
		2 => $lang['type_mission'][2],
		3 => $lang['type_mission'][3],
		4 => $lang['type_mission'][4],
		5 => $lang['type_mission'][5],
		6 => $lang['type_mission'][6],
		7 => $lang['type_mission'][7],
		8 => $lang['type_mission'][8],
		9 => $lang['type_mission'][9],
		15 => $lang['type_mission'][15]
		);

	if ($Mode == 8) {
		$QrySelectGalaxy  = "SELECT metal, crystal FROM {{table}} ";
		$QrySelectGalaxy .= "WHERE ";
		$QrySelectGalaxy .= "`galaxy` = ? AND ";
		$QrySelectGalaxy .= "`system` = ? AND ";
		$QrySelectGalaxy .= "`planet` = ? ";
		$QrySelectGalaxy .= "LIMIT 1;";
		$TargetGalaxy     = Database::fetch($QrySelectGalaxy, 'galaxy', [$Galaxy, $System, $Planet]);
		$DebrisSize       = ($TargetGalaxy['metal'] ?? 0) + ($TargetGalaxy['crystal'] ?? 0);
		$RecyclerNeeded   = floor($DebrisSize / ($pricelist[209]['capacity'])) + 1;
		$user = Player::withTechnology($user);
		$RecyclerSpeed    = $pricelist[209]['speed'] + (($pricelist[209]['speed'] * $user['combustion_tech']) * 0.1);

		$RecyclerCount    = $planetrow[$resource[209]];
		if ($RecyclerCount > $RecyclerNeeded) {
			$FleetCount = $RecyclerNeeded;
		} else {
			$FleetCount = $RecyclerCount;
		}
		$FleetArray[209] = (int) $FleetCount;
	}

	$distance      = Navigation::distance( $planetrow['galaxy'], $Galaxy, $planetrow['system'], $System, $planetrow['planet'], $Planet );
	$SpeedFactor   = Navigation::speedFactor();
	$GenFleetSpeed = 10; // a 100%
	$duration      = Navigation::duration( $GenFleetSpeed, $RecyclerSpeed, $distance, $SpeedFactor );

    $fuel = Navigation::consumption($FleetArray, $SpeedFactor, $duration, $distance, $user);
    $now = time();
    $launched = \Xmke\Xnova\Common\FleetDeparture::launch(
        (int) $user['id'], $planetrow, $FleetArray, [$Galaxy, $System, $Planet, $PlanetTypeId], $Mode,
        [(int) ($now + $duration), (int) ($now + 2 * $duration), 0, $now], [0, 0, 0], (int) $fuel
    );
    if (!$launched) {
        Page::message($lang['fl_fleet_err'], $lang['fl_error']);
    }

	$page .= "<br /><br />";
	$page .= "<center>";
	$page .= "<table width=\"519\" border=\"0\" cellpadding=\"0\" cellspacing=\"1\">";
	$page .= "<tr height=\"20\">";
	$page .= "<td class=\"c\" colspan=\"2\">";
	$page .= "<span class=\"success\">".$lang['fl_fleet_send']."</span>";
	$page .= "</td>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_mission'] ."</th>";
	$page .= "<th>". $missiontype[$Mode] ."</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_dist'] ."</th>";
	$page .= "<th>". $distance ."</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_fleetspeed'] ."</th>";
	$page .= "<th>" . Format::number($RecyclerSpeed) . "</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_deute_need'] ."</th>";
	$page .= "<th>" . Format::number($fuel) . "</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_from'] ."</th>";
	$page .= "<th>[". $planetrow['galaxy'] .":". $planetrow['system'] .":". $planetrow['planet'] ."]</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_dest'] ."</th>";
	$page .= "<th>[". $Galaxy .":". $System .":". $Planet ."]</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_time_go'] ."</th>";
	$page .= "<th>". date("M D d H:i:s",($duration + time())) ."</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<th>". $lang['fl_time_back'] ."</th>";
	$page .= "<th>". date("M D d H:i:s",(($duration * 2) + time())) ."</th>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
	$page .= "<td class=\"c\" colspan=\"2\">". $lang['fl_title'] ."</td>";
	$page .= "</tr>";
	$page .= "<tr height=\"20\">";
    foreach ($FleetArray as $Ship => $Count) {
        $page .= '<th>' . $lang['tech'][$Ship] . '</th><th>' . Format::number($Count) . '</th>';
    }
    $page .= '</tr></table>';

	Page::display( $page, "QuickFleet" );

// Updated by Chlorel Jan 22 2008 (all code just hold the table and the idea)
// Created by Perberos. All rights reversed (C) 2006