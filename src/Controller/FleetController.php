<?php

// Page code moved from fleet.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Fleet\Navigation;

final class FleetController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;

        $user = Player::withTechnology($user);
            $fleets = Database::query(
                'SELECT fleet_id, fleet_mission, fleet_amount, fleet_array, fleet_start_time, fleet_end_time,
                fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_end_galaxy,
                fleet_end_system, fleet_end_planet, fleet_mess
         FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = ?',
                'fleets', [$user['id']]
            )->fetchAll(PDO::FETCH_ASSOC);
            $MaxFlyingFleets = count($fleets);

            //Count active expeditions and determine the expedition limit.
            $MaxExpedition      = $user[$resource[124]];
            if ($MaxExpedition >= 1) {
                $activeExpeditions = 0;
                foreach ($fleets as $assignedFleet) {
                    if ($assignedFleet['fleet_mission'] == 15) {
                        $activeExpeditions++;
                    }
                }
        		$maxConcurrentExpeditions = 1 + floor( $MaxExpedition / 3 );
            }else{
        		$MaxExpedition = 0;
        		$activeExpeditions = 0;
        		$maxConcurrentExpeditions = 0;
        	}

        	$maxFleetSlots         = 1 + $user[$resource[108]];

        	PlanetFields::refresh($planetrow);

        	Language::load('fleet');
        	Language::load('insurance');
        	$insured = \Xmke\Xnova\Game\Fleet\FleetInsurance::forFleets((int) $user['id']);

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
        		11 => $lang['type_mission'][11],
        		15 => $lang['type_mission'][15]
        	);

        	// Read the parameters supplied by the galaxy view.
        	$galaxy         = isset($_GET['galaxy']) ? intval($_GET['galaxy']) : $planetrow['galaxy'];
        	$system         = isset($_GET['system']) ? intval($_GET['system']) : $planetrow['system'];
        	$planet         = isset($_GET['planet']) ? intval($_GET['planet']) : $planetrow['planet'];
        	$planettype     = isset($_GET['planettype']) ? intval($_GET['planettype']) : $planetrow['planet_type'];
        	$target_mission = isset($_GET['target_mission']) ? intval($_GET['target_mission']) : 0; //@todo check if OK

        	// Handle the current player's fleets.
        	$rows = [];
        	foreach ($fleets as $f) {
        		// Fleet details (title of the ship count)
        		$details = '';
        		$e = 0;
        		foreach (explode(";", $f['fleet_array']) as $b) {
        			if ($b != '') {
        				$e++;
        				$a = explode(",", $b);
        				$details .= $lang['tech'][$a[0]] . ":" . $a[1] . "\n";
        				if ($e > 1) {
        					$details .= "\t";
        				}
        			}
        		}
        		$rows[] = [
        			'index' => count($rows) + 1,
        			'mission' => $missiontype[$f['fleet_mission']] ?? '',
        			'insured' => isset($insured[(int) $f['fleet_id']]),
        			'returning' => ($f['fleet_start_time'] + 1) == $f['fleet_end_time'],
        			'ships' => $details,
        			'amount' => Format::number($f['fleet_amount']),
        			'start' => $f['fleet_start_galaxy'] . ":" . $f['fleet_start_system'] . ":" . $f['fleet_start_planet'],
        			'start_time' => gmdate("d. M Y H:i:s", $f['fleet_start_time']),
        			'end' => $f['fleet_end_galaxy'] . ":" . $f['fleet_end_system'] . ":" . $f['fleet_end_planet'],
        			'end_time' => gmdate("d. M Y H:i:s", $f['fleet_end_time']),
        			'back_in' => Format::duration(floor($f['fleet_end_time'] + 1 - time())),
        			'orders' => $f['fleet_mess'] == 0 ? ['id' => (int) $f['fleet_id'], 'attack' => $f['fleet_mission'] == 1] : false,
        		];
        	}

        	if (!$planetrow) {
        		Page::message($lang['fl_noplanetrow'], $lang['fl_error']);
        	}

        	$ships = [];
        	foreach ($reslist['fleet'] as $i) {
        		if ($planetrow[$resource[$i]] > 0) {
        			$ships[] = [
        				'id' => $i,
        				'name' => $lang['tech'][$i],
        				'speed' => Navigation::shipSpeed($i, $user),
        				'count' => Format::number($planetrow[$resource[$i]]),
        				'max' => $planetrow[$resource[$i]],
        				'consumption' => Navigation::shipConsumption($i, $user),
        				'capacity' => $pricelist[$i]['capacity'],
        				// Solar satellites cannot fly
        				'satellite' => $i == 212,
        			];
        		}
        	}

        	$page = Template::render('fleet', array_replace($lang, [
        		'flying' => $MaxFlyingFleets,
        		'slots' => $maxFleetSlots,
        		'expeditions' => $activeExpeditions,
        		'expeditions_max' => $maxConcurrentExpeditions,
        		'fleets' => $rows,
        		'no_slot' => $maxFleetSlots == $MaxFlyingFleets,
        		'ships' => $ships,
        		// Every ship type is listed, even without ships on the planet.
        		'have_ships' => $reslist['fleet'] !== [],
        		'slot_free' => $maxFleetSlots > $MaxFlyingFleets,
        		'galaxy' => $galaxy,
        		'system' => $system,
        		'planet' => $planet,
        		'planet_type' => $planettype,
        		'mission' => $target_mission,
        	]));

        	Page::display($page, $lang['fl_title']);

        // Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation
        // Created by Perberos. All rights reversed (C) 2006
    }
}
