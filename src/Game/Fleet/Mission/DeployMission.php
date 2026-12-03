<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use PDO;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Fleet\FleetArrival;

/**
 * Station the fleet on one of the owner's planets.
 */
final class DeployMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $lang, $resource;

    	if ($FleetRow['fleet_mess'] == 0) {
    		if ($FleetRow['fleet_start_time'] <= time()) {
    			$QryGetTargetPlanet   = "SELECT id_owner FROM {{table}} ";
    			$QryGetTargetPlanet  .= "WHERE universe_id = {{universe}} AND ";
    			$QryGetTargetPlanet  .= "`galaxy` = ? AND ";
    			$QryGetTargetPlanet  .= "`system` = ? AND ";
    			$QryGetTargetPlanet  .= "`planet` = ? AND ";
    			$QryGetTargetPlanet  .= "`planet_type` = ?;";
    			$TargetPlanet         = Database::fetch($QryGetTargetPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);
    			$TargetUserID         = $TargetPlanet['id_owner'];

    			$TargetAdress         = sprintf ($lang['sys_adress_planet'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);
    			$TargetAddedGoods     = sprintf ($lang['sys_stay_mess_goods'],
    												$lang['Metal'], Format::number($FleetRow['fleet_resource_metal']),
    												$lang['Crystal'], Format::number($FleetRow['fleet_resource_crystal']),
    												$lang['Deuterium'], Format::number($FleetRow['fleet_resource_deuterium']));

    			$TargetMessage        = \Xmke\Xnova\View\Template::render('deploy_message', [
    				'start' => $lang['sys_stay_mess_start'], 'end' => $lang['sys_stay_mess_end'], 'address' => $TargetAdress, 'goods' => $TargetAddedGoods,
    				'galaxy' => $FleetRow['fleet_end_galaxy'], 'system' => $FleetRow['fleet_end_system'],
    			]);

    			Mailbox::send( $TargetUserID, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_qg'], $lang['sys_stay_mess_stay'], $TargetMessage);
    			FleetArrival::restore( $FleetRow, false );
    			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	} else {
    		if ($FleetRow['fleet_end_time'] <= time()) {
    			$TargetAdress         = sprintf ($lang['sys_adress_planet'], $FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet']);
    			$TargetAddedGoods     = sprintf ($lang['sys_stay_mess_goods'],
    												$lang['Metal'], Format::number($FleetRow['fleet_resource_metal']),
    												$lang['Crystal'], Format::number($FleetRow['fleet_resource_crystal']),
    												$lang['Deuterium'], Format::number($FleetRow['fleet_resource_deuterium']));

    			$TargetMessage        = \Xmke\Xnova\View\Template::render('deploy_message', [
    				'start' => $lang['sys_stay_mess_back'], 'end' => $lang['sys_stay_mess_bend'], 'address' => $TargetAdress, 'goods' => $TargetAddedGoods,
    				'galaxy' => $FleetRow['fleet_start_galaxy'], 'system' => $FleetRow['fleet_start_system'],
    			]);

    			Mailbox::send( $FleetRow['fleet_owner'], '', $FleetRow['fleet_end_time'], 5, $lang['sys_mess_qg'], $lang['sys_mess_fleetback'], $TargetMessage);
    			FleetArrival::restore( $FleetRow, true );
    			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	}
    }
}
