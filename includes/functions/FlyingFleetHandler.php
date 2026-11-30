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

function ProcessDueFleets(): void
{
    $now = time();
    $pending = Database::query(
        'SELECT fleet_id FROM {{table}} WHERE fleet_mission <> 10 AND (
         (fleet_mess = 0 AND ((fleet_mission = 15 AND fleet_end_stay <= ?)
                            OR (fleet_mission <> 15 AND fleet_start_time <= ?)))
         OR (fleet_mess <> 0 AND fleet_end_time <= ?))
         ORDER BY fleet_id LIMIT 100',
        'fleets', [$now, $now, $now]
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($pending as $id) {
        Database::transaction(static function () use ($id, $now): void {
            $fleet = Database::fetch('SELECT * FROM {{table}} WHERE fleet_id = ? FOR UPDATE', 'fleets', [$id]);
            if ($fleet === null) {
                return;
            }
            $due = (int) $fleet['fleet_mess'] !== 0 ? $fleet['fleet_end_time']
                : ((int) $fleet['fleet_mission'] === 15 ? $fleet['fleet_end_stay'] : $fleet['fleet_start_time']);
            if ($due <= $now) {
                FlyingFleetHandler($fleet);
            }
        });
    }
}

function FlyingFleetHandler(array $CurrentFleet): void
{
    switch ($CurrentFleet["fleet_mission"]) {
        case 1:
            // Attaquer
            MissionCaseAttack ( $CurrentFleet );
            break;

        case 2:
            // Group attack.
            Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?;', 'fleets', [$CurrentFleet['fleet_id']]);
            break;

        case 3:
            // Transporter
            MissionCaseTransport ( $CurrentFleet );
            break;

        case 4:
            // Stationner
            MissionCaseStay ( $CurrentFleet );
            break;

        case 5:
            // Hold at an ally's planet.
            MissionCaseStayAlly ( $CurrentFleet );
            break;

        case 6:
            // Flotte d'espionnage
            MissionCaseSpy ( $CurrentFleet );
            break;

        case 7:
            // Coloniser
            MissionCaseColonisation ( $CurrentFleet );
            break;

        case 8:
            // Recyclage
            MissionCaseRecycling ( $CurrentFleet );
            break;

        case 9:
            // Destruction mission (type 9).
            MissionCaseDestruction ( $CurrentFleet );
            break;

        case 15:
            // Expeditions
            MissionCaseExpedition ( $CurrentFleet );
            break;

        default: {
            Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?;', 'fleets', [$CurrentFleet['fleet_id']]);
        }
    }
}
