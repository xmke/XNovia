<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use PDO;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Links;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Fleet\FleetArrival;

/**
 * Collect a debris field.
 */
final class RecyclingMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $pricelist, $lang;

    	if ($FleetRow["fleet_mess"] == "0") {
    		if ($FleetRow['fleet_start_time'] <= time()) {
    			$QrySelectGalaxy  = "SELECT metal, crystal FROM {{table}} ";
    			$QrySelectGalaxy .= "WHERE universe_id = {{universe}} AND ";
    			$QrySelectGalaxy .= "`galaxy` = ? AND ";
    			$QrySelectGalaxy .= "`system` = ? AND ";
    			$QrySelectGalaxy .= "`planet` = ? ";
    			$QrySelectGalaxy .= "LIMIT 1;";
    			$TargetGalaxy     = Database::fetch($QrySelectGalaxy, 'galaxy', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

    			$FleetRecord         = explode(";", $FleetRow['fleet_array']);
    			$RecyclerCapacity    = 0;
    			$OtherFleetCapacity  = 0;
    			foreach ($FleetRecord as $Item => $Group) {
    				if ($Group != '') {
    					$Class        = explode (",", $Group);
    					if ($Class[0] == 209) {
    						$RecyclerCapacity   += $pricelist[$Class[0]]["capacity"] * $Class[1];
    					} else {
    						$OtherFleetCapacity += $pricelist[$Class[0]]["capacity"] * $Class[1];
    					}
    				}
    			}

    			$IncomingFleetGoods = $FleetRow["fleet_resource_metal"] + $FleetRow["fleet_resource_crystal"] + $FleetRow["fleet_resource_deuterium"];
    			if ($IncomingFleetGoods > $OtherFleetCapacity) {
    				$RecyclerCapacity -= ($IncomingFleetGoods - $OtherFleetCapacity);
    			}

    			if (($TargetGalaxy["metal"] + $TargetGalaxy["crystal"]) <= $RecyclerCapacity) {
    				$RecycledGoods["metal"]   = $TargetGalaxy["metal"];
    				$RecycledGoods["crystal"] = $TargetGalaxy["crystal"];
    			} else {
    				if (($TargetGalaxy["metal"]   > $RecyclerCapacity / 2) AND
    					($TargetGalaxy["crystal"] > $RecyclerCapacity / 2)) {
    					$RecycledGoods["metal"]   = $RecyclerCapacity / 2;
    					$RecycledGoods["crystal"] = $RecyclerCapacity / 2;
    				} else {
    					if ($TargetGalaxy["metal"] > $TargetGalaxy["crystal"]) {
    						$RecycledGoods["crystal"] = $TargetGalaxy["crystal"];
    						if ($TargetGalaxy["metal"] > ($RecyclerCapacity - $RecycledGoods["crystal"])) {
    							$RecycledGoods["metal"] = $RecyclerCapacity - $RecycledGoods["crystal"];
    						} else {
    							$RecycledGoods["metal"] = $TargetGalaxy["metal"];
    						}
    					} else {
    						$RecycledGoods["metal"] = $TargetGalaxy["metal"];
    						if ($TargetGalaxy["crystal"] > ($RecyclerCapacity - $RecycledGoods["metal"])) {
    							$RecycledGoods["crystal"] = $RecyclerCapacity - $RecycledGoods["metal"];
    						} else {
    							$RecycledGoods["crystal"] = $TargetGalaxy["crystal"];
    						}
    					}
    				}
    			}
    			$NewCargo['Metal']     = $FleetRow["fleet_resource_metal"]   + $RecycledGoods["metal"];
    			$NewCargo['Crystal']   = $FleetRow["fleet_resource_crystal"] + $RecycledGoods["crystal"];
    			$NewCargo['Deuterium'] = $FleetRow["fleet_resource_deuterium"];

    			$QryUpdateGalaxy  = "UPDATE {{table}} SET ";
    			$QryUpdateGalaxy .= "`metal` = GREATEST(`metal` - ?, 0), ";
    			$QryUpdateGalaxy .= "`crystal` = GREATEST(`crystal` - ?, 0) ";
    			$QryUpdateGalaxy .= "WHERE universe_id = {{universe}} AND ";
    			$QryUpdateGalaxy .= "`galaxy` = ? AND ";
    			$QryUpdateGalaxy .= "`system` = ? AND ";
    			$QryUpdateGalaxy .= "`planet` = ? ";
    			$QryUpdateGalaxy .= "LIMIT 1;";
    			Database::query($QryUpdateGalaxy, 'galaxy', [$RecycledGoods["metal"], $RecycledGoods["crystal"], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

    			$Message = sprintf($lang['sys_recy_gotten'], Format::number($RecycledGoods["metal"]), $lang['Metal'], Format::number($RecycledGoods["crystal"]), $lang['Crystal']);
    			Mailbox::send( $FleetRow['fleet_owner'], '', $FleetRow['fleet_start_time'], 4, $lang['sys_mess_spy_control'], $lang['sys_recy_report'], $Message);
    			Database::query('UPDATE {{table}} SET `mnl_exploit` = `mnl_exploit` + \'1\' WHERE universe_id = {{universe}} AND `id` = ?', 'users', [$FleetRow['fleet_owner']]);

    			$QryUpdateFleet  = "UPDATE {{table}} SET ";
                $QryUpdateFleet .= "`fleet_resource_metal` = ?, ";
    			$QryUpdateFleet .= "`fleet_resource_crystal` = ?, ";
    			$QryUpdateFleet .= "`fleet_resource_deuterium` = ?, ";
    			$QryUpdateFleet .= "`fleet_mess` = '1' ";
                $QryUpdateFleet .= "WHERE universe_id = {{universe}} AND ";
    			$QryUpdateFleet .= "`fleet_id` = ? ";
                $QryUpdateFleet .= "LIMIT 1;";
    			Database::query($QryUpdateFleet, 'fleets', [$NewCargo['Metal'], $NewCargo['Crystal'], $NewCargo['Deuterium'], $FleetRow['fleet_id']]);
    		}
    	} else {
    		if ($FleetRow['fleet_end_time'] <= time()) {
    			// Fleet return message
    			$Message         = sprintf( $lang['sys_tran_mess_owner'],
    						$lang['Debris'] ?? '', Links::fleetTarget($FleetRow, ''),
    						Format::number($FleetRow['fleet_resource_metal']), $lang['Metal'],
    						Format::number($FleetRow['fleet_resource_crystal']), $lang['Crystal'],
    						Format::number($FleetRow['fleet_resource_deuterium']), $lang['Deuterium'] );
    			Mailbox::send( $FleetRow['fleet_owner'], '', $FleetRow['fleet_end_time'], 4, $lang['sys_mess_spy_control'], $lang['sys_mess_fleetback'], $Message);

    			FleetArrival::restore( $FleetRow, true );
    			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	}
    }
}
