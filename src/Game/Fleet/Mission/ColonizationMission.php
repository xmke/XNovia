<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Score\ScoreChange;
use PDO;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Fleet\FleetArrival;

/**
 * Colonize a free planet slot.
 */
final class ColonizationMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $lang, $resource;

    	$iPlanetCount = Database::fetch('SELECT count(*) AS PlanetCount FROM {{table}} WHERE universe_id = {{universe}} AND `id_owner` = ? AND `planet_type` = \'1\'', 'planets', [$FleetRow['fleet_owner']]);
    	if ($FleetRow['fleet_mess'] == 0) {
    		// Check whether the fleet is on its outbound leg.
    		$iGalaxyPlace = Database::fetch('SELECT count(*) FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'galaxy', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
    		$TargetAdress = sprintf ($lang['sys_adress_planet'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);
    		if ($iGalaxyPlace[0] == 0) {
    			// The planet slot is still available.
    			//@todo $user ici ?!
    			if ($iPlanetCount[0] >= MAX_PLAYER_PLANETS) {
    				$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_maxcolo'] . MAX_PLAYER_PLANETS . $lang['sys_colo_planet'];
    				Mailbox::send( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_start_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
    				Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    			} else {
    				$NewOwnerPlanet = PlanetFactory::createPlanet($FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_owner'], $lang['sys_colo_defaultname'], false);
    				if ( $NewOwnerPlanet == true ) {
    					$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_allisok'];
    					Mailbox::send( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_start_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
    					// Remove one colony ship (208) from the fleet
    					(new ScoreChange())->units(208, -1)->apply((int) $FleetRow['fleet_owner']);
    					if ($FleetRow['fleet_amount'] == 1) {
    						Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow["fleet_id"]]);
    					} else {
    						$CurrentFleet = explode(";", $FleetRow['fleet_array']);
    						$NewFleet     = "";
    						foreach ($CurrentFleet as $Item => $Group) {
    							if ($Group != '') {
    								$Class = explode (",", $Group);
    								if ($Class[0] == 208) {
    									if ($Class[1] > 1) {
    										$NewFleet  .= $Class[0].",".((int) $Class[1] - 1).";";
    									}
    								} else {
    									if ($Class[1] <> 0) {
    									$NewFleet  .= $Class[0].",".$Class[1].";";
    									}
    								}
    							}
    						}
    						$QryUpdateFleet  = "UPDATE {{table}} SET ";
    						$QryUpdateFleet .= "`fleet_array` = ?, ";
    						$QryUpdateFleet .= "`fleet_amount` = `fleet_amount` - 1, ";
    						$QryUpdateFleet .= "`fleet_mess` = '1' ";
    						$QryUpdateFleet .= "WHERE universe_id = {{universe}} AND `fleet_id` = ?;";
    						Database::query($QryUpdateFleet, 'fleets', [$NewFleet, $FleetRow["fleet_id"]]);
    					}
    				} else {
    					$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_badpos'];
    					Mailbox::send( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_start_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
    					Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    				}
    			}
    		} else {
    			// Another player claimed the slot first.
    			$TheMessage = $lang['sys_colo_arrival'] . $TargetAdress . $lang['sys_colo_notfree'];
    			Mailbox::send( $FleetRow['fleet_owner'], 1, $FleetRow['fleet_end_time'], 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'], $TheMessage);
    			// Update the fleet so it returns home.
    			Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);

    		}
    	} else {
    		if ($FleetRow['fleet_end_time'] <= time()) {
    		// Fleet return
    		FleetArrival::restore( $FleetRow, true );
    		Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	}
    }
}
