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

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

	$user = MergeUserTechnology($user);
	includeLang('fleet');
    requireCsrfPost();

    foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'thisplanettype', 'speed', 'mission'] as $field) {
        if (!isset($_POST[$field]) || !is_numeric($_POST[$field])) {
            header('Location: fleet.php');
            exit;
        }
    }
    if ($_POST['speed'] <= 0) {
        header('Location: fleet.php');
        exit;
    }


	$CurrentPlanet = $planetrow;
	$TargetPlanet  = Database::fetch('SELECT id_owner, ally_deposit FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$_POST['galaxy'], $_POST['system'], $_POST['planet'], $_POST['planettype']]);

    if ($CurrentPlanet === null) {
        header('Location: fleet.php');
        exit;
    }

    $targetOwner = $TargetPlanet['id_owner'] ?? '';
    $HeDBRec = null;

	$protection      = $game_config['noobprotection'];
	$protectiontime  = $game_config['noobprotectiontime'];
	$protectionmulti = $game_config['noobprotectionmulti'];
	if ($protectiontime < 1) {
		$protectiontime = 9999999999999999;
	}

	$encodedFleet = $_POST['usedfleet'] ?? '';
	$fleetarray = is_string($encodedFleet)
        ? \Xmke\Xnova\Common\SerializedArray::decode(base64_decode(str_rot13($encodedFleet), true))
        : [];

	if ($fleetarray === []) {
		message ("<font color=\"red\"><b>". $lang['fl_fleet_err'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	// Verify that the planet has enough ships.
	foreach ($fleetarray as $Ship => $Count) {
		if (!in_array($Ship, $reslist['fleet'], true) || !isset($resource[$Ship], $CurrentPlanet[$resource[$Ship]]) || filter_var($Count, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false || $Count > $CurrentPlanet[$resource[$Ship]]) {
			message ("<font color=\"red\"><b>". $lang['fl_fleet_err'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
	}

	$error              = 0;
	$galaxy             = intval($_POST['galaxy']);
	$system             = intval($_POST['system']);
	$planet             = intval($_POST['planet']);
    $planettype         = intval($_POST['planettype']);
    $fleetmission       = filter_var($_POST['mission'], FILTER_VALIDATE_INT);
    if (!in_array($fleetmission, [1, 2, 3, 4, 5, 6, 7, 8, 9, 15], true)) {
        http_response_code(400);
        exit;
    }

	if ($planettype != 1 && $planettype != 2 && $planettype != 3) {
		message ("<font color=\"red\"><b>". $lang['fl_fleet_err_pl'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	if ($fleetmission == 8) {
		$YourPlanet = false;
		$UsedPlanet = false;
		$select     = Database::fetch('SELECT id_owner FROM {{table}} WHERE galaxy = ? AND `system` = ? AND planet = ?', "planets", [$galaxy, $system, $planet]);
	} else {
		$YourPlanet = false;
		$UsedPlanet = false;
		$select = $TargetPlanet;
	}

	if ($CurrentPlanet['galaxy'] == $galaxy &&
		$CurrentPlanet['system'] == $system &&
		$CurrentPlanet['planet'] == $planet &&
		$CurrentPlanet['planet_type'] == $planettype) {
		message ("<font color=\"red\"><b>". $lang['fl_ownpl_err'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	// Check whether the galaxy record exists.
	if ($_POST['mission'] != 15) {
		if (!isset($select) && $fleetmission != 7) {
			message ("<font color=\"red\"><b>". $lang['fl_unknow_target'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		} elseif ($fleetmission == 9 && !isset($select)) {
			message ("<font color=\"red\"><b>". $lang['fl_used_target'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}

	}


	if(isset($select) && isset($select['id_owner'])){
		if ($select['id_owner'] == $user['id']) {
			$YourPlanet = true;
			$UsedPlanet = true;
		} elseif (!empty($select['id_owner'])) {
			$YourPlanet = false;
			$UsedPlanet = true;
		} else {
			$YourPlanet = false;
			$UsedPlanet = false;
		}
	}else{
		$YourPlanet = false;
		$UsedPlanet = false;
	}


	// Determine the missions available for the target planet.
	if ($fleetmission == 15) {
		// Handle expeditions.
		$missiontype = array(15 => $lang['type_mission'][15]);
	} else {
		if (isset($_POST['planettype']) && $_POST['planettype'] == "2") {
			if (isset($_POST['ship209']) && $_POST['ship209'] >= 1) {
				$missiontype = array(8 => $lang['type_mission'][8]);
			} else {
				$missiontype = array();
			}
		} elseif ($_POST['planettype'] == "1" || $_POST['planettype'] == "3") {
			if (isset($_POST['ship208']) && $_POST['ship208'] >= 1 && !$UsedPlanet) {
				$missiontype = array(7 => $lang['type_mission'][7]);
			} elseif (isset($_POST['ship210']) && $_POST['ship210'] >= 1 && !$YourPlanet) {
				$missiontype = array(6 => $lang['type_mission'][6]);
			}

			if (isset($_POST['ship202']) && $_POST['ship202'] >= 1 ||
				isset($_POST['ship203']) && $_POST['ship203'] >= 1 ||
				isset($_POST['ship204']) && $_POST['ship204'] >= 1 ||
				isset($_POST['ship205']) && $_POST['ship205'] >= 1 ||
				isset($_POST['ship206']) && $_POST['ship206'] >= 1 ||
				isset($_POST['ship207']) && $_POST['ship207'] >= 1 ||
				isset($_POST['ship210']) && $_POST['ship210'] >= 1 ||
				isset($_POST['ship211']) && $_POST['ship211'] >= 1 ||
				isset($_POST['ship213']) && $_POST['ship213'] >= 1 ||
				isset($_POST['ship214']) && $_POST['ship214'] >= 1 ||
				isset($_POST['ship215']) && $_POST['ship215'] >= 1 ||
				isset($_POST['ship216']) && $_POST['ship216'] >= 1) {
				if (!$YourPlanet) {
					$missiontype[1] = $lang['type_mission'][1];
					$missiontype[5] = $lang['type_mission'][5];
				}
				$missiontype[3] = $lang['type_mission'][3];
			}


		} elseif ($_POST['ship209'] >= 1 || $_POST['ship208'] >= 1) {
			$missiontype[3] = $lang['type_mission'][3];
		}
		if ($YourPlanet)
			$missiontype[4] = $lang['type_mission'][4];

		if ( $_POST['planettype'] == 3 &&
			($_POST['ship214']         ||
			 $_POST['ship213'])        &&
			 !$YourPlanet              &&
			 $UsedPlanet) {
			$missiontype[2] = $lang['type_mission'][2];
		}
        if ($_POST['planettype'] == 3 &&
	       ($_POST['ship214'] >= 1 || $_POST['ship216'] >= 1) &&
           !$YourPlanet && $UsedPlanet) {
           $missiontype[9] = $lang['type_mission'][9];
        }
	}

	if (empty($missiontype[$fleetmission])) {
		message ("<font color=\"red\"><b>". $lang['fl_bad_mission'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	CheckPlanetUsedFields($CurrentPlanet);

	$HeDBRec = null;
	if(!$UsedPlanet && $YourPlanet){ //Checks inutiles pour la colonisation
		if ($targetOwner == '') {
			$HeDBRec = $user;
		} elseif ($targetOwner != '') {
			$HeDBRec = Database::fetch('SELECT id, urlaubs_modus, ally_id FROM {{table}} WHERE `id` = ?;', 'users', [$targetOwner]);
			$HeDBRec = MergeUserTechnology($HeDBRec);
		}


		$UserPoints    = Database::fetch('SELECT total_points FROM {{table}} WHERE `stat_type` = \'1\' AND `stat_code` = \'1\' AND `id_owner` = ?;', 'statpoints', [$user['id']]);
		$User2Points   = Database::fetch('SELECT total_points FROM {{table}} WHERE `stat_type` = \'1\' AND `stat_code` = \'1\' AND `id_owner` = ?;', 'statpoints', [$HeDBRec['id']]);

		$MyGameLevel  = $UserPoints['total_points'];
		$HeGameLevel  = $User2Points['total_points'];
		$VacationMode = $HeDBRec['urlaubs_modus'];

		if ($MyGameLevel > ($HeGameLevel * $protectionmulti) AND
			$targetOwner != '' AND
			$_POST['mission']     == 1  AND
			$protection           == 1  AND
			$HeGameLevel < ($protectiontime * 1000)) {
			message("<font color=\"lime\"><b>".$lang['fl_noob_mess_n']."</b></font>", $lang['fl_noob_title'], "fleet.php", 2);
		}

		if ($MyGameLevel > ($HeGameLevel * $protectionmulti) AND
			$targetOwner != '' AND
			$_POST['mission']     == 5  AND
			$protection           == 1  AND
			$HeGameLevel < ($protectiontime * 1000)) {
			message("<font color=\"lime\"><b>".$lang['fl_noob_mess_n']."</b></font>", $lang['fl_noob_title'], "fleet.php", 2);
		}

		if ($MyGameLevel > ($HeGameLevel * $protectionmulti) AND
			$targetOwner != '' AND
			$_POST['mission']     == 6  AND
			$protection           == 1  AND
			$HeGameLevel < ($protectiontime * 1000)) {
			message("<font color=\"lime\"><b>".$lang['fl_noob_mess_n']."</b></font>", $lang['fl_noob_title'], "fleet.php", 2);
		}

		if (($MyGameLevel * $protectionmulti) < $HeGameLevel AND
			$targetOwner != '' AND
			$_POST['mission']     == 1  AND
			$protection           == 1  AND
			$MyGameLevel < ($protectiontime * 1000)) {
			message("<font color=\"lime\"><b>".$lang['fl_noob_mess_n']."</b></font>", $lang['fl_noob_title'], "fleet.php", 2);
		}

		if (($MyGameLevel * $protectionmulti) < $HeGameLevel AND
			$targetOwner != '' AND
			$_POST['mission']     == 5  AND
			$protection           == 1  AND
			$MyGameLevel < ($protectiontime * 1000)) {
			message("<font color=\"lime\"><b>".$lang['fl_noob_mess_n']."</b></font>", $lang['fl_noob_title'], "fleet.php", 2);
		}

		if (($MyGameLevel * $protectionmulti) < $HeGameLevel AND
			$targetOwner != '' AND
			$_POST['mission']     == 6  AND
			$protection           == 1  AND
			$MyGameLevel < ($protectiontime * 1000)) {
			message("<font color=\"lime\"><b>".$lang['fl_noob_mess_n']."</b></font>", $lang['fl_noob_title'], "fleet.php", 2);
		}

		if ($VacationMode AND $_POST['mission'] != 8) {
			message("<font color=\"lime\"><b>".$lang['fl_vacation_pla']."</b></font>", $lang['fl_vacation_ttl'], "fleet.php", 2);
		}
	}
	$cumulatedResources = 0;
	$cumulatedResources += isset($_POST['resource1']) && is_numeric($_POST['resource1']) ? $_POST['resource1'] : 0;
	$cumulatedResources += isset($_POST['resource2']) && is_numeric($_POST['resource2']) ? $_POST['resource2'] : 0;
	$cumulatedResources += isset($_POST['resource3']) && is_numeric($_POST['resource3']) ? $_POST['resource3'] : 0;

	if ($cumulatedResources < 1 AND $_POST['mission'] == 3) {
		message("<font color=\"lime\"><b>".$lang['fl_noenoughtgoods']."</b></font>", $lang['type_mission'][3], "fleet.php", 1);
	}
	if ($_POST['mission'] != 15) {
		if (isset($TargetPlanet) && $targetOwner == '' AND $_POST['mission'] < 7) {
			message ("<font color=\"red\"><b>". $lang['fl_bad_planet01'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
		if (isset($TargetPlanet) && $targetOwner != '' AND $_POST['mission'] == 7) {
			message ("<font color=\"red\"><b>". $lang['fl_bad_planet02'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
		if (isset($HeDBRec) && $HeDBRec['ally_id'] != $user['ally_id'] AND $_POST['mission'] == 4) {
			message ("<font color=\"red\"><b>". $lang['fl_dont_stay_here'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
		if (isset($TargetPlanet) && $TargetPlanet['ally_deposit'] < 1 AND $HeDBRec != $user AND $_POST['mission'] == 5) {
			message ("<font color=\"red\"><b>". $lang['fl_no_allydeposit'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
		if (isset($TargetPlanet) && ($targetOwner == $CurrentPlanet["id_owner"]) AND ($_POST["mission"] == 1)) {
			message ("<font color=\"red\"><b>". $lang['fl_no_self_attack'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
		if (isset($TargetPlanet) && ($targetOwner == $CurrentPlanet["id_owner"]) AND ($_POST["mission"] == 6)) {
			message ("<font color=\"red\"><b>". $lang['fl_no_self_spy'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
		if (isset($TargetPlanet) && ($targetOwner != $CurrentPlanet["id_owner"]) AND ($_POST["mission"] == 4)) {
			message ("<font color=\"red\"><b>". $lang['fl_only_stay_at_home'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
		}
	}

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
		15 => $lang['type_mission'][15],
		);

	$speed_possible = array(10, 9, 8, 7, 6, 5, 4, 3, 2, 1);

	$AllFleetSpeed  = GetFleetMaxSpeed ($fleetarray, 0, $user);
	$GenFleetSpeed  = filter_var($_POST['speed'], FILTER_VALIDATE_INT);
	$SpeedFactor    = GetGameSpeedFactor();
	$MaxFleetSpeed  = min($AllFleetSpeed);

	if (!in_array($GenFleetSpeed, $speed_possible, true)) {
		message ("<font color=\"red\"><b>". $lang['fl_cheat_speed'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	if (!$_POST['planettype']) {
		message ("<font color=\"red\"><b>". $lang['fl_no_planet_type'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	// Check that the destination is within the bounds of the universe.
	$error     = 0;
	$errorlist = "";
	if (!$_POST['galaxy'] || !is_numeric($_POST['galaxy']) || $_POST['galaxy'] > MAX_GALAXY_IN_WORLD || $_POST['galaxy'] < 1) {
		$error++;
		$errorlist .= $lang['fl_limit_galaxy'];
	}
	if (!$_POST['system'] || !is_numeric($_POST['system']) || $_POST['system'] > MAX_SYSTEM_IN_GALAXY || $_POST['system'] < 1) {
		$error++;
		$errorlist .= $lang['fl_limit_system'];
	}
	if (!$_POST['planet'] || !is_numeric($_POST['planet']) || $_POST['planet'] > MAX_PLANET_IN_SYSTEM+1 || $_POST['planet'] < 1) {
		$error++;
		$errorlist .= $lang['fl_limit_planet'];
	}

	if ($fleetmission === 15 && $planet !== MAX_PLANET_IN_SYSTEM + 1) {
        http_response_code(400);
        exit;
    }

	if ($error > 0) {
		message ("<font color=\"red\"><ul>" . $errorlist . "</ul></font>", $lang['fl_error'], "fleet.php", 2);
	}

	// La flotte part bien de la planete courrante ??
	if ($_POST['thisgalaxy'] != $CurrentPlanet['galaxy'] |
		$_POST['thissystem'] != $CurrentPlanet['system'] |
		$_POST['thisplanet'] != $CurrentPlanet['planet'] |
		$_POST['thisplanettype'] != $CurrentPlanet['planet_type']) {
		message ("<font color=\"red\"><b>". $lang['fl_cheat_origine'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	if (!isset($fleetarray)) {
		message ("<font color=\"red\"><b>". $lang['fl_no_fleetarray'] ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	$distance      = GetTargetDistance ( $_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet'] );
	$duration      = GetMissionDuration ( $GenFleetSpeed, $MaxFleetSpeed, $distance, $SpeedFactor );
	$consumption   = GetFleetConsumption ( $fleetarray, $SpeedFactor, $duration, $distance, $MaxFleetSpeed, $user );

	$fleet['start_time'] = $duration + time();
    $hours = 0;
    if ($fleetmission === 15 || $fleetmission === 5) {
        $field = $fleetmission === 15 ? 'expeditiontime' : 'holdingtime';
        $hours = filter_var($_POST[$field] ?? 0, FILTER_VALIDATE_INT);
        $allowed = $fleetmission === 15 ? [1, 2] : [0, 1, 2, 4, 8, 16, 32];
        if (!in_array($hours, $allowed, true)) {
            http_response_code(400);
            exit;
        }
    }
    $stayDuration = $hours * 3600;
    $StayTime = $stayDuration > 0 ? $fleet['start_time'] + $stayDuration : 0;
    $fleet['end_time'] = $stayDuration + (2 * $duration) + time();

	$FleetStorage        = 0;

	foreach ($fleetarray as $Ship => $Count) {
		$FleetStorage    += $pricelist[$Ship]["capacity"] * $Count;
	}

	$FleetStorage        -= $consumption;
	$StorageNeeded        = 0;
    $cargo = [];
    foreach (['resource1', 'resource2', 'resource3'] as $field) {
        $value = $_POST[$field] ?? '';
        $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($count === false) {
            http_response_code(400);
            exit;
        }
        $cargo[] = $count;
    }
    [$TransMetal, $TransCrystal, $TransDeuterium] = $cargo;
    $StorageNeeded = array_sum($cargo);

	$StockMetal      = $CurrentPlanet['metal'];
	$StockCrystal    = $CurrentPlanet['crystal'];
	$StockDeuterium  = $CurrentPlanet['deuterium'];
	$StockDeuterium -= $consumption;

	$StockOk         = false;
	if ($StockMetal >= $TransMetal) {
		if ($StockCrystal >= $TransCrystal) {
			if ($StockDeuterium >= $TransDeuterium) {
				$StockOk         = true;
			}
		}
	}
	if ( !$StockOk ) {
		message ("<font color=\"red\"><b>". $lang['fl_noressources'] . pretty_number($consumption) ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	if ( $StorageNeeded > $FleetStorage) {
		message ("<font color=\"red\"><b>". $lang['fl_nostoragespa'] . pretty_number($StorageNeeded - $FleetStorage) ."</b></font>", $lang['fl_error'], "fleet.php", 2);
	}

	// ecriture de l'enregistrement de flotte (a partir de là, y a quelque chose qui vole et c'est toujours sur la planete d'origine)
    $launched = \Xmke\Xnova\Common\FleetDeparture::launch(
        (int) $user['id'], $CurrentPlanet, $fleetarray, [$galaxy, $system, $planet, $planettype], $fleetmission,
        [(int) $fleet['start_time'], (int) $fleet['end_time'], (int) $StayTime, time()],
        $cargo, (int) $consumption, (int) $targetOwner
    );
    if (!$launched) {
        message($lang['fl_fleet_err'], $lang['fl_error'], 'fleet.php', 2);
    }

	// Show the dispatched fleet in a confirmation table.
	$page  = "<br><div><center>";
	$page .= "<table border=\"0\" cellpadding=\"0\" cellspacing=\"1\" width=\"519\">";
	$page .= "<tr height=\"20\">";
	$page .= "<td class=\"c\" colspan=\"2\"><span class=\"success\">". $lang['fl_fleet_send'] ."</span></td>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_mission'] ."</th>";
	$page .= "<th>". $missiontype[$_POST['mission']] ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_dist'] ."</th>";
	$page .= "<th>". pretty_number($distance) ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_speed'] ."</th>";
	$page .= "<th>". pretty_number($MaxFleetSpeed) ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_deute_need'] ."</th>";
	$page .= "<th>". pretty_number($consumption) ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_from'] ."</th>";
	$page .= "<th>". $_POST['thisgalaxy'] .":". $_POST['thissystem']. ":". $_POST['thisplanet'] ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_dest'] ."</th>";
	$page .= "<th>". $_POST['galaxy'] .":". $_POST['system'] .":". $_POST['planet'] ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_time_go'] ."</th>";
	$page .= "<th>". date("M D d H:i:s", $fleet['start_time']) ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<th>". $lang['fl_time_back'] ."</th>";
	$page .= "<th>". date("M D d H:i:s", $fleet['end_time']) ."</th>";
	$page .= "</tr><tr height=\"20\">";
	$page .= "<td class=\"c\" colspan=\"2\">". $lang['fl_title'] ."</td>";

	foreach ($fleetarray as $Ship => $Count) {
		$page .= "</tr><tr height=\"20\">";
		$page .= "<th>". $lang['tech'][$Ship] ."</th>";
		$page .= "<th>". pretty_number($Count) ."</th>";
	}
	$page .= "</tr></table></div></center>";

	// Provisoire
	sleep (1);

	$planetrow = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'planets', [$CurrentPlanet['id']]);

	display($page, $lang['fl_title']);

// Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation
// Updated by -= MoF =- for Deutsches Ugamela Forum
// 06.12.2007 - 08:39
// Open Source
// (c) by MoF
