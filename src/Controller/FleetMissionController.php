<?php

// Page code moved from fleet_mission.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\FleetInsurance;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class FleetMissionController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;

        Language::load('fleet');

            foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'speed'] as $field) {
                if (!isset($_POST[$field]) || !is_numeric($_POST[$field])) {
                    header('Location: index.php?page=fleet');
                    exit;
                }
            }
            if ($_POST['speed'] <= 0) {
                header('Location: index.php?page=fleet');
                exit;
            }


        	$user = Player::withTechnology($user);
        	$galaxy     = intval($_POST['galaxy']);
        	$system     = intval($_POST['system']);
        	$planet     = intval($_POST['planet']);
        	$planettype = intval($_POST['planettype']);

            $destination = Database::fetch(
                'SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND galaxy = ? AND `system` = ? AND planet = ? AND planet_type = ? LIMIT 1',
                'planets', [$galaxy, $system, $planet, $planettype]
            );
            $UsedPlanet = $destination !== null;
            $YourPlanet = $UsedPlanet && $destination['id_owner'] == $user['id'];
            $missiontype = [];

        	// Determine the missions available for the target planet.
        	if ($_POST['planettype'] == "2") {
        		if (($_POST['ship209'] ?? 0) >= 1) {
        			$missiontype = array(8 => $lang['type_mission'][8]);
        		} else {
        			$missiontype = array();
        		}
        	} elseif ($_POST['planettype'] == "1" || $_POST['planettype'] == "3") {
        		if (($_POST['ship208'] ?? 0) >= 1 && !$UsedPlanet) {
        			$missiontype = array(7 => $lang['type_mission'][7]);
        		} elseif (($_POST['ship210'] ?? 0) >= 1 && !$YourPlanet) {
        			$missiontype = array(6 => $lang['type_mission'][6]);
        		}

        		if (isset($_POST['ship202']) && $_POST['ship202'] >= 1 ||
        			isset($_POST['ship203']) && $_POST['ship203'] >= 1 ||
        			isset($_POST['ship204']) && $_POST['ship204'] >= 1 ||
        			isset($_POST['ship205']) && $_POST['ship205'] >= 1 ||
        			isset($_POST['ship206']) && $_POST['ship206'] >= 1 ||
        			isset($_POST['ship207']) && $_POST['ship207'] >= 1 ||
        			($_POST['ship210'] ?? 0) >= 1 ||
        			isset($_POST['ship211']) && $_POST['ship211'] >= 1 ||
        			($_POST['ship213'] ?? 0) >= 1 ||
        			($_POST['ship214'] ?? 0) >= 1 ||
        			isset($_POST['ship215']) && $_POST['ship215'] >= 1 ||
        			($_POST['ship216'] ?? 0) >= 1) {
        			if (!$YourPlanet) {
        				$missiontype[1] = $lang['type_mission'][1];
        				$missiontype[5] = $lang['type_mission'][5];
        			}
        			$missiontype[3] = $lang['type_mission'][3];
        		}


        	} elseif (($_POST['ship209'] ?? 0) >= 1 || ($_POST['ship208'] ?? 0) >= 1) {
        		$missiontype[3] = $lang['type_mission'][3];
        	}
        	if ($YourPlanet)
        		$missiontype[4] = $lang['type_mission'][4];

        	if ( $_POST['planettype'] == 3 &&
        		(($_POST['ship214'] ?? 0)         ||
        		 ($_POST['ship213'] ?? 0))        &&
        		 !$YourPlanet              &&
        		 $UsedPlanet) {
        		$missiontype[2] = $lang['type_mission'][2];
        	}
        	if ( $_POST['planettype'] == 3 &&
               (($_POST['ship214'] ?? 0) >= 1 || ($_POST['ship216'] ?? 0) >= 1) &&
               !$YourPlanet            &&
               $UsedPlanet) {
               $missiontype[9] = $lang['type_mission'][9];
           }

        	$encodedFleet = $_POST['usedfleet'] ?? '';
        	$fleetarray = is_string($encodedFleet)
                ? \Xmke\Xnova\Common\JsonArray::decode($encodedFleet)
                : [];
        	foreach ($fleetarray as $ship => $count) {
                if (!in_array($ship, $reslist['fleet'], true) || !isset($resource[$ship]) || !is_numeric($count) || $count <= 0) {
                    header('Location: index.php?page=fleet');
                    exit;
                }
            }
            $mission       = $_POST['target_mission'] ?? 0;
        	$SpeedFactor   = Navigation::speedFactor();
        	$AllFleetSpeed = Navigation::fleetSpeeds($fleetarray, $user);
        	$GenFleetSpeed = $_POST['speed'];
        	if (empty($AllFleetSpeed)) {
        		header('Location: index.php?page=fleet');
        		exit;
        	}
        	$MaxFleetSpeed = min($AllFleetSpeed);

        	$distance      = Navigation::distance( $_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet'] );
        	$duration      = Navigation::duration( $GenFleetSpeed, $MaxFleetSpeed, $distance, $SpeedFactor );
        	$consumption   = Navigation::consumption($fleetarray, $SpeedFactor, $duration, $distance, $user);

        	$missions = [];
        	foreach ($missiontype as $a => $b) {
        		$missions[] = ['index' => count($missions), 'value' => $a, 'label' => $b, 'checked' => $mission == $a];
        	}

        	$TableTitle = '';
        	if       ($_POST['thisplanettype'] == 1) {
        		$TableTitle = $_POST['thisgalaxy'] .":". $_POST['thissystem'] .":". $_POST['thisplanet'] ." - ". $lang['fl_planet'];
        	} elseif ($_POST['thisplanettype'] == 3) {
        		$TableTitle = $_POST['thisgalaxy'] .":". $_POST['thissystem'] .":". $_POST['thisplanet'] ." - ". $lang['fl_moon'];
        	}

        	$ships = [];
        	foreach ($fleetarray as $Ship => $Count) {
        		$ships[] = [
        			'id' => $Ship,
        			'count' => $Count,
        			'capacity' => $pricelist[$Ship]['capacity'],
        			'consumption' => Navigation::shipConsumption($Ship, $user),
        			'speed' => Navigation::shipSpeed($Ship, $user),
        		];
        	}

        	$stay = false;
        	if ($planet == 16) {
        		$stay = ['field' => 'expeditiontime', 'hours' => [1, 2]];
        	} elseif (isset($missiontype[5]) && $missiontype[5] != '') {
        		$stay = ['field' => 'holdingtime', 'hours' => [0, 1, 2, 4, 8, 16, 32]];
        	}

        	$page = Template::render('fleet_mission', array_replace($lang, [
        		'metal' => floor($planetrow["metal"]),
        		'crystal' => floor($planetrow["crystal"]),
        		'deuterium' => floor($planetrow["deuterium"]),
        		'consumption' => $consumption,
        		'distance' => $distance,
        		'this_galaxy' => $_POST["thisgalaxy"],
        		'this_system' => $_POST["thissystem"],
        		'this_planet' => $_POST["thisplanet"],
        		'galaxy' => $_POST["galaxy"],
        		'system' => $_POST["system"],
        		'planet' => $_POST["planet"],
        		'this_planet_type' => $_POST["thisplanettype"] ?? '',
        		'planet_type' => $_POST["planettype"],
        		'speed' => $_POST['speed'],
        		// Read by scripts/fleets.js to compute the cargo left (maxResource, calculateTransportCapacity).
        		'speed_factor' => $SpeedFactor,
        		'used_fleet' => $_POST["usedfleet"] ?? '',
        		'ships' => $ships,
        		'title' => $TableTitle,
        		'expedition' => $missiontype !== [] && $planet == 16,
        		'expedition_label' => $lang['type_mission'][15],
        		'missions' => $missions,
        		'stay' => $stay,
        		'insurance' => $planet != MAX_PLANET_IN_SYSTEM + 1 && \Xmke\Xnova\Game\Features::enabled('insurance')
        			? self::insurance($user, $fleetarray, (int) ($destination['id_owner'] ?? 0))
        			: false,
        		'commanders' => \Xmke\Xnova\Game\Features::enabled('commanders') ? self::commanders((int) $user['id']) : false,
        	]));

        	Page::display($page, $lang['fl_title']);

        // Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation)
        // Created by Perberos. All rights reversed (C) 2006
    }

    /** Choice of the commander leading the fleet (idle commanders only). */
    private static function commanders(int $userId): array|false
    {
        global $lang;

        Language::load('commanders');
        FleetCommanders::refresh($userId);
        $idle = FleetCommanders::idle($userId);
        if ($idle === []) {
            return false;
        }
        $list = [];
        foreach ($idle as $commander) {
            $bonus = FleetCommanders::bonus($commander);
            $list[] = [
                'id' => (int) $commander['id'],
                'name' => $commander['name'],
                'details' => sprintf(
                    $lang['cmd_option'],
                    FleetCommanders::level((int) $commander['xp']),
                    round($bonus['attack'] * 100), round($bonus['speed'] * 100), round($bonus['fuel'] * 100)
                ),
            ];
        }
        return ['list' => $list] + $lang;
    }

    /** Insurance offer of the fleet (premium quoted for this target, charged at departure). */
    private static function insurance(array $user, array $fleet, int $targetOwner): array
    {
        global $lang;

        Language::load('insurance');
        $quote = FleetInsurance::quote((int) $user['id'], $fleet, $targetOwner, time());
        $premium = $quote['premium'];
        return [
            'ins_title' => $lang['ins_title'],
            'subscribe' => sprintf($lang['ins_subscribe'], FleetInsurance::coverage()),
            'premium' => sprintf(
                $lang['ins_premium'],
                FleetInsurance::formatRate($quote['rate']),
                Format::number($premium['metal']), Format::number($premium['crystal']), Format::number($premium['deuterium'])
            ),
            'factors' => sprintf(
                $lang['ins_factors'],
                number_format($quote['history'], 2, ',', ''),
                number_format($quote['target'], 2, ',', '')
            ),
        ];
    }
}
