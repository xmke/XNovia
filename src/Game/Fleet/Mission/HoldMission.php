<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use PDO;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Links;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Fleet\FleetArrival;

/**
 * Hold position at an allied planet.
 */
final class HoldMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $lang;

    	$QryStartPlanet   = "SELECT name, id_owner FROM {{table}} ";
    	$QryStartPlanet  .= "WHERE universe_id = {{universe}} AND ";
    	$QryStartPlanet  .= "`galaxy` = ? AND ";
    	$QryStartPlanet  .= "`system` = ? AND ";
    	$QryStartPlanet  .= "`planet` = ?;";
    	$StartPlanet      = Database::fetch($QryStartPlanet, 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet']]);
    	$StartName        = Html::escape($StartPlanet['name']);
    	$StartOwner       = $StartPlanet['id_owner'];

    	$QryTargetPlanet  = "SELECT name, id_owner FROM {{table}} ";
    	$QryTargetPlanet .= "WHERE universe_id = {{universe}} AND ";
    	$QryTargetPlanet .= "`galaxy` = ? AND ";
    	$QryTargetPlanet .= "`system` = ? AND ";
    	$QryTargetPlanet .= "`planet` = ?;";
    	$TargetPlanet     = Database::fetch($QryTargetPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
    	$TargetName       = Html::escape($TargetPlanet['name']);
    	$TargetOwner      = $TargetPlanet['id_owner'];

    	if ($FleetRow['fleet_mess'] == 0) {
    		if ($FleetRow['fleet_start_time'] <= time()) {

    			$Message         = sprintf( $lang['sys_tran_mess_owner'],
    									$TargetName, Links::fleetTarget($FleetRow, ''),
    									$FleetRow['fleet_resource_metal'], $lang['Metal'],
    									$FleetRow['fleet_resource_crystal'], $lang['Crystal'],
    									$FleetRow['fleet_resource_deuterium'], $lang['Deuterium'] );

    			Mailbox::send( $StartOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], $Message);

    			$Message         = sprintf( $lang['sys_tran_mess_user'],
    									$StartName, Links::fleetStart($FleetRow, ''),
    									$TargetName, Links::fleetTarget($FleetRow, ''),
    									$FleetRow['fleet_resource_metal'], $lang['Metal'],
    									$FleetRow['fleet_resource_crystal'], $lang['Crystal'],
    									$FleetRow['fleet_resource_deuterium'], $lang['Deuterium'] );
    			Mailbox::send( $TargetOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], $Message);
                Database::query('UPDATE {{table}} SET fleet_mess = 2 WHERE universe_id = {{universe}} AND fleet_id = ?', 'fleets', [$FleetRow['fleet_id']]);
    		}
    	} else {
    		if ($FleetRow['fleet_end_time'] < time()) {
    			$Message         = sprintf ($lang['sys_tran_mess_back'],
    									$StartName, Links::fleetStart($FleetRow, ''));
    			Mailbox::send( $StartOwner, '', $FleetRow['fleet_end_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_fleetback'], $Message);
    			FleetArrival::restore( $FleetRow, true );
    			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	}
    }
}
