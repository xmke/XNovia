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

function MissionCaseSpy ( $FleetRow ) {
	global $lang, $resource;

	if ($FleetRow['fleet_mess'] == 1) {
		// Probes on their way back home.
		if ($FleetRow['fleet_end_time'] <= time()) {
			RestoreFleetToPlanet($FleetRow, true);
			Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?', 'fleets', [$FleetRow['fleet_id']]);
		}
		return;
	}
	if ($FleetRow['fleet_start_time'] > time()) {
		return;
	}

	$Ships = ParseFleetArray($FleetRow['fleet_array']);
	$LS    = $Ships[210] ?? 0;
	if ($LS < 1) {
		// Nothing able to spy: just send the fleet back.
		Database::query('UPDATE {{table}} SET `fleet_mess` = 1 WHERE `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
		return;
	}

	$CurrentUserID = $FleetRow['fleet_owner'];
	$CurrentUser   = MergeUserTechnology(Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'users', [$CurrentUserID]));
	$TargetPlanet  = Database::fetch('SELECT * FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);
	$CurrentPlanet = Database::fetch('SELECT `name`, `galaxy`, `system`, `planet` FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_start_type']]);
	if ($TargetPlanet === null || $CurrentUser === null || empty($TargetPlanet['id_owner'])) {
		Database::query('UPDATE {{table}} SET `fleet_mess` = 1 WHERE `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
		return;
	}
	$TargetUserID = $TargetPlanet['id_owner'];
	$TargetUser   = MergeUserTechnology(Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'users', [$TargetUserID]));

	// Bring the target's resources up to date before reporting them.
	PlanetResourceUpdate($TargetUser, $TargetPlanet, time());

	$MaterialsInfo   = SpyTarget($TargetPlanet, 0, $lang['sys_spy_maretials']);
	$PlanetFleetInfo = SpyTarget($TargetPlanet, 1, $lang['sys_spy_fleet']);
	$PlanetDefenInfo = SpyTarget($TargetPlanet, 2, $lang['sys_spy_defenses']);
	$PlanetBuildInfo = SpyTarget($TargetPlanet, 3, $lang['tech'][0]);
	$TargetTechnInfo = SpyTarget($TargetUser, 4, $lang['tech'][100]);

	$Materials       = $MaterialsInfo['String'];
	$PlanetFleet     = $Materials . $PlanetFleetInfo['String'];
	$PlanetDefense   = $PlanetFleet . $PlanetDefenInfo['String'];
	$PlanetBuildings = $PlanetDefense . $PlanetBuildInfo['String'];
	$TargetTechnos   = $PlanetBuildings . $TargetTechnInfo['String'];

	// Chance for the defending fleet to shoot the probes down.
	$TargetForce   = min(100, ($PlanetFleetInfo['Count'] * $LS) / 4);
	$TargetChances = rand(0, (int) $TargetForce);
	$SpyerChances  = rand(0, 100);
	$ProbesLost    = $TargetChances >= $SpyerChances;
	$DestProba     = $ProbesLost
		? "<font color=\"red\">" . $lang['sys_mess_spy_destroyed'] . "</font>"
		: sprintf($lang['sys_mess_spy_lostproba'], $TargetChances);

	$AttackLink  = "<center><a href=\"fleet.php?galaxy=" . (int) $FleetRow['fleet_end_galaxy'] . "&system=" . (int) $FleetRow['fleet_end_system'];
	$AttackLink .= "&planet=" . (int) $FleetRow['fleet_end_planet'] . "&planettype=" . (int) $FleetRow['fleet_end_type'] . "&target_mission=1\">" . $lang['type_mission'][1] . "</a></center>";
	$MessageEnd  = "<center>" . $DestProba . "</center>";

	// Report depth depends on the probe count and the espionage technology gap.
	$CurrentSpyLvl = (int) $CurrentUser['spy_tech'];
	$TargetSpyLvl  = (int) $TargetUser['spy_tech'];
	if ($TargetSpyLvl > $CurrentSpyLvl) {
		$ST = $LS - pow($TargetSpyLvl - $CurrentSpyLvl, 2);
	} elseif ($CurrentSpyLvl > $TargetSpyLvl) {
		$ST = $LS + pow($CurrentSpyLvl - $TargetSpyLvl, 2);
	} else {
		$ST = $CurrentSpyLvl;
	}
	$Report = match (true) {
		$ST <= 1 => $Materials,
		$ST <= 2 => $PlanetFleet,
		$ST <= 4 => $PlanetDefense,
		$ST <= 6 => $PlanetBuildings,
		default  => $TargetTechnos,
	};
	SendSimpleMessage($CurrentUserID, '', $FleetRow['fleet_start_time'], 0, $lang['sys_mess_qg'], $lang['sys_mess_spy_report'], $Report . "<br />" . $AttackLink . $MessageEnd);

	$TargetMessage  = $lang['sys_mess_spy_ennemyfleet'] . " " . htmlspecialchars($CurrentPlanet['name'] ?? '');
	$TargetMessage .= " " . BuildPlanetAddressLink($CurrentPlanet ?? ['galaxy' => $FleetRow['fleet_start_galaxy'], 'system' => $FleetRow['fleet_start_system'], 'planet' => $FleetRow['fleet_start_planet']]) . " ";
	$TargetMessage .= $lang['sys_mess_spy_seen_at'] . " " . htmlspecialchars($TargetPlanet['name']) . " " . BuildPlanetAddressLink($TargetPlanet) . ".";
	SendSimpleMessage($TargetUserID, '', $FleetRow['fleet_start_time'], 0, $lang['sys_mess_spy_control'], $lang['sys_mess_spy_activity'], $TargetMessage);

	if ($ProbesLost) {
		// Destroyed probes leave a crystal debris field.
		Database::query('UPDATE {{table}} SET `crystal` = `crystal` + ? WHERE `id_planet` = ?;', 'galaxy', [$LS * 300, $TargetPlanet['id']]);
		Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
	} else {
		Database::query('UPDATE {{table}} SET `fleet_mess` = 1 WHERE `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
	}
}
