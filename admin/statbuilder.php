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

define('INSIDE'  , true);
define('INSTALL' , false);
define('IN_ADMIN', true);

require_once dirname(dirname(__FILE__)) .'/common.php';

include(ROOT_PATH . 'admin/statfunctions.php');
//Previous benchmark: 7813.151 seconds and 293525 queries.

if (strtolower(substr(PHP_SAPI, 0, 3)) == 'cli' || in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
	includeLang('admin/interface');

	$StatDate   = time();

	// Rotate the statistics.


	//@Todo


	
	$GameUsers = <<<SQL_EOF
	SELECT 
		u.*,
		s.total_rank,
		s.tech_rank,
		s.build_rank,
		s.defs_rank, 
		s.fleet_rank, 
		s.tech_points, 
		s.tech_count, 
		s.tech_old_rank, 
		s.build_points, 
		s.build_count, 
		s.build_old_rank, 
		s.defs_points, 
		s.defs_count, 
		s.defs_old_rank, 
		s.fleet_points, 
		s.fleet_count, 
		s.fleet_old_rank, 
		s.total_points, 
		s.total_count, 
		s.total_old_rank 
	FROM
		game_users u
	LEFT JOIN
		game_statpoints s
	ON u.id = s.id_owner
	WHERE
		s.stat_type = 1
SQL_EOF;

	$GameUsers  = Database::query($GameUsers, 'users'); //@todo prefix
	$MesurablePlanetsUnits = array_merge($reslist['build'], $reslist['defense'], $reslist['fleet']);

	$PlanetQry = "SELECT id, points, ";
	foreach($MesurablePlanetsUnits as $n => $unit) {
		$PlanetQry .= $resource[ $unit ] .", ";
	}
	$PlanetQry = substr($PlanetQry, 0, -2);
	$PlanetQry .= " FROM {{table}} WHERE `id_owner` = %s";
	

	while ($CurUser = $GameUsers->fetch(PDO::FETCH_ASSOC)) {
		
		
		
		// Total resources spent on research.
		$Points         = GetTechnoPoints ( $CurUser ); //todo optimiser la requête du while
		$TTechCount     = $Points['TechCount'];
		$TTechPoints    = ($Points['TechPoint'] / $game_config['stat_settings']);

		// Sum the points earned by each planet.
		$TBuildCount    = 0;
		$TBuildPoints   = 0;
		$TDefsCount     = 0;
		$TDefsPoints    = 0;
		$TFleetCount    = 0;
		$TFleetPoints   = 0;
		$GCount         = $TTechCount;
		$GPoints        = $TTechPoints;
		$UsrPlanets = sprintf($PlanetQry, $CurUser['id']);
		$UsrPlanets     = Database::query($UsrPlanets, 'planets');
		while ($CurPlanet = $UsrPlanets->fetch(PDO::FETCH_ASSOC) ) {
			$Points           = GetBuildPoints ( $CurPlanet );
			$TBuildCount     += $Points['BuildCount'];
			$GCount          += $Points['BuildCount'];
			$PlanetPoints     = ($Points['BuildPoint'] / $game_config['stat_settings']);
			$TBuildPoints    += ($Points['BuildPoint'] / $game_config['stat_settings']);

			$Points           = GetDefensePoints ( $CurPlanet );
			$TDefsCount      += $Points['DefenseCount'];;
			$GCount          += $Points['DefenseCount'];
			$PlanetPoints    += ($Points['DefensePoint'] / $game_config['stat_settings']);
			$TDefsPoints     += ($Points['DefensePoint'] / $game_config['stat_settings']);

			$Points           = GetFleetPoints ( $CurPlanet );
			$TFleetCount     += $Points['FleetCount'];
			$GCount          += $Points['FleetCount'];
			$PlanetPoints    += ($Points['FleetPoint'] / $game_config['stat_settings']);
			$TFleetPoints    += ($Points['FleetPoint'] / $game_config['stat_settings']);

			$GPoints         += $PlanetPoints;
			if($CurPlanet['points'] != $PlanetPoints){
				$QryUpdatePlanet  = "UPDATE {{table}} SET ";
				$QryUpdatePlanet .= "`points` = ? ";
				$QryUpdatePlanet .= "WHERE ";
				$QryUpdatePlanet .= "`id` = ?;";
				Database::query($QryUpdatePlanet, 'planets', [$PlanetPoints, $CurPlanet['id']]);
			}
		}
		
		
			
			$OldTotalRank = 0;
			$OldTechRank  = 0;
			$OldBuildRank = 0;
			$OldDefsRank  = 0;
			$OldFleetRank = 0;
			
			$hasModifications = false;

			//update
			$QryInsertStats  = "UPDATE {{table}} SET ";
			$QryInsertStats .= "`id_owner` = '". $CurUser['id'] ."', ";
			$QryInsertStats .= "`stat_code` = '1', "; // de 1 a 5 mis a jour de maniere automatique
			$QryInsertStats .= "`id_ally` = '". $CurUser['ally_id'] ."', ";
			if($CurUser['tech_points'] != $TTechPoints){
				$hasModifications = true;
				$QryInsertStats .= "`tech_points` = '". $TTechPoints ."', "; //+
			}
			if($CurUser['tech_count'] != $TTechCount){
				$hasModifications = true;
				$QryInsertStats .= "`tech_count` = '". $TTechCount ."', "; //+
			}
			$QryInsertStats .= "`tech_rank` = '0', "; //s
			if($CurUser['tech_old_rank'] != $OldTechRank){
				$hasModifications = true;
				$QryInsertStats .= "`tech_old_rank` = '". $OldTechRank ."', "; //+
			}
			if($CurUser['build_points'] != $TBuildPoints){
				$hasModifications = true;
				$QryInsertStats .= "`build_points` = '". $TBuildPoints ."', "; //+
			}
			if($CurUser['build_count'] != $TBuildCount){
				$hasModifications = true;
				$QryInsertStats .= "`build_count` = '". $TBuildCount ."', "; //+
			}
			$QryInsertStats .= "`build_rank` = '0', "; //s
			if($CurUser['build_old_rank'] != $OldBuildRank){
				$hasModifications = true;
				$QryInsertStats .= "`build_old_rank` = '". $OldBuildRank ."', "; //+
			}
			if($CurUser['defs_points'] != $TDefsPoints){
				$hasModifications = true;
				$QryInsertStats .= "`defs_points` = '". $TDefsPoints ."', "; //+
			}
			if($CurUser['defs_count'] != $TDefsCount){
				$hasModifications = true;
				$QryInsertStats .= "`defs_count` = '". $TDefsCount ."', "; //+
			}
			$QryInsertStats .= "`defs_rank` = '0', "; //s
			if($CurUser['defs_old_rank'] != $OldDefsRank){
				$hasModifications = true;
				$QryInsertStats .= "`defs_old_rank` = '". $OldDefsRank ."', "; //+
			}
			if($CurUser['fleet_points'] != $TFleetPoints){
				$hasModifications = true;
				$QryInsertStats .= "`fleet_points` = '". $TFleetPoints ."', "; //+
			}
			if($CurUser['fleet_count'] != $TFleetCount){
				$hasModifications = true;
				$QryInsertStats .= "`fleet_count` = '". $TFleetCount ."', "; //+
			}
			$QryInsertStats .= "`fleet_rank` = '0', "; //s
			if($CurUser['fleet_old_rank'] != $OldFleetRank){
				$hasModifications = true;
				$QryInsertStats .= "`fleet_old_rank` = '". $OldFleetRank ."', "; //+
			}
			if($CurUser['total_points'] != $GPoints){
				$hasModifications = true;
				$QryInsertStats .= "`total_points` = '". $GPoints ."', "; //+
			}
			if($CurUser['total_count'] != $GCount){
				$hasModifications = true;
				$QryInsertStats .= "`total_count` = '". $GCount ."', "; //+
			}
			$QryInsertStats .= "`total_rank` = '0', "; //s
			if($CurUser['total_old_rank'] != $OldTotalRank){
				$hasModifications = true;
				$QryInsertStats .= "`total_old_rank` = '". $OldTotalRank ."', "; //+
			}
			$QryInsertStats .= "`stat_date` = '". $StatDate ."' ";
			$QryInsertStats .= "WHERE `id_owner` = '". $CurUser['id'] ."' AND `stat_type` = '1';";// 1 pour joueur , 2 pour alliance
			if($hasModifications){
				Database::query($QryInsertStats, 'statpoints');
			}
			
			
		
		// Suppression de l'ancien enregistrement


	}


	//@Todo : Can rank be calculated when rendering?
	// Alliance statistics.
	
	$GameAllys = <<<SQL_EOF
	SELECT 
    a.*,
    s.total_rank,
    s.build_rank,
    s.defs_rank,
    s.fleet_rank
FROM
    game_alliance a
LEFT JOIN
	game_statpoints s
ON a.id = s.id_owner
WHERE
s.stat_type = 2
SQL_EOF;
	$GameAllys  = Database::query($GameAllys, 'alliance'); //todo db prefix

	while ($CurAlly = $GameAllys->fetch(PDO::FETCH_ASSOC)) {
		// Retrieve the previous statistics.
		$OldTotalRank = isset($CurAlly['total_rank']) ? $CurAlly['total_rank'] : 0;
		$OldTechRank  = isset($CurAlly['tech_rank']) ? $CurAlly['tech_rank'] : 0;
		$OldBuildRank = isset($CurAlly['build_rank']) ? $CurAlly['build_rank'] : 0;
		$OldDefsRank  = isset($CurAlly['defs_rank']) ? $CurAlly['defs_rank'] : 0;
		$OldFleetRank = isset($CurAlly['fleet_rank']) ? $CurAlly['fleet_rank'] : 0;

		
		Database::query('DELETE FROM {{table}} WHERE `stat_type` = \'2\' AND `id_owner` = ?;', 'statpoints', [$CurAlly['id']]);
		

		// Total resources spent on research.
		$QrySumSelect   = "SELECT ";
		$QrySumSelect  .= "SUM(`tech_points`)  as `TechPoint`, ";
		$QrySumSelect  .= "SUM(`tech_count`)   as `TechCount`, ";
		$QrySumSelect  .= "SUM(`build_points`) as `BuildPoint`, ";
		$QrySumSelect  .= "SUM(`build_count`)  as `BuildCount`, ";
		$QrySumSelect  .= "SUM(`defs_points`)  as `DefsPoint`, ";
		$QrySumSelect  .= "SUM(`defs_count`)   as `DefsCount`, ";
		$QrySumSelect  .= "SUM(`fleet_points`) as `FleetPoint`, ";
		$QrySumSelect  .= "SUM(`fleet_count`)  as `FleetCount`, ";
		$QrySumSelect  .= "SUM(`total_points`) as `TotalPoint`, ";
		$QrySumSelect  .= "SUM(`total_count`)  as `TotalCount` ";
		$QrySumSelect  .= "FROM {{table}} ";
		$QrySumSelect  .= "WHERE ";
		$QrySumSelect  .= "`stat_type` = '1' AND ";
		$QrySumSelect  .= "`id_ally` = ?;";
		$Points         = Database::fetch($QrySumSelect, 'statpoints', [$CurAlly['id']]);

		$TTechCount     = $Points['TechCount'];
		$TTechPoints    = $Points['TechPoint'];
		$TBuildCount    = $Points['BuildCount'];
		$TBuildPoints   = $Points['BuildPoint'];
		$TDefsCount     = $Points['DefsCount'];
		$TDefsPoints    = $Points['DefsPoint'];
		$TFleetCount    = $Points['FleetCount'];
		$TFleetPoints   = $Points['FleetPoint'];
		$GCount         = $Points['TotalCount'];
		$GPoints        = $Points['TotalPoint'];

		$QryInsertStats  = "INSERT INTO {{table}} SET ";
		$QryInsertStats .= "`id_owner` = ?, ";
		$QryInsertStats .= "`id_ally` = '0', ";
		$QryInsertStats .= "`stat_type` = '2', "; // 1 pour joueur , 2 pour alliance
		$QryInsertStats .= "`stat_code` = '1', "; // de 1 a 5 mis a jour de maniere automatique
		$QryInsertStats .= "`tech_points` = ?, ";
		$QryInsertStats .= "`tech_count` = ?, ";
		$QryInsertStats .= "`tech_old_rank` = ?, ";
		$QryInsertStats .= "`build_points` = ?, ";
		$QryInsertStats .= "`build_count` = ?, ";
		$QryInsertStats .= "`build_old_rank` = ?, ";
		$QryInsertStats .= "`defs_points` = ?, ";
		$QryInsertStats .= "`defs_count` = ?, ";
		$QryInsertStats .= "`defs_old_rank` = ?, ";
		$QryInsertStats .= "`fleet_points` = ?, ";
		$QryInsertStats .= "`fleet_count` = ?, ";
		$QryInsertStats .= "`fleet_old_rank` = ?, ";
		$QryInsertStats .= "`total_points` = ?, ";
		$QryInsertStats .= "`total_count` = ?, ";
		$QryInsertStats .= "`total_old_rank` = ?, ";
		$QryInsertStats .= "`stat_date` = ?;";
		Database::query($QryInsertStats, 'statpoints', [$CurAlly['id'], $TTechPoints, $TTechCount, $OldTechRank, $TBuildPoints, $TBuildCount, $OldBuildRank, $TDefsPoints, $TDefsCount, $OldDefsRank, $TFleetPoints, $TFleetCount, $OldFleetRank, $GPoints, $GCount, $OldTotalRank, $StatDate]);
	}

	AdminMessage ( $lang['adm_done'], $lang['adm_stat_title'] );

} else {
	AdminMessage ( $lang['sys_noalloaw'], $lang['sys_noaccess'] );
}

