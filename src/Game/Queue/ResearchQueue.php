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
    /**
     * Research running for the player, read only (the queue worker completes it): the planet
     * researching (WorkOn) and whether one runs (OnWork).
     * @return array{WorkOn: array<string, mixed>|string, OnWork: bool}
     */
    public static function status($CurrentPlanet, $CurrentUser): array
    {
        $Result = ['WorkOn' => '', 'OnWork' => false];
        if ($CurrentUser['b_tech_planet'] == 0) {
            return $Result;
        }
        $ThePlanet = $CurrentUser['b_tech_planet'] != $CurrentPlanet['id']
            ? Database::fetch('SELECT id, name, b_tech_id, b_tech, b_tech_discount, metal, crystal, deuterium, laboratory, energy_max
                 FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$CurrentUser['b_tech_planet']])
            : $CurrentPlanet;
        if ($ThePlanet !== null && $ThePlanet['b_tech_id'] != 0) {
            $Result = ['WorkOn' => $ThePlanet, 'OnWork' => true];
        }
        return $Result;
    }

    /**
     * Completes the research of a planet once its time has come (queue worker): level, points,
     * production of the planets for the energy technology. Only one call applies it.
     * @param array<string, mixed> $ThePlanet planets row
     * @param array<string, mixed> $CurrentUser users row with users_tech
     * @return bool whether this call completed it
     */
    public static function complete(array $ThePlanet, array $CurrentUser, int $now): bool
    {
        global $resource;
        if ($ThePlanet['b_tech_id'] == 0 || $ThePlanet['b_tech'] > $now || !isset($resource[$ThePlanet['b_tech_id']])) {
            return false;
        }
        $CurrentUser = Player::withTechnology($CurrentUser);
        $column = $resource[$ThePlanet['b_tech_id']];
        // Only the call that clears this research applies it (no double level or points).
        if (Database::query("UPDATE {{table}} SET `b_tech` = '0', `b_tech_id` = '0', `b_tech_discount` = 0 WHERE universe_id = {{universe}} AND `id` = ? AND `b_tech_id` = ? AND `b_tech` = ?;", 'planets', [$ThePlanet['id'], $ThePlanet['b_tech_id'], $ThePlanet['b_tech']])->rowCount() !== 1) {
            return false;
        }
        $level = (int) ($CurrentUser[$column] ?? 0);
        // By difference: nothing else changes a research level meanwhile, but no value is overwritten.
        Database::query('UPDATE {{table}} SET ' . Database::identifier($column) . ' = ' . Database::identifier($column) . ' + 1 WHERE universe_id = {{universe}} AND `uid` = ?;', 'users_tech', [$CurrentUser['id']]);
        Database::query("UPDATE {{table}} SET `b_tech_planet` = '0' WHERE universe_id = {{universe}} AND `id` = ? AND `b_tech_planet` = ?;", 'users', [$CurrentUser['id'], $ThePlanet['id']]);
        (new \Xmke\Xnova\Game\Score\ScoreChange())->levels((int) $ThePlanet['b_tech_id'], $level, $level + 1)->apply((int) $CurrentUser['id']);
        if ($column === 'energy_tech') {
            // Fusion plants produce more energy: computed again by the resource worker.
            \Xmke\Xnova\Game\Planet\ResourceUpdate::invalidatePlayer((int) $CurrentUser['id']);
        }
        return true;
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
