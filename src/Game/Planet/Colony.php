<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Core\Database;

/**
 * Abandoning a colony (and its moon).
 */
final class Colony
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
    public static function abandon($user,$planetrow) {
           $destroyedAt = time() + 3600; // Time before the planet disappears from the galaxy
           $DeleteMoon = false;
           if ($planetrow["planet_type"]==1){
           //Check whether the colony being abandoned has a moon.
              $QryWithMoon  = "SELECT * FROM {{table}} ";
              $QryWithMoon .= "WHERE universe_id = {{universe}} AND ";
              $QryWithMoon .= "`destroyed` = '0' AND ";
              $QryWithMoon .= "`galaxy` = ? AND ";
              $QryWithMoon .= "`system` = ? AND ";
              $QryWithMoon .= "`planet` = ? AND ";
              $QryWithMoon .= "`id_owner` = ? ;";
              $IsMoon = Database::fetch($QryWithMoon, 'moons', [$planetrow['galaxy'], $planetrow['system'], $planetrow['planet'], $user['id']]);
              if($IsMoon){
              // The moon of the colony is removed as well
                    $DeleteMoon = true;
                }

           //Mark the colony for destruction.
              $QryUpdatePlanet = "UPDATE {{table}} SET ";
              $QryUpdatePlanet .= "`destroyed` = ?, ";
              $QryUpdatePlanet .= "`id_owner` = '0' ";
              $QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
              $QryUpdatePlanet .= "`id` = ? LIMIT 1;";
              $abandoned = Database::fetch('SELECT * FROM ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN . ' WHERE universe_id = {{universe}} AND `id` = ? AND `id_owner` = ?', '', [$user['current_planet'], $user['id']]);
              Database::query($QryUpdatePlanet, 'planets', [$destroyedAt, $user['current_planet']]);
              if ($abandoned !== null) {
                 (new \Xmke\Xnova\Game\Score\ScoreChange())->planet($abandoned, -1)->apply((int) $user['id']);
              }

              //When removing a moon.
           }elseif($planetrow["planet_type"]==3){
              $DeleteMoon = true;
           }

           if ($DeleteMoon){
              $moon = Database::fetch('SELECT * FROM ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN . " WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = '3' AND `id_owner` = ?", '', [$planetrow['galaxy'], $planetrow['system'], $planetrow['planet'], $user['id']]);
              if ($moon !== null) {
                 (new \Xmke\Xnova\Game\Score\ScoreChange())->planet($moon, -1)->apply((int) $user['id']);
              }
              $QryDeleteMoon = "DELETE FROM {{table}} ";
              $QryDeleteMoon .= "WHERE universe_id = {{universe}} AND ";
              $QryDeleteMoon .= "`galaxy` = ? AND ";
              $QryDeleteMoon .= "`system` = ? AND ";
              $QryDeleteMoon .= "`planet` = ? AND ";
              $QryDeleteMoon .= "`planet_type` = '3' AND ";
              $QryDeleteMoon .= "`id_owner` = ? ;";
              Database::query($QryDeleteMoon, 'planets', [$planetrow['galaxy'], $planetrow['system'], $planetrow['planet'], $user['id']]);

              $QryDeleteMoonRecord  = "DELETE FROM {{table}} ";
              $QryDeleteMoonRecord .= "WHERE universe_id = {{universe}} AND ";
              $QryDeleteMoonRecord .= "`galaxy` = ? AND ";
              $QryDeleteMoonRecord .= "`system` = ? AND ";
              $QryDeleteMoonRecord .= "`planet` = ? AND ";
              $QryDeleteMoonRecord .= "`id_owner` = ? ;";
              Database::query($QryDeleteMoonRecord, 'moons', [$planetrow['galaxy'], $planetrow['system'], $planetrow['planet'], $user['id']]);

              $QryResetGalaxyMoon  = "UPDATE {{table}} SET ";
              $QryResetGalaxyMoon .= "`id_moon` = '0' ";
              $QryResetGalaxyMoon .= "WHERE universe_id = {{universe}} AND ";
              $QryResetGalaxyMoon .= "`galaxy` = ? AND ";
              $QryResetGalaxyMoon .= "`system` = ? AND ";
              $QryResetGalaxyMoon .= "`planet` = ? ;";
              Database::query($QryResetGalaxyMoon, 'galaxy', [$planetrow['galaxy'], $planetrow['system'], $planetrow['planet']]);

           }

        }

    /**
         * Whether a fleet is still flying from or to this planet (or moon).
         */
    public static function hasFleets($planetrow){
           $coordinates = [$planetrow['galaxy'], $planetrow['system'], $planetrow['planet']];
           $moonOnly = $planetrow['planet_type'] == 3;
           $startType = $moonOnly ? ' AND `fleet_start_type` = 3' : '';
           $endType = $moonOnly ? ' AND `fleet_end_type` = 3' : '';
           $fleet = Database::fetch(
              "SELECT 1 FROM {{table}}
               WHERE universe_id = {{universe}} AND ((`fleet_start_galaxy` = ? AND `fleet_start_system` = ? AND `fleet_start_planet` = ?{$startType})
                  OR (`fleet_end_galaxy` = ? AND `fleet_end_system` = ? AND `fleet_end_planet` = ?{$endType} AND `fleet_mess` <> 1))
               LIMIT 1",
              'fleets', [...$coordinates, ...$coordinates]
           );
           return $fleet !== null;
        }
}
