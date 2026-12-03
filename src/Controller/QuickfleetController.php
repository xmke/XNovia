<?php

// Page code moved from quickfleet.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;

final class QuickfleetController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist;

        Language::load('fleet');
        Csrf::requirePost();

            $Mode = (int) ($_POST['mode'] ?? 0);
            $Galaxy = (int) ($_POST['g'] ?? 0);
            $System = (int) ($_POST['s'] ?? 0);
            $Planet = (int) ($_POST['p'] ?? 0);
            $PlanetTypeId = (int) ($_POST['t'] ?? 0);
            if ($Mode !== 8 || $PlanetTypeId !== 2 || min($Galaxy, $System, $Planet) < 1
                || $Galaxy > MAX_GALAXY_IN_WORLD || $System > MAX_SYSTEM_IN_GALAXY || $Planet > MAX_PLANET_IN_SYSTEM) {
                header('Location: index.php?page=fleet');
                exit;
            }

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
        		$QrySelectGalaxy .= "WHERE universe_id = {{universe}} AND ";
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

            $ships = [];
            foreach ($FleetArray as $Ship => $Count) {
                $ships[] = ['name' => $lang['tech'][$Ship], 'count' => Format::number($Count)];
            }
            $page = Template::render('quickfleet', array_replace($lang, [
                'mission' => $missiontype[$Mode],
                'distance' => $distance,
                'speed' => Format::number($RecyclerSpeed),
                'fuel' => Format::number($fuel),
                'from' => $planetrow['galaxy'] . ":" . $planetrow['system'] . ":" . $planetrow['planet'],
                'to' => $Galaxy . ":" . $System . ":" . $Planet,
                'start_time' => date("M D d H:i:s", ($duration + time())),
                'end_time' => date("M D d H:i:s", (($duration * 2) + time())),
                'ships' => $ships,
            ]));

        	Page::display( $page, "QuickFleet" );

        // Updated by Chlorel Jan 22 2008 (all code just hold the table and the idea)
        // Created by Perberos. All rights reversed (C) 2006
    }
}
