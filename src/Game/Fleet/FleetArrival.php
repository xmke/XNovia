<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Core\Database;

/**
 * Ships and cargo unloaded on a planet.
 */
final class FleetArrival
{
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
    public static function restore( $FleetRow, $Start = true ) {
        global $resource, $reslist;

        $assignments = [];
        $parameters = [];
        $ships = [];
        foreach (explode(';', $FleetRow['fleet_array'] ?? '') as $group) {
            [$ship, $amount] = array_pad(explode(',', $group, 2), 2, null);
            $shipId = filter_var($ship, FILTER_VALIDATE_INT);
            if (!in_array($shipId, $reslist['fleet'], true) || !isset($resource[$shipId]) || !is_numeric($amount) || $amount <= 0) {
                continue;
            }
            $column = $resource[$shipId];
            $assignments[] = "`{$column}` = `{$column}` + ?";
            $parameters[] = $amount;
            $ships[$shipId] = (int) $amount;
        }

        foreach (['metal', 'crystal', 'deuterium'] as $material) {
            $assignments[] = "`{$material}` = `{$material}` + ?";
            $parameters[] = $FleetRow['fleet_resource_' . $material] ?? 0;
        }

        $location = $Start ? 'fleet_start_' : 'fleet_end_';
        $coordinates = [];
        foreach (['galaxy', 'system', 'planet', 'type'] as $coordinate) {
            $coordinates[] = $FleetRow[$location . $coordinate];
        }
        $planet = Database::fetch(
            'SELECT id, id_owner FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ? LIMIT 1 FOR UPDATE',
            'planets', $coordinates
        );

        // Ships that land on a planet of another player (or on none) change hands with their points.
        $owner = (int) $FleetRow['fleet_owner'];
        $receiver = $planet === null ? 0 : (int) $planet['id_owner'];
        if ($receiver !== $owner) {
            (new \Xmke\Xnova\Game\Score\ScoreChange())->unitSet($ships, -1)->apply($owner);
            (new \Xmke\Xnova\Game\Score\ScoreChange())->unitSet($ships)->apply($receiver);
        }
        if ($planet === null) {
            return;
        }

        // Resources of the planet and its ships (planets_ships): one statement.
        Database::query(
            'UPDATE ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN_SHIPS . ' SET ' . implode(', ', $assignments) . ' WHERE p.universe_id = {{universe}} AND p.id = ?',
            '', [...$parameters, $planet['id']]
        );
    }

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
    public static function storeGoods( $FleetRow, $Start = false ) {
        $location = $Start ? 'fleet_start_' : 'fleet_end_';
        Database::query(
            'UPDATE {{table}} SET `metal` = `metal` + ?, `crystal` = `crystal` + ?, `deuterium` = `deuterium` + ?
             WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ? LIMIT 1;',
            'planets',
            [
                $FleetRow['fleet_resource_metal'], $FleetRow['fleet_resource_crystal'], $FleetRow['fleet_resource_deuterium'],
                $FleetRow[$location . 'galaxy'], $FleetRow[$location . 'system'], $FleetRow[$location . 'planet'], $FleetRow[$location . 'type'],
            ]
        );
    }
}
