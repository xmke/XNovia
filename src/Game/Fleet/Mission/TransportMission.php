<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use PDO;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Links;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Mailbox;

/**
 * Deliver the cargo to the target planet.
 */
final class TransportMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $lang;

    	$QryStartPlanet   = "SELECT name, id_owner FROM {{table}} ";
    	$QryStartPlanet  .= "WHERE universe_id = {{universe}} AND ";
    	$QryStartPlanet  .= "`galaxy` = ? AND ";
    	$QryStartPlanet  .= "`system` = ? AND ";
    	$QryStartPlanet  .= "`planet` = ? AND ";
    	$QryStartPlanet  .= "`planet_type` = ?;";
    	$StartPlanet      = Database::fetch($QryStartPlanet, 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_start_type']]);
    	$StartName        = Html::escape($StartPlanet['name']);
    	$StartOwner       = $StartPlanet['id_owner'];

    	$QryTargetPlanet  = "SELECT name, id_owner FROM {{table}} ";
    	$QryTargetPlanet .= "WHERE universe_id = {{universe}} AND ";
    	$QryTargetPlanet .= "`galaxy` = ? AND ";
    	$QryTargetPlanet .= "`system` = ? AND ";
    	$QryTargetPlanet .= "`planet` = ? AND ";
    	$QryTargetPlanet .= "`planet_type` = ?;";
    	$TargetPlanet     = Database::fetch($QryTargetPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);
    	$TargetName       = Html::escape($TargetPlanet['name']);
    	$TargetOwner      = $TargetPlanet['id_owner'];

    	if ($FleetRow['fleet_mess'] == 0) {
    		if ($FleetRow['fleet_start_time'] < time()) {
    			FleetArrival::storeGoods($FleetRow, false);
    			$Message         = sprintf( $lang['sys_tran_mess_owner'],
    									$TargetName, Links::fleetTarget($FleetRow, ''),
    									$FleetRow['fleet_resource_metal'], $lang['Metal'],
    									$FleetRow['fleet_resource_crystal'], $lang['Crystal'],
    									$FleetRow['fleet_resource_deuterium'], $lang['Deuterium'] );

    			Mailbox::send( $StartOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], $Message);
    			\Xmke\Xnova\Admin\MultiAccounts::recordTransfer((int) $StartOwner, (int) $TargetOwner, (float) $FleetRow['fleet_resource_metal'], (float) $FleetRow['fleet_resource_crystal'], (float) $FleetRow['fleet_resource_deuterium'], (int) $FleetRow['fleet_start_time']);
    			if ($TargetOwner <> $StartOwner) {
    				$Message         = sprintf( $lang['sys_tran_mess_user'],
    										$StartName, Links::fleetStart($FleetRow, ''),
    										$TargetName, Links::fleetTarget($FleetRow, ''),
    										$FleetRow['fleet_resource_metal'], $lang['Metal'],
    										$FleetRow['fleet_resource_crystal'], $lang['Crystal'],
    										$FleetRow['fleet_resource_deuterium'], $lang['Deuterium'] );
    				Mailbox::send( $TargetOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], $Message);
    			}

    			$QryUpdateFleet  = "UPDATE {{table}} SET ";
    			$QryUpdateFleet .= "`fleet_resource_metal` = '0' , ";
    			$QryUpdateFleet .= "`fleet_resource_crystal` = '0' , ";
    			$QryUpdateFleet .= "`fleet_resource_deuterium` = '0' , ";
    			$QryUpdateFleet .= "`fleet_mess` = '1' ";
    			$QryUpdateFleet .= "WHERE universe_id = {{universe}} AND `fleet_id` = ? ";
    			$QryUpdateFleet .= "LIMIT 1 ;";
    			Database::query($QryUpdateFleet, 'fleets', [$FleetRow['fleet_id']]);
    		}
    	} else {
    		if ($FleetRow['fleet_end_time'] < time()) {
    			$Message             = sprintf ($lang['sys_tran_mess_back'], $StartName, Links::fleetStart($FleetRow, ''));
    			Mailbox::send( $StartOwner, '', $FleetRow['fleet_end_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_fleetback'], $Message);
    			FleetArrival::restore( $FleetRow, true );
    			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	}
    }
}
