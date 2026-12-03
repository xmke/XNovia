<?php

// Page code moved from fleet_send.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\FleetInsurance;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Html;

final class FleetSendController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $game_config, $resource, $pricelist, $reslist;

        $user = Player::withTechnology($user);
        	Language::load('fleet');
        	Language::load('commanders');
            Csrf::requirePost();

            foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'thisplanettype', 'speed', 'mission'] as $field) {
                // Whole numbers only: "1.5" or "1e1" would pass is_numeric() but not intval().
                if (!isset($_POST[$field]) || filter_var($_POST[$field], FILTER_VALIDATE_INT) === false) {
                    header('Location: index.php?page=fleet');
                    exit;
                }
            }
            if ($_POST['speed'] <= 0) {
                header('Location: index.php?page=fleet');
                exit;
            }

        	$CurrentPlanet = $planetrow;
        	$TargetPlanet  = Database::fetch('SELECT id_owner, ally_deposit FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$_POST['galaxy'], $_POST['system'], $_POST['planet'], $_POST['planettype']]);

            if ($CurrentPlanet === null) {
                header('Location: index.php?page=fleet');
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
                ? \Xmke\Xnova\Common\JsonArray::decode($encodedFleet)
                : [];

        	if ($fleetarray === []) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_fleet_err'] ."</b></font>", $lang['fl_error']);
        	}

        	// Verify that the planet has enough ships.
        	foreach ($fleetarray as $Ship => $Count) {
        		if (!in_array($Ship, $reslist['fleet'], true) || !isset($resource[$Ship], $CurrentPlanet[$resource[$Ship]]) || filter_var($Count, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false || $Count > $CurrentPlanet[$resource[$Ship]]) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_fleet_err'] ."</b></font>", $lang['fl_error']);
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
        		Page::message("<font color=\"red\"><b>". $lang['fl_fleet_err_pl'] ."</b></font>", $lang['fl_error']);
        	}

        	if ($fleetmission == 8) {
        		$YourPlanet = false;
        		$UsedPlanet = false;
        		$select     = Database::fetch('SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND galaxy = ? AND `system` = ? AND planet = ?', "planets", [$galaxy, $system, $planet]);
        	} else {
        		$YourPlanet = false;
        		$UsedPlanet = false;
        		$select = $TargetPlanet;
        	}

        	if ($CurrentPlanet['galaxy'] == $galaxy &&
        		$CurrentPlanet['system'] == $system &&
        		$CurrentPlanet['planet'] == $planet &&
        		$CurrentPlanet['planet_type'] == $planettype) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_ownpl_err'] ."</b></font>", $lang['fl_error']);
        	}

        	// Check whether the galaxy record exists.
        	if ($_POST['mission'] != 15) {
        		if (!isset($select) && $fleetmission != 7) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_unknow_target'] ."</b></font>", $lang['fl_error']);
        		} elseif ($fleetmission == 9 && !isset($select)) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_used_target'] ."</b></font>", $lang['fl_error']);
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
        			if (($fleetarray[209] ?? 0) >= 1) {
        				$missiontype = array(8 => $lang['type_mission'][8]);
        			} else {
        				$missiontype = array();
        			}
        		} elseif ($_POST['planettype'] == "1" || $_POST['planettype'] == "3") {
        			if (($fleetarray[208] ?? 0) >= 1 && !$UsedPlanet) {
        				$missiontype = array(7 => $lang['type_mission'][7]);
        			} elseif (($fleetarray[210] ?? 0) >= 1 && !$YourPlanet) {
        				$missiontype = array(6 => $lang['type_mission'][6]);
        			}

        			if (($fleetarray[202] ?? 0) >= 1 ||
        				($fleetarray[203] ?? 0) >= 1 ||
        				($fleetarray[204] ?? 0) >= 1 ||
        				($fleetarray[205] ?? 0) >= 1 ||
        				($fleetarray[206] ?? 0) >= 1 ||
        				($fleetarray[207] ?? 0) >= 1 ||
        				($fleetarray[210] ?? 0) >= 1 ||
        				($fleetarray[211] ?? 0) >= 1 ||
        				($fleetarray[213] ?? 0) >= 1 ||
        				($fleetarray[214] ?? 0) >= 1 ||
        				($fleetarray[215] ?? 0) >= 1 ||
        				($fleetarray[216] ?? 0) >= 1) {
        				if (!$YourPlanet) {
        					$missiontype[1] = $lang['type_mission'][1];
        					$missiontype[5] = $lang['type_mission'][5];
        				}
        				$missiontype[3] = $lang['type_mission'][3];
        			}

        		} elseif (($fleetarray[209] ?? 0) >= 1 || ($fleetarray[208] ?? 0) >= 1) {
        			$missiontype[3] = $lang['type_mission'][3];
        		}
        		if ($YourPlanet)
        			$missiontype[4] = $lang['type_mission'][4];

        		if ( $_POST['planettype'] == 3 &&
        			(($fleetarray[214] ?? 0) >= 1 || ($fleetarray[213] ?? 0) >= 1)        &&
        			 !$YourPlanet              &&
        			 $UsedPlanet) {
        			$missiontype[2] = $lang['type_mission'][2];
        		}
                if ($_POST['planettype'] == 3 &&
        	       (($fleetarray[214] ?? 0) >= 1 || ($fleetarray[216] ?? 0) >= 1) &&
                   !$YourPlanet && $UsedPlanet) {
                   $missiontype[9] = $lang['type_mission'][9];
                }
        	}

        	if (empty($missiontype[$fleetmission])) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_bad_mission'] ."</b></font>", $lang['fl_error']);
        	}

        	PlanetFields::refresh($CurrentPlanet);

        	// Newbie protection and vacation mode apply to every occupied target.
        	$HeDBRec = null;
        	if ($UsedPlanet) {
        		$HeDBRec = $YourPlanet ? $user : Database::fetch('SELECT id, vacation_mode, ally_id FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$targetOwner]);
        	}
        	if ($HeDBRec !== null && !$YourPlanet) {
        		$points = Database::query('SELECT id_owner, total_points FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = 1 AND `stat_code` = 1 AND `id_owner` IN (?, ?);', 'statpoints', [$user['id'], $HeDBRec['id']])->fetchAll(PDO::FETCH_KEY_PAIR);
        		$MyGameLevel = (float) ($points[$user['id']] ?? 0);
        		$HeGameLevel = (float) ($points[$HeDBRec['id']] ?? 0);
        		$protectedLimit = $protectiontime;
        		if ($protection == 1 && in_array($fleetmission, [1, 5, 6], true) && (
        			($MyGameLevel > $HeGameLevel * $protectionmulti && $HeGameLevel <= $protectedLimit) ||
        			($MyGameLevel * $protectionmulti < $HeGameLevel && $MyGameLevel <= $protectedLimit))) {
        			Page::message("<font color=\"lime\"><b>".$lang['fl_noob_mess_n']."</b></font>", $lang['fl_noob_title']);
        		}
        		if ($HeDBRec['vacation_mode'] && $fleetmission != 8) {
        			Page::message("<font color=\"lime\"><b>".$lang['fl_vacation_pla']."</b></font>", $lang['fl_vacation_ttl']);
        		}
        	}
        	$cumulatedResources = 0;
        	$cumulatedResources += isset($_POST['resource1']) && is_numeric($_POST['resource1']) ? $_POST['resource1'] : 0;
        	$cumulatedResources += isset($_POST['resource2']) && is_numeric($_POST['resource2']) ? $_POST['resource2'] : 0;
        	$cumulatedResources += isset($_POST['resource3']) && is_numeric($_POST['resource3']) ? $_POST['resource3'] : 0;

        	if ($cumulatedResources < 1 AND $_POST['mission'] == 3) {
        		Page::message("<font color=\"lime\"><b>".$lang['fl_noenoughtgoods']."</b></font>", $lang['type_mission'][3]);
        	}
        	if ($_POST['mission'] != 15) {
        		if (isset($TargetPlanet) && $targetOwner == '' AND $_POST['mission'] < 7) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_bad_planet01'] ."</b></font>", $lang['fl_error']);
        		}
        		if (isset($TargetPlanet) && $targetOwner != '' AND $_POST['mission'] == 7) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_bad_planet02'] ."</b></font>", $lang['fl_error']);
        		}
        		if (isset($HeDBRec) && $HeDBRec['ally_id'] != $user['ally_id'] AND $_POST['mission'] == 4) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_dont_stay_here'] ."</b></font>", $lang['fl_error']);
        		}
        		if (isset($TargetPlanet) && $TargetPlanet['ally_deposit'] < 1 AND $targetOwner != $user['id'] AND $_POST['mission'] == 5) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_no_allydeposit'] ."</b></font>", $lang['fl_error']);
        		}
        		if (isset($TargetPlanet) && ($targetOwner == $CurrentPlanet["id_owner"]) AND ($_POST["mission"] == 1)) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_no_self_attack'] ."</b></font>", $lang['fl_error']);
        		}
        		if (isset($TargetPlanet) && ($targetOwner == $CurrentPlanet["id_owner"]) AND ($_POST["mission"] == 6)) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_no_self_spy'] ."</b></font>", $lang['fl_error']);
        		}
        		if (isset($TargetPlanet) && ($targetOwner != $CurrentPlanet["id_owner"]) AND ($_POST["mission"] == 4)) {
        			Page::message("<font color=\"red\"><b>". $lang['fl_only_stay_at_home'] ."</b></font>", $lang['fl_error']);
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

        	$AllFleetSpeed  = Navigation::fleetSpeeds($fleetarray, $user);
        	$GenFleetSpeed  = filter_var($_POST['speed'], FILTER_VALIDATE_INT);
        	$SpeedFactor    = Navigation::speedFactor();
        	$MaxFleetSpeed  = min($AllFleetSpeed);

        	if (!in_array($GenFleetSpeed, $speed_possible, true)) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_cheat_speed'] ."</b></font>", $lang['fl_error']);
        	}

        	if (!$_POST['planettype']) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_no_planet_type'] ."</b></font>", $lang['fl_error']);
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

        	// Position MAX+1 is the expedition slot: nothing else may go there (no colony).
        	if (($fleetmission === 15) !== ($planet === MAX_PLANET_IN_SYSTEM + 1)) {
                http_response_code(400);
                exit;
            }

        	if ($error > 0) {
        		Page::message("<font color=\"red\"><ul>" . $errorlist . "</ul></font>", $lang['fl_error']);
        	}

        	// The fleet must leave from the current planet
        	if ($_POST['thisgalaxy'] != $CurrentPlanet['galaxy'] ||
        		$_POST['thissystem'] != $CurrentPlanet['system'] ||
        		$_POST['thisplanet'] != $CurrentPlanet['planet'] ||
        		$_POST['thisplanettype'] != $CurrentPlanet['planet_type']) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_cheat_origine'] ."</b></font>", $lang['fl_error']);
        	}

        	if (!isset($fleetarray)) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_no_fleetarray'] ."</b></font>", $lang['fl_error']);
        	}

            // Fleet commander: faster fleet, less fuel (the fuel is that of the fleet without him).
            $commander = null;
            $commanderId = filter_var($_POST['commander'] ?? 0, FILTER_VALIDATE_INT);
            if ($commanderId !== false && $commanderId > 0 && \Xmke\Xnova\Game\Features::enabled('commanders')) {
                FleetCommanders::refresh((int) $user['id']);
                $commander = FleetCommanders::findIdle((int) $user['id'], $commanderId);
                if ($commander === null) {
                    Language::load('commanders');
                    Page::message("<font color=\"red\"><b>" . $lang['cmd_result_commander'] . "</b></font>", $lang['fl_error']);
                }
            }
            $commanderBonus = FleetCommanders::bonus($commander);

        	$distance      = Navigation::distance( $_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet'] );
        	$baseDuration  = Navigation::duration( $GenFleetSpeed, $MaxFleetSpeed, $distance, $SpeedFactor );
        	$MaxFleetSpeed = $MaxFleetSpeed * (1 + $commanderBonus['speed']);
        	$duration      = Navigation::duration( $GenFleetSpeed, $MaxFleetSpeed, $distance, $SpeedFactor );
        	$consumption   = max(1, (int) ceil(Navigation::consumption($fleetarray, $SpeedFactor, $baseDuration, $distance, $user) * (1 - $commanderBonus['fuel'])));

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
        		Page::message("<font color=\"red\"><b>". $lang['fl_noresources'] . Format::number($consumption) ."</b></font>", $lang['fl_error']);
        	}

        	if ( $StorageNeeded > $FleetStorage) {
        		Page::message("<font color=\"red\"><b>". $lang['fl_nostoragespa'] . Format::number($StorageNeeded - $FleetStorage) ."</b></font>", $lang['fl_error']);
        	}

            // Insurance: the premium is debited with the fleet (expeditions do not fight).
            $quote = null;
            if (($_POST['insure'] ?? '') === '1' && $fleetmission !== 15 && \Xmke\Xnova\Game\Features::enabled('insurance')) {
                Language::load('insurance');
                $quote = FleetInsurance::quote((int) $user['id'], $fleetarray, (int) $targetOwner, time());
                $premium = $quote['premium'];
                if ($StockMetal < $TransMetal + $premium['metal'] || $StockCrystal < $TransCrystal + $premium['crystal']
                    || $StockDeuterium < $TransDeuterium + $premium['deuterium']) {
                    Page::message("<font color=\"red\"><b>" . $lang['ins_no_funds'] . "</b></font>", $lang['fl_error']);
                }
            }
            $userId = (int) $user['id'];
            $planetId = (int) $CurrentPlanet['id'];
            $onLaunched = $quote === null && $commander === null ? null
                : static fn (int $fleetId): bool => ($quote === null || FleetInsurance::subscribe($fleetId, $userId, $planetId, $quote, time()))
                    && ($commander === null || FleetCommanders::assign((int) $commander['id'], $userId, $fleetId));

        	// Create the fleet record and debit the origin planet atomically
            $launched = \Xmke\Xnova\Common\FleetDeparture::launch(
                (int) $user['id'], $CurrentPlanet, $fleetarray, [$galaxy, $system, $planet, $planettype], $fleetmission,
                [(int) $fleet['start_time'], (int) $fleet['end_time'], (int) $StayTime, time()],
                $cargo, (int) $consumption, (int) $targetOwner, $onLaunched
            );
            if (!$launched) {
                Page::message($lang['fl_fleet_err'], $lang['fl_error']);
            }

        	// Show the dispatched fleet in a confirmation table.
        	$page  = "<br><div><center>";
        	$page .= "<table border=\"0\" cellpadding=\"0\" cellspacing=\"1\" width=\"519\">";
        	$page .= "<tr height=\"20\">";
        	$page .= "<td class=\"c\" colspan=\"2\"><span class=\"success\">". $lang['fl_fleet_send'] ."</span></td>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_mission'] ."</th>";
        	$page .= "<th>". $missiontype[$fleetmission] ."</th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_dist'] ."</th>";
        	$page .= "<th>". Format::number($distance) ."</th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_speed'] ."</th>";
        	$page .= "<th>". Format::number($MaxFleetSpeed) ."</th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_deute_need'] ."</th>";
        	$page .= "<th>". Format::number($consumption) ."</th>";
        	$page .= "</tr><tr height=\"20\">";
        	if ($commander !== null) {
        		$page .= "<th>". $lang['cmd_commander'] ."</th>";
        		$page .= "<th>". Html::escape($commander['name']) ."</th>";
        		$page .= "</tr><tr height=\"20\">";
        	}
        	if ($quote !== null) {
        		$page .= "<th>". $lang['ins_title'] ."</th>";
        		$page .= "<th>". sprintf($lang['ins_paid'], Format::number($quote['premium']['metal']), Format::number($quote['premium']['crystal']), Format::number($quote['premium']['deuterium'])) ."</th>";
        		$page .= "</tr><tr height=\"20\">";
        	}
        	$page .= "<th>". $lang['fl_from'] ."</th>";
        	$page .= "<th>". Html::escape($_POST['thisgalaxy']) .":". Html::escape($_POST['thissystem']) .":". Html::escape($_POST['thisplanet']) ."</th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_dest'] ."</th>";
        	$page .= "<th>". Html::escape($_POST['galaxy']) .":". Html::escape($_POST['system']) .":". Html::escape($_POST['planet']) ."</th>";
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
        		$page .= "<th>". Format::number($Count) ."</th>";
        	}
        	$page .= "</tr></table></div></center>";

        	$planetrow = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$CurrentPlanet['id']]);

        	Page::display($page, $lang['fl_title']);

        // Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation
        // Updated by -= MoF =- for Deutsches Ugamela Forum
        // 06.12.2007 - 08:39
        // Open Source
        // (c) by MoF
        
    }
}
