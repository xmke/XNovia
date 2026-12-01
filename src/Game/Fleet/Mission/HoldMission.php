<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Database;
use PDO;

/**
 * Hold position at an allied planet.
 */
final class HoldMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $lang;

    	$QryStartPlanet   = "SELECT name, id_owner FROM {{table}} ";
    	$QryStartPlanet  .= "WHERE ";
    	$QryStartPlanet  .= "`galaxy` = ? AND ";
    	$QryStartPlanet  .= "`system` = ? AND ";
    	$QryStartPlanet  .= "`planet` = ?;";
    	$StartPlanet      = Database::fetch($QryStartPlanet, 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet']]);
    	$StartName        = e($StartPlanet['name']);
    	$StartOwner       = $StartPlanet['id_owner'];

    	$QryTargetPlanet  = "SELECT name, id_owner FROM {{table}} ";
    	$QryTargetPlanet .= "WHERE ";
    	$QryTargetPlanet .= "`galaxy` = ? AND ";
    	$QryTargetPlanet .= "`system` = ? AND ";
    	$QryTargetPlanet .= "`planet` = ?;";
    	$TargetPlanet     = Database::fetch($QryTargetPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
    	$TargetName       = e($TargetPlanet['name']);
    	$TargetOwner      = $TargetPlanet['id_owner'];

    	if ($FleetRow['fleet_mess'] == 0) {
    		if ($FleetRow['fleet_start_time'] <= time()) {

    			$Message         = sprintf( $lang['sys_tran_mess_owner'],
    									$TargetName, GetTargetAddressLink($FleetRow, ''),
    									$FleetRow['fleet_resource_metal'], $lang['Metal'],
    									$FleetRow['fleet_resource_crystal'], $lang['Crystal'],
    									$FleetRow['fleet_resource_deuterium'], $lang['Deuterium'] );

    			SendSimpleMessage ( $StartOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], $Message);

    			$Message         = sprintf( $lang['sys_tran_mess_user'],
    									$StartName, GetStartAddressLink($FleetRow, ''),
    									$TargetName, GetTargetAddressLink($FleetRow, ''),
    									$FleetRow['fleet_resource_metal'], $lang['Metal'],
    									$FleetRow['fleet_resource_crystal'], $lang['Crystal'],
    									$FleetRow['fleet_resource_deuterium'], $lang['Deuterium'] );
    			SendSimpleMessage ( $TargetOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], $Message);
                Database::query('UPDATE {{table}} SET fleet_mess = 2 WHERE fleet_id = ?', 'fleets', [$FleetRow['fleet_id']]);
    		}
    	} else {
    		if ($FleetRow['fleet_end_time'] < time()) {
    			$Message         = sprintf ($lang['sys_tran_mess_back'],
    									$StartName, GetStartAddressLink($FleetRow, ''));
    			SendSimpleMessage ( $StartOwner, '', $FleetRow['fleet_end_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_fleetback'], $Message);
    			RestoreFleetToPlanet ( $FleetRow, true );
    			Database::query('DELETE FROM {{table}} WHERE fleet_id=?', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	}
    }
}
