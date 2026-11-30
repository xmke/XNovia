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

function ShowGalaxyRows ($Galaxy, $System) {
	global $lang, $planetcount, $CurrentRC, $user;

    $rows = Database::query(
        'SELECT g.planet AS slot, g.id_planet, g.id_moon, g.metal, g.crystal,
                p.id AS planet_id, p.id_owner, p.name AS planet_name, p.image, p.galaxy, p.last_update, p.destroyed AS planet_destroyed,
                l.id AS moon_id, l.name AS moon_name, l.diameter, l.temp_min, l.destroyed AS moon_destroyed,
                u.id AS user_id, u.username, u.ally_id, u.banned, u.vacation_mode, u.onlinetime, u.authlevel,
                a.ally_name, a.ally_tag, a.ally_web,
                (SELECT COUNT(*) FROM {{table}}users AS m WHERE m.ally_id = a.id) AS alliance_members
         FROM {{table}}galaxy AS g
         LEFT JOIN {{table}}planets AS p ON p.id = g.id_planet
         LEFT JOIN {{table}}moons AS l ON l.id = g.id_moon
         LEFT JOIN {{table}}users AS u ON u.id = p.id_owner
         LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id
         WHERE g.galaxy = ? AND g.system = ? AND g.planet BETWEEN 1 AND 15',
        '', [$Galaxy, $System]
    );

    $slots = [];
    $playerIds = [];
    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
        if (isset($slots[$row['slot']])) {
            continue;
        }
        $slots[$row['slot']] = $row;
        if ($row['user_id'] !== null && !$row['planet_destroyed']) {
            $playerIds[$row['user_id']] = $row['user_id'];
        }
    }

    $statistics = [];
    if ($playerIds !== []) {
        $playerIds[$user['id']] = $user['id'];
        $placeholders = implode(', ', array_fill(0, count($playerIds), '?'));
        $stats = Database::query(
            "SELECT id_owner, total_points, total_rank FROM {{table}}
             WHERE stat_type = 1 AND stat_code = 1 AND id_owner IN ({$placeholders})",
            'statpoints', array_values($playerIds)
        );
        while ($row = $stats->fetch(PDO::FETCH_ASSOC)) {
            $statistics[$row['id_owner']] ??= $row;
        }
    }
    $currentPoints = $statistics[$user['id']]['total_points'] ?? 0;

    $Result = '';
    for ($Planet = 1; $Planet <= 15; $Planet++) {
        $row = $slots[$Planet] ?? null;
        $GalaxyRow = $row === null ? [] : array_intersect_key($row, array_flip(['id_planet', 'id_moon', 'metal', 'crystal']));
        $GalaxyRowPlanet = $row === null || $row['planet_id'] === null ? [] : [
            'id' => $row['planet_id'], 'id_owner' => $row['id_owner'], 'name' => $row['planet_name'],
            'image' => $row['image'], 'galaxy' => $row['galaxy'], 'last_update' => $row['last_update'], 'destroyed' => $row['planet_destroyed'],
        ];
        $GalaxyRowMoon = $row === null || $row['moon_id'] === null ? [] : [
            'id' => $row['moon_id'], 'name' => $row['moon_name'], 'diameter' => $row['diameter'],
            'temp_min' => $row['temp_min'], 'destroyed' => $row['moon_destroyed'],
        ];
        $GalaxyRowPlayer = [];
        $alliance = [];
        if ($GalaxyRowPlanet !== []) {
            if ($GalaxyRowPlanet['destroyed'] != 0 && $GalaxyRowPlanet['id_owner'] != '') {
                CheckAbandonPlanetState($GalaxyRowPlanet);
            } else {
                $planetcount++;
                if ($row['user_id'] !== null) {
                    $GalaxyRowPlayer = [
                        'id' => $row['user_id'], 'username' => $row['username'], 'ally_id' => $row['ally_id'],
                        'banned' => $row['banned'], 'vacation_mode' => $row['vacation_mode'],
                        'onlinetime' => $row['onlinetime'], 'authlevel' => $row['authlevel'],
                    ];
                    if ($row['ally_name'] !== null) {
                        $alliance = [
                            'id' => $row['ally_id'], 'ally_name' => $row['ally_name'],
                            'ally_tag' => $row['ally_tag'], 'ally_web' => $row['ally_web'],
                            'members' => $row['alliance_members'],
                        ];
                    }
                }
            }
            if (!empty($GalaxyRowMoon['destroyed'])) {
                CheckAbandonMoonState($GalaxyRowMoon);
            }
        }

        $Result .= "\n<tr>";
		$Result .= "\n";
		$Result .= GalaxyRowPos        ( $Planet, $GalaxyRow );
		$Result .= "\n";
		$Result .= GalaxyRowPlanet     ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 1 );
		$Result .= "\n";
		$Result .= GalaxyRowPlanetName ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 1 );
		$Result .= "\n";
		$Result .= GalaxyRowMoon       ( $GalaxyRow, $GalaxyRowMoon  , $GalaxyRowPlayer, $Galaxy, $System, $Planet, 3 );
		$Result .= "\n";
		$Result .= GalaxyRowDebris     ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 2 );
		$Result .= "\n";
		$Result .= GalaxyRowUser($GalaxyRowPlanet, $GalaxyRowPlayer, $currentPoints, $statistics[$GalaxyRowPlayer['id'] ?? 0] ?? []);
		$Result .= "\n";
		$Result .= GalaxyRowAlly($alliance);
		$Result .= "\n";
		$Result .= GalaxyRowActions    ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 0 );
		$Result .= "\n";
		$Result .= "</tr>";
	}

	return $Result;
}

?>