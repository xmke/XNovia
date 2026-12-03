<?php

// Page code moved from fleet_destination.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\PlayerPlanets;

final class FleetDestinationController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;

        Language::load('fleet');
        	$user = Player::withTechnology($user);
        	$speed = array(10 => 100,
        		9 => 90,
        		8 => 80,
        		7 => 70,
        		6 => 60,
        		5 => 50,
        		4 => 40,
        		3 => 30,
        		2 => 20,
        		1 => 10,
        		);

        	$g = $_POST['galaxy'] ?? 0;
        	$s = $_POST['system'] ?? 0;
        	$p = $_POST['planet'] ?? 0;
        	$t = $_POST['planet_type'] ?? 0;

        	if (!$g) {
        		$g = $planetrow['galaxy'];
        	}
        	if (!$s) {
        		$s = $planetrow['system'];
        	}
        	if (!$p) {
        		$p = $planetrow['planet'];
        	}
        	if (!$t) {
        		$t = $planetrow['planet_type'];
        	}

        	// Check that all requested units are available.
        	$notEnough = false;
        	$ships = [];
        	$speedalls = [];

        	$fleet = array('fleetlist' => '', 'amount' => 0);
        	foreach ($reslist['fleet'] as $n => $i) {
        		if ($i > 200 && $i < 300 && $i != 212 && ($_POST["ship$i"] ?? 0) > 0) {
        			if ($_POST["ship$i"] > ($planetrow[$resource[$i] ?? ''] ?? 0)) {
        				$notEnough = true;
        				$speedalls[$i]             = Navigation::shipSpeed($i, $user );
        			} else {
        				$fleet['fleetarray'][$i]   = $_POST["ship$i"];
        				// Ship counts by type.
        				$fleet['fleetlist']       .= $i . "," . $_POST["ship$i"] . ";";
        				// Total number of ships
        				$fleet['amount']          += $_POST["ship$i"];
        				$ships[] = [
        					'id' => $i,
        					'consumption' => Navigation::shipConsumption($i, $user),
        					'speed' => Navigation::shipSpeed($i, $user),
        					'capacity' => $pricelist[$i]['capacity'],
        					'count' => $_POST["ship$i"],
        				];
        				$speedalls[$i]             = Navigation::shipSpeed($i, $user );
        			}
        		}
        	}

        	if (!$fleet['fleetlist']) {
        		Page::message($lang['fl_unselectall'], $lang['fl_error']);
        	} else {
        		$speedallsmin = min($speedalls);
        	}
        	$target_mission = isset($_POST['target_mission']) ? intval($_POST['target_mission']) : 0;

        	// Galaxy shortcuts, two per row.
        	$shortcuts = [];
        	foreach (explode("\r\n", (string) $user['fleet_shortcut']) as $b) {
        		if ($b != "") {
        			$c = explode(',', $b);
        			$shortcuts[] = [
        				'name' => $c[0],
        				'galaxy' => (int) ($c[1] ?? 0),
        				'system' => (int) ($c[2] ?? 0),
        				'planet' => (int) ($c[3] ?? 0),
        				'type' => (int) ($c[4] ?? 0),
        				// (P)lanet, (D)ebris, Moon (L).
        				'label' => $lang['fl_shrtcup' . ($c[4] ?? '')] ?? '',
        			];
        		}
        	}

        	// Shortcuts to the player's other colonies, two per row.
        	$colonies = [];
        	$planets = PlayerPlanets::sorted($user);
        	foreach ($planets as $row) {
        		if ($planetrow['galaxy'] == $row['galaxy'] && $planetrow['system'] == $row['system']
        			&& $planetrow['planet'] == $row['planet'] && $planetrow['planet_type'] == $row['planet_type']) {
        			continue;
        		}
        		$colonies[] = [
        			'name' => $row['name'] . ($row['planet_type'] == 3 ? " " . $lang['fl_shrtcup3'] : ''),
        			'galaxy' => $row['galaxy'],
        			'system' => $row['system'],
        			'planet' => $row['planet'],
        			'type' => $row['planet_type'],
        		];
        	}
        	$pairs = static fn (array $cells): array => array_map(
        		static fn (array $pair): array => ['cells' => $pair, 'pad' => count($pair) === 1],
        		array_chunk($cells, 2)
        	);

        	$speeds = [];
        	foreach ($speed as $a => $b) {
        		$speeds[] = ['value' => $a, 'percent' => $b];
        	}

        	$page = Template::render('fleet_destination', array_replace($lang, [
        		'not_enough' => $notEnough,
        		'ships' => $ships,
        		'speed_min' => $speedallsmin,
        		'used_fleet' => \Xmke\Xnova\Common\JsonArray::encode($fleet['fleetarray']),
        		'this_galaxy' => $planetrow['galaxy'],
        		'this_system' => $planetrow['system'],
        		'this_planet' => $planetrow['planet'],
        		'this_planet_type' => $planetrow['planet_type'],
        		'galaxy_end' => intval($_POST['galaxy'] ?? 0),
        		'system_end' => intval($_POST['system'] ?? 0),
        		'planet_end' => intval($_POST['planet'] ?? 0),
        		'speed_factor' => Navigation::speedFactor(),
        		'metal' => floor($planetrow['metal']),
        		'crystal' => floor($planetrow['crystal']),
        		'deuterium' => floor($planetrow['deuterium']),
        		'galaxy' => $g,
        		'system' => $s,
        		'planet' => $p,
        		'type_planet' => $t == 1,
        		'type_debris' => $t == 2,
        		'type_moon' => $t == 3,
        		'speeds' => $speeds,
        		'has_shortcuts' => (bool) $user['fleet_shortcut'],
        		'shortcuts' => $pairs($shortcuts),
        		'has_colonies' => count($planets) > 1,
        		'colonies' => $pairs($colonies),
        		'target_mission' => $target_mission,
        	]));

        	Page::display($page, $lang['fl_title']);

        // Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation
        // Created by Perberos. All rights reversed (C) 2006
    }
}
