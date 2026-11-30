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

/**
 * Effective laboratory level: the current lab plus, with the intergalactic
 * research network, the best labs of as many other colonies as its level.
 */
function GetResearchLabLevel(array $user, array $planet): int
{
	global $resource;

	$labLevel = (int) ($planet[$resource[31]] ?? 0);
	$network  = (int) ($user[$resource[123]] ?? 0);
	if ($network < 1) {
		return $labLevel;
	}
	$column = $resource[31];
	$labs = Database::query("SELECT `{$column}` FROM {{table}} WHERE id_owner = ? AND id <> ? ORDER BY `{$column}` DESC LIMIT ?;", 'planets', [$user['id'], $planet['id'], $network]);

	return $labLevel + array_sum(array_map('intval', $labs->fetchAll(PDO::FETCH_COLUMN)));
}

function GetBuildingTime ($user, $planet, $Element, $ResearchMode = false) {
	global $pricelist, $resource, $reslist, $game_config;


		$level = 0;
        if(isset($planet) && isset($planet[$resource[$Element]])){
            $level  = $planet[$resource[$Element]];
        }else if(isset($user) && isset($user[$resource[$Element]])){
            $level = $user[$resource[$Element]];
        }
		if(in_array($Element, $reslist['build'])) {
		// Building construction.
		$cost_metal   = floor($pricelist[$Element]['metal']   * pow($pricelist[$Element]['factor'], $level));
		$cost_crystal = floor($pricelist[$Element]['crystal'] * pow($pricelist[$Element]['factor'], $level));
		$time         = ((($cost_crystal) + ($cost_metal)) / $game_config['game_speed']) * (1 / ($planet[$resource['14']] + 1)) * pow(0.5, $planet[$resource['15']]);
		$time         = floor(($time * 60 * 60) * (1 - (($user['rpg_constructeur']) * 0.1)));
	} elseif (in_array($Element, $reslist['tech'])) {
		// Technology research.
		$cost_metal   = floor($pricelist[$Element]['metal']   * pow($pricelist[$Element]['factor'], $level));
		$cost_crystal = floor($pricelist[$Element]['crystal'] * pow($pricelist[$Element]['factor'], $level));
		$lablevel     = GetResearchLabLevel($user, $planet);
		$time         = (($cost_metal + $cost_crystal) / $game_config['game_speed']) / (($lablevel + 1) * 2);
		$time         = floor(($time * 60 * 60) * (1 - (($user['rpg_scientifique']) * 0.1)));
	} elseif (in_array($Element, $reslist['defense'])) {
		// For defenses and ships, adjust the base duration using the nanite and robotics factory levels.
		$time         = (($pricelist[$Element]['metal'] + $pricelist[$Element]['crystal']) / $game_config['game_speed']) * (1 / ($planet[$resource['21']] + 1)) * pow(1 / 2, $planet[$resource['15']]);
		$time         = floor(($time * 60 * 60) * (1 - (($user['rpg_defenseur'])   * 0.375)));
	} elseif (in_array($Element, $reslist['fleet'])) {
		$time         = (($pricelist[$Element]['metal'] + $pricelist[$Element]['crystal']) / $game_config['game_speed']) * (1 / ($planet[$resource['21']] + 1)) * pow(1 / 2, $planet[$resource['15']]);
		$time         = floor(($time * 60 * 60) * (1 - ($user['rpg_technocrate'] * 0.05)));
	}


	return max(1, $time);
}

?>