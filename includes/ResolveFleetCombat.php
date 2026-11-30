<?php
/**
 * This file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

function ResolveFleetCombat ($CurrentSet, $TargetSet, $CurrentTechno, $TargetTechno, $CurrentPlayer, $TargetPlayer) {
	global $pricelist, $CombatCaps, $game_config;
	$rounds       = array();
	$attackerIndex = array();
	$defenderIndex      = array();

	// Calculate the attacker's structural integrity.
	if (!is_null($CurrentSet)) {
		$attackerDebrisBefore['metal']   = 0;
		$attackerDebrisBefore['crystal'] = 0;
		foreach($CurrentSet as $a => $b) {
			$attackerDebrisBefore['metal']   = $attackerDebrisBefore['metal']   + $CurrentSet[$a]['count'] * $pricelist[$a]['metal'];
			$attackerDebrisBefore['crystal'] = $attackerDebrisBefore['crystal'] + $CurrentSet[$a]['count'] * $pricelist[$a]['crystal'];
		}
	}

	// Calculate the defender's structural integrity.
	$defenderDebrisBefore['metal']    = 0;
	$defenderDebrisBefore['crystal'] = 0;
	$defenderDefenseDebrisBefore['metal']    = 0;
	$defenderDefenseDebrisBefore['crystal'] = 0;
	$initialDefenderCount = $TargetSet;
	if (!is_null($TargetSet)) {
		foreach($TargetSet as $a => $b) {
			if ($a < 300) {
				$defenderDebrisBefore['metal']   = $defenderDebrisBefore['metal']   + $TargetSet[$a]['count'] * $pricelist[$a]['metal'];
				$defenderDebrisBefore['crystal'] = $defenderDebrisBefore['crystal'] + $TargetSet[$a]['count'] * $pricelist[$a]['crystal'];
			} else {
				$defenderDefenseDebrisBefore['metal']   += $TargetSet[$a]['count'] * $pricelist[$a]['metal'];
				$defenderDefenseDebrisBefore['crystal'] += $TargetSet[$a]['count'] * $pricelist[$a]['crystal'];
			}
		}
	}

	for ($i = 1; $i <= 7; $i++) {
		$attackerAttack   = 0;
		$defenderAttack        = 0;
		$attackerArmor = 0;
		$defenderArmor      = 0;
		$attackerCount  = 0;
		$defenderUnitCount       = 0;
		$defenderShield      = 0;
		$attackerShield = 0;

		if (!is_null($CurrentSet)) {
			foreach($CurrentSet as $a => $b) {
				$CurrentSet[$a]["armor"] = $CurrentSet[$a]['count'] * ($pricelist[$a]['metal'] + $pricelist[$a]['crystal']) / 10 * (1 + (0.1 * ($CurrentTechno["defence_tech"]) + (0.05 * $CurrentPlayer['rpg_admiral'])));
				$rand = rand(80, 120) / 100;
				$CurrentSet[$a]["shield"] = $CurrentSet[$a]['count'] * $CombatCaps[$a]['shield'] * (1 + (0.1 * $CurrentTechno["shield_tech"]) + (0.05 * $CurrentPlayer['rpg_admiral'])) * $rand;
				$shipAttack = $CombatCaps[$a]['attack'];
				$technologies = (1 + (0.1 * $CurrentTechno["military_tech"]+(0.05 * $CurrentPlayer['rpg_admiral'])));
				$rand = rand(80, 120) / 100;
				$count = $CurrentSet[$a]['count'];
				$CurrentSet[$a]["attack"] = $count * $shipAttack * $technologies * $rand;
				$attackerAttack = $attackerAttack + $CurrentSet[$a]["attack"];
				$attackerArmor = $attackerArmor + $CurrentSet[$a]["armor"];
				$attackerCount = $attackerCount + $CurrentSet[$a]['count'];
			}
		} else {
			$attackerCount = 0;
			break;
		}

		if (!is_null($TargetSet)) {
			foreach($TargetSet as $a => $b) {
				$TargetSet[$a]["armor"] = $TargetSet[$a]['count'] * ($pricelist[$a]['metal'] + $pricelist[$a]['crystal']) / 10 * (1 + (0.1 * ($TargetTechno["defence_tech"]) + (0.05 * $TargetPlayer['rpg_admiral'])));
				$rand = rand(80, 120) / 100;
				$TargetSet[$a]["shield"] = $TargetSet[$a]['count'] * $CombatCaps[$a]['shield'] * (1 + (0.1 * $TargetTechno["shield_tech"])+ (0.05 * $TargetPlayer['rpg_admiral'])) * $rand;
				$shipAttack = $CombatCaps[$a]['attack'];
				$technologies = (1 + (0.1 * $TargetTechno["military_tech"]) + (0.05 * $TargetPlayer['rpg_admiral']));
				$rand = rand(80, 120) / 100;
				$count = $TargetSet[$a]['count'];
				$TargetSet[$a]["attack"] = $count * $shipAttack * $technologies * $rand;
				$defenderAttack = $defenderAttack + $TargetSet[$a]["attack"];
				$defenderArmor = $defenderArmor + $TargetSet[$a]["armor"];
				$defenderUnitCount = $defenderUnitCount + $TargetSet[$a]['count'];
			}
		} else {
			$defenderUnitCount = 0;
			$rounds[$i]["attacker"] = $CurrentSet;
			$rounds[$i]["defender"] = $TargetSet;
			$rounds[$i]["attacker"]["attack"] = $attackerAttack;
			$rounds[$i]["defender"]["attack"] = $defenderAttack;
			$rounds[$i]["attacker"]['count'] = $attackerCount;
			$rounds[$i]["defender"]['count'] = $defenderUnitCount;
			break;
		}

		$rounds[$i]["attacker"] = $CurrentSet;
		$rounds[$i]["defender"] = $TargetSet;
		$rounds[$i]["attacker"]["attack"] = $attackerAttack;
		$rounds[$i]["defender"]["attack"] = $defenderAttack;
		$rounds[$i]["attacker"]['count'] = $attackerCount;
		$rounds[$i]["defender"]['count'] = $defenderUnitCount;

		if (($attackerCount == 0) or ($defenderUnitCount == 0)) {
			break;
		}
		$defenderPower = 0;
		foreach($CurrentSet as $a => $b) {
			if ($attackerCount > 0) {
				$defenderPower = $CurrentSet[$a]['count'] * $defenderAttack / $attackerCount;
				if ($CurrentSet[$a]["shield"] < $defenderPower) {
					$maxToRemove = floor($CurrentSet[$a]['count'] * $defenderUnitCount / $attackerCount);
					$defenderPower = $defenderPower - $CurrentSet[$a]["shield"];
					$attackerShield = $attackerShield + $CurrentSet[$a]["shield"];
					$amountToRemove = floor(($defenderPower / (($pricelist[$a]['metal'] + $pricelist[$a]['crystal']) / 10)));
					if ($amountToRemove > $maxToRemove) {
						$amountToRemove = $maxToRemove;
					}
					$attackerIndex[$a]['count'] = ceil($CurrentSet[$a]['count'] - $amountToRemove);
					if ($attackerIndex[$a]['count'] <= 0) {
						$attackerIndex[$a]['count'] = 0;
					}
				} else {
					$attackerIndex[$a]['count'] = $CurrentSet[$a]['count'];
					$attackerShield = $attackerShield + $defenderPower;
				}
			} else {
				$attackerIndex[$a]['count'] = $CurrentSet[$a]['count'];
				$attackerShield = $attackerShield + $defenderPower;
			}
		}

		$attackerPower = 0;
		foreach($TargetSet as $a => $b) {
			if ($defenderUnitCount > 0) {
				$attackerPower = $TargetSet[$a]['count'] * $attackerAttack / $defenderUnitCount;
				if ($TargetSet[$a]["shield"] < $attackerPower) {
					$maxToRemove = floor($TargetSet[$a]['count'] * $attackerCount / $defenderUnitCount);
					$attackerPower = $attackerPower - $TargetSet[$a]["shield"];
					$defenderShield = $defenderShield + $TargetSet[$a]["shield"];
					$amountToRemove = floor(($attackerPower / (($pricelist[$a]['metal'] + $pricelist[$a]['crystal']) / 10)));
					if ($amountToRemove > $maxToRemove) {
						$amountToRemove = $maxToRemove;
					}
					$defenderIndex[$a]['count'] = ceil($TargetSet[$a]['count'] - $amountToRemove);
					if ($defenderIndex[$a]['count'] <= 0) {
						$defenderIndex[$a]['count'] = 0;
					}
				} else {
					$defenderIndex[$a]['count'] = $TargetSet[$a]['count'];
					$defenderShield = $defenderShield + $attackerPower;
				}
			} else {
				$defenderIndex[$a]['count'] = $TargetSet[$a]['count'];
				$defenderShield = $defenderShield + $attackerPower;
			}
		}

		foreach($CurrentSet as $a => $b) {
			foreach ($CombatCaps[$a]['sd'] as $c => $d) {
				if (isset($TargetSet[$c])) {
					$defenderIndex[$c]['count'] = $defenderIndex[$c]['count'] - floor($d * rand(50, 100) / 100);
					if ($defenderIndex[$c]['count'] <= 0) {
						$defenderIndex[$c]['count'] = 0;
					}
				}
			}
		}

		foreach($TargetSet as $a => $b) {
			foreach ($CombatCaps[$a]['sd'] as $c => $d) {
				if (isset($CurrentSet[$c])) {
					$attackerIndex[$c]['count'] = $attackerIndex[$c]['count'] - floor($d * rand(50, 100) / 100);
					if ($attackerIndex[$c]['count'] <= 0) {
						$attackerIndex[$c]['count'] = 0;
					}
				}
			}
		}

		$rounds[$i]["attacker"]["shield"] = $attackerShield;
		$rounds[$i]["defender"]["shield"] = $defenderShield;

		$TargetSet = $defenderIndex;
		$CurrentSet = $attackerIndex;
	}

	if (($attackerCount == 0) or ($defenderUnitCount == 0)) {
		if (($attackerCount == 0) and ($defenderUnitCount == 0)) {
			$winner = "r";
		} else {
			if ($attackerCount == 0) {
				$winner = "w";
			} else {
				$winner = "a";
			}
		}
	} else {
		$i = sizeof($rounds);
		$rounds[$i]["attacker"] = $CurrentSet;
		$rounds[$i]["defender"] = $TargetSet;
		$rounds[$i]["attacker"]["attack"] = $attackerAttack;
		$rounds[$i]["defender"]["attack"] = $defenderAttack;
		$rounds[$i]["attacker"]['count'] = $attackerCount;
		$rounds[$i]["defender"]['count'] = $defenderUnitCount;
		$winner = "r";
	}
	$attackerDebrisAfter['metal'] = 0;
	$attackerDebrisAfter['crystal'] = 0;
	if (!is_null($CurrentSet)) {
		foreach($CurrentSet as $a => $b) {
			$attackerDebrisAfter['metal'] = $attackerDebrisAfter['metal'] + $CurrentSet[$a]['count'] * $pricelist[$a]['metal'];
			$attackerDebrisAfter['crystal'] = $attackerDebrisAfter['crystal'] + $CurrentSet[$a]['count'] * $pricelist[$a]['crystal'];
		}
	}
	$defenderDebrisAfter['metal'] = 0;
	$defenderDebrisAfter['crystal'] = 0;
	$defenderDefenseDebrisAfter['metal'] = 0;
	$defenderDefenseDebrisAfter['crystal'] = 0;
	if (!is_null($TargetSet)) {
		foreach($TargetSet as $a => $b) {
			if ($a < 300) {
				$defenderDebrisAfter['metal'] = $defenderDebrisAfter['metal'] + $TargetSet[$a]['count'] * $pricelist[$a]['metal'];
				$defenderDebrisAfter['crystal'] = $defenderDebrisAfter['crystal'] + $TargetSet[$a]['count'] * $pricelist[$a]['crystal'];
			} else {
				$defenderDefenseDebrisAfter['metal'] = $defenderDefenseDebrisAfter['metal'] + $TargetSet[$a]['count'] * $pricelist[$a]['metal'];
				$defenderDefenseDebrisAfter['crystal'] = $defenderDefenseDebrisAfter['crystal'] + $TargetSet[$a]['count'] * $pricelist[$a]['crystal'];
			}
		}
	}
	$defenderCount = 0;
	$defenderDefenseLosses = 0;
	if (!is_null($TargetSet)) {
		foreach($TargetSet as $a => $b) {
			if ($a > 300) {
				$defenderDefenseLosses = $defenderDefenseLosses + (($initialDefenderCount[$a]['count'] - $TargetSet[$a]['count']) * ($pricelist[$a]['metal'] + $pricelist[$a]['crystal']));
				$TargetSet[$a]['count'] = $TargetSet[$a]['count'] + (($initialDefenderCount[$a]['count'] - $TargetSet[$a]['count']) * rand(60, 80) / 100);
				$defenderCount = $defenderCount + $TargetSet[$a]['count'];
			}
		}
	}
	if (($defenderCount > 0) and ($attackerCount == 0)) {
		$winner = "w";
	}

	$debris['metal']    = ((($attackerDebrisBefore['metal']   - $attackerDebrisAfter['metal'])   + ($defenderDebrisBefore['metal']   - $defenderDebrisAfter['metal']))   * ($game_config['fleet_debris_percentage'] / 100));
	$debris['crystal']  = ((($attackerDebrisBefore['crystal'] - $attackerDebrisAfter['crystal']) + ($defenderDebrisBefore['crystal'] - $defenderDebrisAfter['crystal'])) * ($game_config['fleet_debris_percentage'] / 100));

	$debris['metal']   += ((($attackerDebrisBefore['metal']   - $attackerDebrisAfter['metal'])   + ($defenderDebrisBefore['metal']   - $defenderDebrisAfter['metal']))   * ($game_config['defense_debris_percentage'] / 100));
	$debris['crystal'] += ((($attackerDebrisBefore['crystal'] - $attackerDebrisAfter['crystal']) + ($defenderDebrisBefore['crystal'] - $defenderDebrisAfter['crystal'])) * ($game_config['defense_debris_percentage'] / 100));

	$debris["attacker"] = (($attackerDebrisBefore['metal'] - $attackerDebrisAfter['metal']) + ($attackerDebrisBefore['crystal'] - $attackerDebrisAfter['crystal']));
	$debris["defender"]      = (($defenderDebrisBefore['metal']      - $defenderDebrisAfter['metal'])      + ($defenderDebrisBefore['crystal']      - $defenderDebrisAfter['crystal']) + $defenderDefenseLosses);
	return array("attacker" => $CurrentSet, "defender" => $TargetSet, "winner" => $winner, "rounds" => $rounds, "debris" => $debris);
}

?>
