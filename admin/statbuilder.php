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


	
    $technologyColumns = [];
    foreach ($reslist['tech'] as $id) {
        if (isset($resource[$id])) {
            $technologyColumns[] = 't.`' . $resource[$id] . '`';
        }
    }
    $technologies = implode(', ', $technologyColumns);
    $GameUsers = Database::query(
        "SELECT u.id, u.ally_id, {$technologies},
                s.tech_points, s.tech_count, s.tech_old_rank,
                s.build_points, s.build_count, s.build_old_rank,
                s.defs_points, s.defs_count, s.defs_old_rank,
                s.fleet_points, s.fleet_count, s.fleet_old_rank,
                s.total_points, s.total_count, s.total_old_rank
         FROM {{table}}users AS u
         JOIN {{table}}statpoints AS s ON s.stat_type = 1 AND s.id_owner = u.id
         LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id
         ORDER BY u.id",
        ''
    );

    $planetColumns = ['id', 'id_owner', 'points'];
    foreach (array_merge($reslist['build'], $reslist['defense'], $reslist['fleet']) as $id) {
        if (isset($resource[$id])) {
            $planetColumns[] = $resource[$id];
        }
    }
    $fields = '`' . implode('`, `', array_unique($planetColumns)) . '`';
    $planets = Database::query("SELECT {$fields} FROM {{table}} ORDER BY id_owner", 'planets');
    $nextPlanet = $planets->fetch(PDO::FETCH_ASSOC);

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
        while ($nextPlanet !== false && $nextPlanet['id_owner'] < $CurUser['id']) {
            $nextPlanet = $planets->fetch(PDO::FETCH_ASSOC);
        }
        while ($nextPlanet !== false && $nextPlanet['id_owner'] == $CurUser['id']) {
            $CurPlanet = $nextPlanet;
            $nextPlanet = $planets->fetch(PDO::FETCH_ASSOC);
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
		
		
			
		// The current ranks become the previous ranks; new ranks are computed below.
		Database::query(
			'UPDATE {{table}} SET `id_ally` = ?, `stat_code` = 1,
				`tech_old_rank` = `tech_rank`, `build_old_rank` = `build_rank`, `defs_old_rank` = `defs_rank`,
				`fleet_old_rank` = `fleet_rank`, `total_old_rank` = `total_rank`,
				`tech_points` = ?, `tech_count` = ?, `build_points` = ?, `build_count` = ?,
				`defs_points` = ?, `defs_count` = ?, `fleet_points` = ?, `fleet_count` = ?,
				`total_points` = ?, `total_count` = ?, `stat_date` = ?
			 WHERE `id_owner` = ? AND `stat_type` = 1;',
			'statpoints',
			[(int) $CurUser['ally_id'], $TTechPoints, $TTechCount, $TBuildPoints, $TBuildCount, $TDefsPoints, $TDefsCount,
			 $TFleetPoints, $TFleetCount, $GPoints, $GCount, $StatDate, $CurUser['id']]
		);
	}
	UpdateStatRanks(1);

	//@Todo : Can rank be calculated when rendering?
	// Alliance statistics.
	
    $GameAllys = Database::query(
        'SELECT a.id, ranks.total_rank, ranks.tech_rank, ranks.build_rank, ranks.defs_rank, ranks.fleet_rank,
                totals.tech_points, totals.tech_count, totals.build_points, totals.build_count,
                totals.defs_points, totals.defs_count, totals.fleet_points, totals.fleet_count,
                totals.total_points, totals.total_count
         FROM {{table}}alliance AS a
         LEFT JOIN {{table}}statpoints AS ranks ON ranks.id_owner = a.id AND ranks.stat_type = 2
         LEFT JOIN (
             SELECT id_ally, SUM(tech_points) AS tech_points, SUM(tech_count) AS tech_count,
                    SUM(build_points) AS build_points, SUM(build_count) AS build_count,
                    SUM(defs_points) AS defs_points, SUM(defs_count) AS defs_count,
                    SUM(fleet_points) AS fleet_points, SUM(fleet_count) AS fleet_count,
                    SUM(total_points) AS total_points, SUM(total_count) AS total_count
             FROM {{table}}statpoints WHERE stat_type = 1 GROUP BY id_ally
         ) AS totals ON totals.id_ally = a.id',
        ''
    );

	while ($CurAlly = $GameAllys->fetch(PDO::FETCH_ASSOC)) {
		// Retrieve the previous statistics.
		$OldTotalRank = isset($CurAlly['total_rank']) ? $CurAlly['total_rank'] : 0;
		$OldTechRank  = isset($CurAlly['tech_rank']) ? $CurAlly['tech_rank'] : 0;
		$OldBuildRank = isset($CurAlly['build_rank']) ? $CurAlly['build_rank'] : 0;
		$OldDefsRank  = isset($CurAlly['defs_rank']) ? $CurAlly['defs_rank'] : 0;
		$OldFleetRank = isset($CurAlly['fleet_rank']) ? $CurAlly['fleet_rank'] : 0;

		
		Database::query('DELETE FROM {{table}} WHERE `stat_type` = \'2\' AND `id_owner` = ?;', 'statpoints', [$CurAlly['id']]);
		

        $TTechCount = $CurAlly['tech_count'] ?? 0;
        $TTechPoints = $CurAlly['tech_points'] ?? 0;
        $TBuildCount = $CurAlly['build_count'] ?? 0;
        $TBuildPoints = $CurAlly['build_points'] ?? 0;
        $TDefsCount = $CurAlly['defs_count'] ?? 0;
        $TDefsPoints = $CurAlly['defs_points'] ?? 0;
        $TFleetCount = $CurAlly['fleet_count'] ?? 0;
        $TFleetPoints = $CurAlly['fleet_points'] ?? 0;
        $GCount = $CurAlly['total_count'] ?? 0;
        $GPoints = $CurAlly['total_points'] ?? 0;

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

	UpdateStatRanks(2);
	Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'stats\';', 'config', [date('d M Y - H:i:s', $StatDate)]);

	AdminMessage ( $lang['adm_done'], $lang['adm_stat_title'] );

} else {
	AdminMessage ( $lang['sys_noalloaw'], $lang['sys_noaccess'] );
}

