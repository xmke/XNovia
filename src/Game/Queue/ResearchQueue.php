<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Queue;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Game\Player;

/**
 * Research in progress: completion and laboratory availability.
 */
final class ResearchQueue
{
    public static function handle( &$CurrentPlanet, &$CurrentUser ) {
        global $resource;

        if ($CurrentUser['b_tech_planet'] != 0) {
            // Research is underway on one of the player's colonies.
            if ($CurrentUser['b_tech_planet'] != $CurrentPlanet['id']) {
                // and not on the current one
                $ThePlanet = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$CurrentUser['b_tech_planet']]);
            } else {
                $ThePlanet = $CurrentPlanet;
            }

            if ($ThePlanet['b_tech']    <= time() &&
                $ThePlanet['b_tech_id'] != 0) {
                // The current research is complete.
                $CurrentUser = Player::withTechnology($CurrentUser);
                $CurrentUser[$resource[$ThePlanet['b_tech_id']]]++;
                // Update the planet where the technology was researched.
                $QryUpdatePlanet  = "UPDATE {{table}} SET ";
                $QryUpdatePlanet .= "`b_tech` = '0', ";
                $QryUpdatePlanet .= "`b_tech_id` = '0' ";
                $QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
                // Only the request that completes this research applies it (no double level or points).
                $QryUpdatePlanet .= "`id` = ? AND `b_tech_id` = ?;";
                if (Database::query($QryUpdatePlanet, 'planets', [$ThePlanet['id'], $ThePlanet['b_tech_id']])->rowCount() !== 1) {
                    return ['WorkOn' => '', 'OnWork' => false];
                }
                (new \Xmke\Xnova\Game\Score\ScoreChange())
                    ->levels((int) $ThePlanet['b_tech_id'], (int) $CurrentUser[$resource[$ThePlanet['b_tech_id']]] - 1, (int) $CurrentUser[$resource[$ThePlanet['b_tech_id']]])
                    ->apply((int) $CurrentUser['id']);

                // Store the new technology level on the player record
                // Update the score as well.
                $QryUpdateUser    = "UPDATE {{table}} SET ";
                $QryUpdateUser   .= "`b_tech_planet` = '0' ";
                $QryUpdateUser   .= "WHERE universe_id = {{universe}} AND ";
                $QryUpdateUser   .= "`id` = ?;";
                Database::query($QryUpdateUser, 'users', [$CurrentUser['id']]);

                $QryUpdateUser    = "UPDATE {{table}} SET ";
                $QryUpdateUser .= Database::identifier($resource[$ThePlanet['b_tech_id']]) . ' = ? ';
                $QryUpdateUser   .= "WHERE universe_id = {{universe}} AND ";
                $QryUpdateUser   .= "`uid` = ?;";
                Database::query($QryUpdateUser, 'users_tech', [$CurrentUser[$resource[$ThePlanet['b_tech_id']]], $CurrentUser['id']]);
                $ThePlanet["b_tech_id"] = 0;
                if ($ThePlanet['id'] == $CurrentPlanet['id']) {
                    $CurrentPlanet = $ThePlanet;
                }
                $Result['WorkOn'] = "";
                $Result['OnWork'] = false;

            } elseif ($ThePlanet["b_tech_id"] == 0) {
                // No research is running although one was flagged
                // (left over from an interrupted request): clear the flag.
                // Update the record for the active research.
                Database::query('UPDATE {{table}} SET `b_tech_planet` = \'0\'  WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$CurrentUser['id']]);
                $Result['WorkOn'] = "";
                $Result['OnWork'] = false;

            } else {
                // Research is still underway on this planet.
                $Result['WorkOn'] = $ThePlanet;
                $Result['OnWork'] = true;
            }
        } else {
            $Result['WorkOn'] = "";
            $Result['OnWork'] = false;
        }

        return $Result;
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
    /**
     * OGame rule, unless the setting BuildLabWhileRun is 1: the research lab cannot be upgraded
     * (or demolished) while a research is running on any planet, and no research can start on a
     * planet whose research lab is in the building queue.
     */
    public static function labRuleApplies(): bool
    {
        global $game_config;
        return (string) ($game_config['BuildLabWhileRun'] ?? '0') !== '1';
    }

    /** Whether the research lab (31) is anywhere in the building queue of the planet. */
    public static function labInQueue(array $planet): bool
    {
        $queue = (string) ($planet['b_building_id'] ?? '0');
        if ($queue === '' || $queue === '0') {
            return false;
        }
        foreach (explode(';', $queue) as $entry) {
            if ((int) explode(',', $entry)[0] === 31) {
                return true;
            }
        }
        return false;
    }

    /** Whether the player may put the research lab in a building queue. */
    public static function canUpgradeLab(array $user): bool
    {
        return !self::labRuleApplies() || (int) ($user['b_tech_planet'] ?? 0) === 0;
    }

    /** Whether a research may start on this planet. */
    public static function labAvailable( $CurrentPlanet ) {
        return !self::labRuleApplies() || !self::labInQueue($CurrentPlanet);
    }
}
