<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Score\ScoreChange;
use PDO;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Fleet\FleetArrival;

/**
 * Explore the outer space (position 16).
 */
final class ExpeditionMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $lang, $resource, $pricelist;

    	$FleetOwner = $FleetRow['fleet_owner'];
    	$MessSender = $lang['sys_mess_qg'];
    	$MessTitle  = $lang['sys_expe_report'];

    	if ($FleetRow['fleet_mess'] == 0) {
    		// Fleet on its outbound leg
    		if ($FleetRow['fleet_end_stay'] < time()) {
    			// The fleet has just finished exploring
    			// Point value of each ship type
    			$FleetPointValues = array(
    				202 => 1.0,  // 'Small cargo'
    				203 => 1.5,  // 'Large cargo'
    				204 => 0.5,  // 'Light fighter'
    				205 => 1.5,  // 'Heavy fighter'
    				206 => 2.0,  // 'Cruiser'
    				207 => 2.5,  // 'Battleship'
    				208 => 0.5,  // 'Colony ship'
    				209 => 1.0,  // 'Recycler'
    				210 => 0.01, // 'Espionage probe'
    				211 => 3.0,  // 'Bomber'
    				212 => 0.0,  // 'Solar satellite'
    				213 => 3.5,  // 'Destroyer'
    				214 => 5.0,  // 'Death star'
    				215 => 3.2,  // 'Battlecruiser'
    			);

    			// Ratio of ships found for each ship type
    			$RatioGain = array (
    				202 => 0.1,     // 'Small cargo'
    				203 => 0.1,     // 'Large cargo'
    				204 => 0.1,     // 'Light fighter'
    				205 => 0.5,     // 'Heavy fighter'
    				206 => 0.25,    // 'Cruiser'
    				207 => 0.125,   // 'Battleship'
    				208 => 0.5,     // 'Colony ship'
    				209 => 0.1,     // 'Recycler'
    				210 => 0.1,     // 'Espionage probe'
    				211 => 0.0625,  // 'Bomber'
    				212 => 0.0,     // 'Solar satellite'
    				213 => 0.0625,  // 'Destroyer'
    				214 => 0.03125, // 'Death star'
    				215 => 0.0625,  // 'Battlecruiser'
    			);

    			$FleetStayDuration = ($FleetRow['fleet_end_stay'] - $FleetRow['fleet_start_time']) / 3600;

    			// Fleet content
    			$FleetShips = [];
    			$FleetCapacity = 0;
    			$FleetPoints = 0;
    			$farray = explode(";", $FleetRow['fleet_array']);
    			foreach ($farray as $Item => $Group) {
    				if ($Group != '') {
    					$Class = explode (",", $Group);
    					$ShipType = $Class[0];
    					$ShipCount = (int) $Class[1];

    					$FleetShips[$ShipType] = $ShipCount;

    					//Calculate the maximum resources that can be recovered.
    					$FleetCapacity += $pricelist[$ShipType]['capacity'] * $ShipCount;
    					// Calculate the fleet's total point value.
    					$FleetPoints   += ($ShipCount * $FleetPointValues[$ShipType]);
    				}
    			}

    			// Account for any cargo already on board.
    			$FleetUsedCapacity  = $FleetRow['fleet_resource_metal'] + $FleetRow['fleet_resource_crystal'] + $FleetRow['fleet_resource_deuterium'];
    			$FleetCapacity     -= $FleetUsedCapacity;

    			//Get the total number of ships.
    			$FleetCount = $FleetRow['fleet_amount'];

    			// Roll for the expedition outcome.
    			$RandomRoll = rand(0, 10);

    			$MessSender = $lang['sys_mess_qg']. "(".$RandomRoll.")";

    			if ($RandomRoll < 3) {
    				// The expedition fleet is lost.
    				$RandomRoll     += 1;
    				$LostAmount  = (($RandomRoll * 33) + 1) / 100;

    				// Notify the player of the loss.
    				if ($LostAmount >= 1) {
    					// Remove the fleet
    					Mailbox::send( $FleetOwner, '', $FleetRow['fleet_end_stay'], 15, $MessSender, $MessTitle, $lang['sys_expe_blackholl_2'] );
    					Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    					(new ScoreChange())->unitSet($FleetShips, -1)->apply((int) $FleetOwner);
    				} else {
    					$NewFleetArray = '';
    					$LostShips = [];
    					foreach ($FleetShips as $Ship => $Count) {
    						$LostShips[$Ship] = intval($Count * $LostAmount);
    						$NewFleetArray   .= $Ship.",". ($Count - $LostShips[$Ship]) .";";
    					}

    					$QryUpdateFleet  = "UPDATE {{table}} SET ";
    					$QryUpdateFleet .= "`fleet_array` = ?, ";
    					$QryUpdateFleet .= "`fleet_mess` = '1'  ";
    					$QryUpdateFleet .= "WHERE universe_id = {{universe}} AND ";
    					$QryUpdateFleet .= "`fleet_id` = ?;";
    					Database::query($QryUpdateFleet, 'fleets', [$NewFleetArray, $FleetRow["fleet_id"]]);
    					(new ScoreChange())->unitSet($LostShips, -1)->apply((int) $FleetOwner);
    					Mailbox::send( $FleetOwner, '', $FleetRow['fleet_end_stay'], 15, $MessSender, $MessTitle, $lang['sys_expe_blackholl_1'] );
    				}

    			} elseif ($RandomRoll == 3) {
    				// The expedition found nothing.
    				Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    				Mailbox::send( $FleetOwner, '', $FleetRow['fleet_end_stay'], 15, $MessSender, $MessTitle, $lang['sys_expe_nothing_1'] );
    			} elseif ($RandomRoll >= 4 && $RandomRoll < 7) {
    				// Gains de ressources
    				if ($FleetCapacity > 5000) {
    					$MinCapacity = $FleetCapacity - 5000;
    					$MaxCapacity = $FleetCapacity;
    					$FoundGoods  = rand((int) $MinCapacity, (int) $MaxCapacity);
    					$FoundMetal  = intval($FoundGoods / 2);
    					$FoundCrystal  = intval($FoundGoods / 4);
    					$FoundDeuterium  = intval($FoundGoods / 6);

    					$QryUpdateFleet  = "UPDATE {{table}} SET ";
    					$QryUpdateFleet .= "`fleet_resource_metal` = `fleet_resource_metal` + ?, ";
    					$QryUpdateFleet .= "`fleet_resource_crystal` = `fleet_resource_crystal` + ?, ";
    					$QryUpdateFleet .= "`fleet_resource_deuterium` = `fleet_resource_deuterium` + ?, ";
    					$QryUpdateFleet .= "`fleet_mess` = '1'  ";
    					$QryUpdateFleet .= "WHERE universe_id = {{universe}} AND ";
    					$QryUpdateFleet .= "`fleet_id` = ?;";
    					Database::query($QryUpdateFleet, 'fleets', [$FoundMetal, $FoundCrystal, $FoundDeuterium, $FleetRow["fleet_id"]]);
    					$Message = sprintf($lang['sys_expe_found_goods'],
    						Format::number($FoundMetal), $lang['Metal'],
    						Format::number($FoundCrystal), $lang['Crystal'],
    						Format::number($FoundDeuterium), $lang['Deuterium']);
    					Mailbox::send( $FleetOwner, '', $FleetRow['fleet_end_stay'], 15, $MessSender, $MessTitle, $Message );
    				}
    			} elseif ($RandomRoll == 7) {
    				// The expedition found nothing.
    				Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    				Mailbox::send( $FleetOwner, '', $FleetRow['fleet_end_stay'], 15, $MessSender, $MessTitle, $lang['sys_expe_nothing_2'] );
    			} elseif ($RandomRoll >= 8 && $RandomRoll < 11) {
    				// Ships found
    				$FoundChance = $FleetPoints / $FleetCount;
    				$FoundShip = [];
    				foreach (array_keys($FleetShips) as $Ship) {
    					if ($FleetShips[$Ship] != 0 && isset($RatioGain[$Ship])) {
    						$FoundShip[$Ship] = round($FleetShips[$Ship] * $RatioGain[$Ship]);
    						if ($FoundShip[$Ship] > 0) {
    							$FleetShips[$Ship] += $FoundShip[$Ship];
    						}
    					}
    				}
    				$NewFleetArray = "";
    				$FoundShipMess = "";
    				foreach ($FleetShips as $Ship => $Count) {
    					if ($Count > 0) {
    						$NewFleetArray   .= $Ship.",". $Count .";";
    					}
    				}
    				foreach ($FoundShip as $Ship => $Count) {
    					if ($Count != 0) {
    						$FoundShipMess   .= $Count." ".$lang['tech'][$Ship].",";
    					}
    				}

    				$QryUpdateFleet  = "UPDATE {{table}} SET ";
    				$QryUpdateFleet .= "`fleet_array` = ?, ";
    				$QryUpdateFleet .= "`fleet_mess` = '1'  ";
    				$QryUpdateFleet .= "WHERE universe_id = {{universe}} AND ";
    				$QryUpdateFleet .= "`fleet_id` = ?;";
    				Database::query($QryUpdateFleet, 'fleets', [$NewFleetArray, $FleetRow["fleet_id"]]);
    				(new ScoreChange())->unitSet($FoundShip)->apply((int) $FleetOwner);
    				$Message = $lang['sys_expe_found_ships']. $FoundShipMess . "";
    				Mailbox::send( $FleetOwner, '', $FleetRow['fleet_end_stay'], 15, $MessSender, $MessTitle, $Message );
    			}

    		}
    	} else {
    		// The fleet is back home
    		if ($FleetRow['fleet_end_time'] < time()) {
    			FleetArrival::restore($FleetRow, true);

    			// Notify the player that the fleet returned.
    			Mailbox::send( $FleetOwner, '', $FleetRow['fleet_end_time'], 15, $MessSender, $MessTitle, $lang['sys_expe_back_home'] );

    			// Remove the fleet record
    			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    		}
    	}
    }
}
