<?php

// Page code moved from fleetback.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;

final class FleetbackController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        Language::load('fleet');
            Csrf::requirePost();

        	$BoxTitle   = $lang['fl_error'];
        	$TxtColor   = "red";
        	$BoxMessage = $lang['fl_notback'];
        	if ( is_numeric($_POST['fleetid'] ?? null) ) {
        		$fleetid  = intval($_POST['fleetid']);

        		$FleetRow = Database::fetch('SELECT fleet_owner, fleet_mess, fleet_end_stay, fleet_start_time, start_time FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$fleetid]);
        		$i = 0;

        		if ($FleetRow !== null && $FleetRow['fleet_owner'] == $user['id']) {
        			if ($FleetRow['fleet_mess'] == 0) {
        				if ($FleetRow['fleet_end_stay'] != 0) {
        					// Compute the actual return time
        					if ($FleetRow['fleet_start_time'] < time()) {
        						// The fleet has yet to start holding at its destination.
        						// Calculate elapsed time since the fleet launched.
        						$CurrentFlyingTime = time() - $FleetRow['start_time'];
        					} else {
        						// The fleet is already holding at the target
        						// Calculate the duration of the outbound or return leg.
        						$CurrentFlyingTime = $FleetRow['fleet_start_time'] - $FleetRow['start_time'];
        					}
        				} else {
        					// Holding duration
        					// Calculate elapsed time since departure.
        					$CurrentFlyingTime = time() - $FleetRow['start_time'];
        				}
        				// Send the fleet back home
        				$ReturnFlyingTime  = $CurrentFlyingTime + time();

        				$QryUpdateFleet  = "UPDATE {{table}} SET ";
        				$QryUpdateFleet .= "`fleet_start_time` = ?, ";
        				$QryUpdateFleet .= "`fleet_end_stay` = '0', ";
        				$QryUpdateFleet .= "`fleet_end_time` = ?, ";
        				$QryUpdateFleet .= "`fleet_target_owner` = ?, ";
        				$QryUpdateFleet .= "`fleet_mess` = '1' ";
        				$QryUpdateFleet .= "WHERE universe_id = {{universe}} AND ";
        				$QryUpdateFleet .= "`fleet_id` = ?;";
        				Database::query($QryUpdateFleet, 'fleets', [(time() - 1), ($ReturnFlyingTime + 1), $user['id'], $fleetid]);

        				$BoxTitle   = $lang['fl_sback'];
        				$TxtColor   = "lime";
        				$BoxMessage = $lang['fl_isback'];
        			} elseif ($FleetRow['fleet_mess'] == 1) {
        				$BoxMessage = $lang['fl_notback'];
        			}
        		} else {
        			$BoxMessage = $lang['fl_onlyyours'];
        		}
        	}

        	Page::message("<font color=\"".$TxtColor."\">". $BoxMessage ."</font>", $BoxTitle);
        
    }
}
