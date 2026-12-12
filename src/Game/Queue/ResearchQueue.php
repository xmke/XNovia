<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

/**
 * This file is part of XNova:Legacies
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
 */

namespace Xmke\Xnova\Game\Queue;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Game\Player;

/** Research in progress: completion and laboratory availability. */
final class ResearchQueue
{
    /** Completes the research of the player once its time has come; returns the planet researching (WorkOn) if any. */
    public static function handle( &$CurrentPlanet, &$CurrentUser ) {
        global $resource;
        $Result = ['WorkOn' => '', 'OnWork' => false];
        if ($CurrentUser['b_tech_planet'] == 0) {
            return $Result;
        }
        // Research is underway on one of the player's planets.
        $ThePlanet = $CurrentUser['b_tech_planet'] != $CurrentPlanet['id']
            ? Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$CurrentUser['b_tech_planet']])
            : $CurrentPlanet;
        if ($ThePlanet['b_tech'] <= time() && $ThePlanet['b_tech_id'] != 0) {
            // The current research is complete.
            $CurrentUser = Player::withTechnology($CurrentUser);
            $column = $resource[$ThePlanet['b_tech_id']];
            $CurrentUser[$column]++;
            // Only the request that completes this research applies it (no double level or points).
            if (Database::query("UPDATE {{table}} SET `b_tech` = '0', `b_tech_id` = '0' WHERE universe_id = {{universe}} AND `id` = ? AND `b_tech_id` = ?;", 'planets', [$ThePlanet['id'], $ThePlanet['b_tech_id']])->rowCount() !== 1) {
                return $Result;
            }
            (new \Xmke\Xnova\Game\Score\ScoreChange())->levels((int) $ThePlanet['b_tech_id'], (int) $CurrentUser[$column] - 1, (int) $CurrentUser[$column])->apply((int) $CurrentUser['id']);
            Database::query("UPDATE {{table}} SET `b_tech_planet` = '0' WHERE universe_id = {{universe}} AND `id` = ?;", 'users', [$CurrentUser['id']]);
            Database::query('UPDATE {{table}} SET ' . Database::identifier($column) . ' = ? WHERE universe_id = {{universe}} AND `uid` = ?;', 'users_tech', [$CurrentUser[$column], $CurrentUser['id']]);
            if ($column === 'energy_tech') {
                // Fusion plants produce more energy: computed again by the background worker.
                \Xmke\Xnova\Game\Planet\ResourceUpdate::invalidatePlayer((int) $CurrentUser['id']);
            }
            $ThePlanet['b_tech_id'] = 0;
            if ($ThePlanet['id'] == $CurrentPlanet['id']) {
                $CurrentPlanet = $ThePlanet;
            }
        } elseif ($ThePlanet['b_tech_id'] == 0) {
            // No research is running although one was flagged (left over from an interrupted request): clear the flag.
            Database::query("UPDATE {{table}} SET `b_tech_planet` = '0'  WHERE universe_id = {{universe}} AND `id` = ?;", 'users', [$CurrentUser['id']]);
        } else {
            $Result = ['WorkOn' => $ThePlanet, 'OnWork' => true];
        }
        return $Result;
    }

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
