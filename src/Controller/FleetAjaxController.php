<?php

// Page code moved from fleet_ajax.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Fleet\Navigation;

final class FleetAjaxController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $game_config, $resource, $reslist;

        Language::load('galaxy');
        	Language::load('fleet');
            Csrf::requirePost();

            foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'thisplanettype', 'mission'] as $field) {
                if (!isset($_POST[$field]) || !is_numeric($_POST[$field])) {
                    http_response_code(400);
                    exit;
                }
            }

        	$user = Player::withTechnology($user);
        	$UserSpyProbes  = $planetrow['spy_probe'];
        	$UserRecycles   = $planetrow['recycler'];
        	$UserDeuterium  = $planetrow['deuterium'];
        	$UserMissiles   = $planetrow['interplanetary_missile'];

        	$fleet          = array();
        	$fleet['fleetarray'] = [];
        	$speedalls      = array();
        	$PartialFleet   = false; // 610
        	$PartialCount   = 0;
        	$fleet['fleetlist'] = "";
        	$fleet['amount'] = 0;
        	foreach ($reslist['fleet'] as $Node => $ShipID) {
        		$TName = "ship".$ShipID;
        		if ($ShipID > 200 && $ShipID < 300 && isset($resource[$ShipID]) && filter_var($_POST[$TName] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
        			if ($_POST[$TName] > $planetrow[$resource[$ShipID]]) {
                        if ($planetrow[$resource[$ShipID]] < 1) {
                            continue;
                        }
        				$fleet['fleetarray'][$ShipID]   = $planetrow[$resource[$ShipID]];
        				$fleet['fleetlist']            .= $ShipID .",". $planetrow[$resource[$ShipID]] .";";
        				$fleet['amount']               += $planetrow[$resource[$ShipID]];
        				$PartialCount                  += $planetrow[$resource[$ShipID]];
        				$PartialFleet                   = true;
        			} else {
        				$fleet['fleetarray'][$ShipID]   = $_POST[$TName];
        				$fleet['fleetlist']            .= $ShipID .",". $_POST[$TName] .";";
        				$fleet['amount']               += $_POST[$TName];
        				$speedalls[$ShipID]             = $_POST[$TName];
        			}
        		}
        	}

        	$CurrentFlyingFleets = Database::fetch('SELECT COUNT(fleet_id) AS `Quantity` FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_owner` = ?;', 'fleets', [$user['id']]);
        	$CurrentFlyingFleets = $CurrentFlyingFleets["Quantity"];

        	if ($PartialFleet == true) {
        		if ( $PartialCount < 1 ) {
        			$ResultMessage = "610;".$lang['gs_c610a']. $PartialCount .$lang['gs_c610b']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        			die ( $ResultMessage );
        		}
        	}

        	$NoobProtection      = $game_config['noobprotection'];
        	$NoobProtectionTime  = $game_config['noobprotectiontime'];
        	$NoobProtectionMulti = $game_config['noobprotectionmulti'];

        	// Petit Test de coherance
        	$galaxy          = intval($_POST['galaxy']);
        	if ($galaxy > 9 || $galaxy < 1) {
        		$ResultMessage = "602;".$lang['gs_c602']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	$system = intval($_POST['system']);
        	if ($system > 499 || $system < 1) {
        		$ResultMessage = "602;".$lang['gs_c602']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	$planet = intval($_POST['planet']);
        	if ($planet > 15 || $planet < 1) {
        		$ResultMessage = "602;".$lang['gs_c602']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	$FleetArray = $fleet['fleetarray'] ?? [];


        	// Check whether the request includes a fleet.
        	if ($FleetArray === []) {
        		$ResultMessage = "618;".$lang['gs_c618']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}


        	$TargetRow = Database::fetch('SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND galaxy=? AND `system`=? AND planet=? AND planet_type=?', 'planets', [$_POST['galaxy'], $_POST['system'], $_POST['planet'], $_POST['planettype']]);

            $targetOwner = $TargetRow['id_owner'] ?? '';
            $TargetUser = $targetOwner === ''
                ? $user
                : (Database::fetch('SELECT id, vacation_mode FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$targetOwner]) ?? $user);

        	$UserPoints    = Database::fetch('SELECT total_points FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = \'1\' AND `stat_code` = \'1\' AND `id_owner` = ?;', 'statpoints', [$user['id']]);
        	$User2Points   = Database::fetch('SELECT total_points FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = \'1\' AND `stat_code` = \'1\' AND `id_owner` = ?;', 'statpoints', [$TargetUser['id']]);

        	$CurrentPoints = $UserPoints['total_points'] ?? 0;
        	$TargetPoints  = $User2Points['total_points'] ?? 0;
        	$TargetVacat   = $TargetUser['vacation_mode'];

        	// At least one fleet slot must be free
        	if (($user[$resource[108]] + 1) <= $CurrentFlyingFleets) {
        		$ResultMessage = "612;".$lang['gs_c612']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}


        	// Allow only espionage and recycling missions.
        	if (! (($_POST["mission"] == 6) OR
        		   ($_POST["mission"] == 8)) ) {
        		$ResultMessage = "618;".$lang['gs_c618']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	// Check that the required units are still available.
        	foreach ($FleetArray as $Ships => $Count) {
        		if ($Count > $planetrow[$resource[$Ships]]) {
        			$ResultMessage = "611;".$lang['gs_c611']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        			die ( $ResultMessage );
        		}
        	}

        	if ($NoobProtectionTime < 1) {
        		$NoobProtectionTime = 9999999999999999;
        	}

        	if ($TargetVacat && $_POST['mission'] != 8) {
        		$ResultMessage = "605;".$lang['gs_c605']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	if ($CurrentPoints          > ($TargetPoints * $NoobProtectionMulti) AND
        		$targetOwner != '' AND
        		$_POST['mission']      == 6  AND
        		$NoobProtection                == 1  AND
        		$TargetPoints           < ($NoobProtectionTime * 1000)) {
        		$ResultMessage = "603;".$lang['gs_c603']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	if ($TargetPoints           > ($CurrentPoints * $NoobProtectionMulti) AND
        		$targetOwner != '' AND
        		$_POST['mission']      == 6  AND
        		$NoobProtection                == 1  AND
        		$CurrentPoints          < ($NoobProtectionTime * 1000)) {
        		$ResultMessage = "604;".$lang['gs_c604']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	if ($targetOwner == '' AND
        		$_POST['mission']      != 8 ) {
        		$ResultMessage = "601;".$lang['gs_c601']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	if (($targetOwner == $planetrow["id_owner"]) AND
        		($_POST["mission"] == 6)) {
        		$ResultMessage = "618;".$lang['gs_c618']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	if ($_POST['thisgalaxy'] != $planetrow['galaxy'] |
        		$_POST['thissystem'] != $planetrow['system'] |
        		$_POST['thisplanet'] != $planetrow['planet'] |
        		$_POST['thisplanettype'] != $planetrow['planet_type']) {
        		$ResultMessage = "618;".$lang['gs_c618']."|".$CurrentFlyingFleets." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;
        		die ( $ResultMessage );
        	}

        	$Distance    = Navigation::distance($_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet']);
        	$speedall    = Navigation::fleetSpeeds($FleetArray, $user);
        	$SpeedAllMin = min($speedall);
        	$Duration    = Navigation::duration( 10, $SpeedAllMin, $Distance, Navigation::speedFactor());

        	$fleet['fly_time']   = $Duration;
        	$fleet['start_time'] = $Duration + time();
        	$fleet['end_time']   = ($Duration * 2) + time();

            $FleetShipCount = array_sum($FleetArray);
            $Ship = array_key_last($FleetArray);
            $consumption = Navigation::consumption($FleetArray, Navigation::speedFactor(), $Duration, $Distance, $user);
            $launched = \Xmke\Xnova\Common\FleetDeparture::launch(
                (int) $user['id'], $planetrow, $FleetArray,
                [(int) $_POST['galaxy'], (int) $_POST['system'], (int) $_POST['planet'], (int) $_POST['planettype']],
                (int) $_POST['mission'], [(int) $fleet['start_time'], (int) $fleet['end_time'], 0, time()],
                [0, 0, 0], (int) $consumption, (int) $targetOwner
            );
            if (!$launched) {
                die("618;" . $lang['gs_c618'] . "|" . $CurrentFlyingFleets . " " . $UserSpyProbes . " " . $UserRecycles . " " . $UserMissiles);
            }

        	$CurrentFlyingFleets++;

        	$ResultMessage  = "600;". $lang['gs_sending'] ." ". $FleetShipCount  ." ". $lang['tech'][$Ship] ." ". $lang['gs_to'] ." ". $_POST['galaxy'] .":". $_POST['system'] .":". $_POST['planet'] ."...|";
        	$ResultMessage .= $CurrentFlyingFleets ." ".$UserSpyProbes." ".$UserRecycles." ".$UserMissiles;

        	die ( $ResultMessage );
    }
}
