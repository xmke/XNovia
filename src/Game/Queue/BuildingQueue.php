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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\ElementCost;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Sales;
use Xmke\Xnova\Game\Score\ScoreChange;

/**
 * Building queue of a planet: adding, cancelling, removing, starting and completing levels.
 * An entry is "element,level,duration,end time,build|destroy[,discount paid]"; entries are separated by ";".
 */
final class BuildingQueue
{
    /** Buildings that award mining experience. */
    private const array XP_BUILDINGS = [1, 2, 3, 22, 23, 24];

    /** Adds a level to build ($AddMode) or to tear down; returns its position in the queue, or false when full. */
    public static function add(&$CurrentPlanet, $CurrentUser, $Element, $AddMode = true)
    {
        global $resource;
        // No work on the research lab while a research is running (ResearchQueue::labRuleApplies()).
        if ((int) $Element === 31 && !ResearchQueue::canUpgradeLab($CurrentUser)) {
            return false;
        }
        $QueueArray = $CurrentPlanet['b_building_id'] != 0 ? explode(';', $CurrentPlanet['b_building_id']) : [];
        $ActualCount = count($QueueArray);
        $QueueID = $ActualCount < MAX_BUILDING_QUEUE_SIZE ? $ActualCount + 1 : false;
        if ($QueueID != false) {
            // Levels the queued entries of the element add (constructions) or remove (demolitions).
            $shift = 0;
            foreach ($QueueArray as $entry) {
                $queued = explode(',', $entry);
                if ($queued[0] == $Element) {
                    $shift += ($queued[4] ?? 'build') === 'destroy' ? -1 : 1;
                }
            }
            $build = $AddMode == true;
            $ActualLevel = $CurrentPlanet[$resource[$Element]];
            $BuildLevel = $ActualLevel + $shift + ($build ? 1 : -1);
            // Duration computed at the level reached once the queued levels are done.
            if ($shift != 0) {
                $CurrentPlanet[$resource[$Element]] += $shift;
            }
            $BuildTime = $build ? ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element) : ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element) / 2;
            if ($shift != 0) {
                $CurrentPlanet[$resource[$Element]] -= $shift;
            }
            $BuildEndTime = $QueueID == 1 ? time() + $BuildTime : explode(',', $QueueArray[$ActualCount - 1])[3] + $BuildTime;
            $QueueArray[$ActualCount] = $Element . ',' . $BuildLevel . ',' . $BuildTime . ',' . $BuildEndTime . ',' . ($build ? 'build' : 'destroy');
            $CurrentPlanet['b_building_id'] = implode(';', $QueueArray);
        }
        return $QueueID;
    }

    /** Cancels the level in progress and refunds what was paid; true when other levels wait. */
    public static function cancel(&$CurrentPlanet, &$CurrentUser)
    {
        $NewQueue = '0';
        $ReturnValue = false;
        if ($CurrentPlanet['b_building_id'] != 0) {
            $QueueArray = explode(';', $CurrentPlanet['b_building_id']);
            $CanceledIDArray = explode(',', $QueueArray[0]);
            $Element = $CanceledIDArray[0];
            $BuildMode = $CanceledIDArray[4];
            if (count($QueueArray) > 1) {
                // Example: Metal mine 40 | Missile silo 30 | Missile silo 31 | Metal mine 41; cancelling the
                // first one gives Missile silo 30 | Missile silo 31 | Metal mine 40 (levels and end times shift).
                array_shift($QueueArray);
                self::reschedule($QueueArray, 0, time(), $Element, $BuildMode, $CurrentUser, $CurrentPlanet);
                $NewQueue = implode(';', $QueueArray);
                $ReturnValue = true;
            }
            // Demolition costs half the construction price; the discount paid when the construction
            // started goes back (entries older than the sales: none).
            $Needed = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0];
            // Only a started entry was paid (the queue worker pays it when it starts it).
            if ($Element != false && (int) $CurrentPlanet['b_building'] !== 0) {
                $Needed = ElementCost::price($CurrentUser, $CurrentPlanet, (int) $Element, true, $BuildMode == 'destroy', Sales::clamp($CanceledIDArray[5] ?? 0));
            }
            // Refunded by difference (the background worker adds the production to the same row)
            // and once: only while the queue is still the one read here.
            $refunded = Database::query(
                'UPDATE {{table}} SET `metal` = `metal` + ?, `crystal` = `crystal` + ?, `deuterium` = `deuterium` + ?, `b_building_id` = ?, `b_building` = 0
                 WHERE universe_id = {{universe}} AND `id` = ? AND COALESCE(`b_building_id`, \'\') = ? AND `b_building` = ?',
                'planets', [$Needed['metal'], $Needed['crystal'], $Needed['deuterium'], $NewQueue, $CurrentPlanet['id'], (string) $CurrentPlanet['b_building_id'], $CurrentPlanet['b_building']]
            )->rowCount() === 1;
            if (!$refunded) {
                return false;
            }
            $CurrentPlanet['metal'] += $Needed['metal'];
            $CurrentPlanet['crystal'] += $Needed['crystal'];
            $CurrentPlanet['deuterium'] += $Needed['deuterium'];
        }
        $CurrentPlanet['b_building_id'] = $NewQueue;
        $CurrentPlanet['b_building'] = '0';
        return $ReturnValue;
    }

    /** Removes a waiting entry (position 2 or more: the first one is cancelled with cancel()). */
    public static function remove(&$CurrentPlanet, $CurrentUser, $QueueID)
    {
        $QueueID = (int) $QueueID;
        $CurrentQueue = (string) $CurrentPlanet['b_building_id'];
        $QueueArray = $CurrentQueue !== '0' && $CurrentQueue !== '' ? explode(';', $CurrentQueue) : [];
        if ($QueueID > 1 && $QueueID <= count($QueueArray)) {
            $removed = explode(',', $QueueArray[$QueueID - 1]);
            $endTime = (int) explode(',', $QueueArray[$QueueID - 2])[3];
            array_splice($QueueArray, $QueueID - 1, 1);
            self::reschedule($QueueArray, $QueueID - 1, $endTime, $removed[0], $removed[4] ?? 'build', $CurrentUser, $CurrentPlanet);
            $CurrentPlanet['b_building_id'] = implode(';', $QueueArray);
        }
        return $QueueID;
    }

    /**
     * Entries from $from on, after an entry of $Element was taken out: the later levels of the same element
     * move one level down (construction taken out) or up (demolition), and the end times follow each other.
     */
    private static function reschedule(array &$QueueArray, int $from, $BuildEndTime, $Element, $BuildMode, $CurrentUser, $CurrentPlanet): void
    {
        $LevelShift = $BuildMode === 'destroy' ? 1 : -1;
        for ($ID = $from; $ID < count($QueueArray); $ID++) {
            $entry = explode(',', $QueueArray[$ID]);
            if ($Element == $entry[0]) {
                $entry[1] = (int) $entry[1] + $LevelShift;
                // Same duration as add(): a demolition down to level N takes half the time of
                // the level above the one it tears down (N + 2), like the information page.
                $entry[2] = ($entry[4] ?? 'build') === 'destroy'
                    ? ElementCost::buildTime($CurrentUser, $CurrentPlanet, (int) $entry[0], $entry[1] + 2) / 2
                    : ElementCost::buildTime($CurrentUser, $CurrentPlanet, (int) $entry[0], $entry[1]);
            }
            $BuildEndTime += $entry[2];
            $entry[3] = $BuildEndTime;
            $QueueArray[$ID] = implode(',', $entry);
        }
    }

    /** Pays and starts the first affordable entry; the others are dropped with a message to the player. */
    public static function startNext(&$CurrentPlanet, $CurrentUser)
    {
        global $lang, $resource;
        // Nothing to do while a construction is running, or when the queue is empty.
        if ($CurrentPlanet['b_building'] != 0 || (string) $CurrentPlanet['b_building_id'] === '0' || (string) $CurrentPlanet['b_building_id'] === '') {
            return;
        }
        $BuildEndTime = '0';
        $NewQueue = '0';
        $Paid = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0];
        if ($CurrentPlanet['b_building_id'] != 0) {
            $QueueArray = explode(';', $CurrentPlanet['b_building_id']);
            while ($QueueArray !== []) {
                $ListIDArray = explode(',', $QueueArray[0]);
                $Element = $ListIDArray[0];
                $ForDestroy = $ListIDArray[4] == 'destroy';
                $HaveNoMoreLevel = $ForDestroy && $CurrentPlanet[$resource[$Element]] == 0;
                $HaveResources = ElementCost::isBuyable($CurrentUser, $CurrentPlanet, $Element, true, $ForDestroy) && !$HaveNoMoreLevel;
                if ($HaveResources == true) {
                    // The discount paid goes with the entry (6th field): a cancellation refunds what was paid.
                    $paidDiscount = $ForDestroy ? 0 : Sales::discount((int) $Element);
                    $ListIDArray[5] = $paidDiscount;
                    $QueueArray[0] = implode(',', array_slice($ListIDArray, 0, 6));
                    $Needed = ElementCost::price($CurrentUser, $CurrentPlanet, (int) $Element, true, $ForDestroy, $paidDiscount);
                    // Affordable (isBuyable above); the floor guards against rounding.
                    $CurrentPlanet['metal'] = max(0, $CurrentPlanet['metal'] - $Needed['metal']);
                    $CurrentPlanet['crystal'] = max(0, $CurrentPlanet['crystal'] - $Needed['crystal']);
                    $CurrentPlanet['deuterium'] = max(0, $CurrentPlanet['deuterium'] - $Needed['deuterium']);
                    $Paid = $Needed;
                    $BuildEndTime = $ListIDArray[3];
                    $NewQueue = implode(';', $QueueArray) ?: '0';
                    break;
                }
                $ElementName = $lang['tech'][$Element];
                if ($HaveNoMoreLevel == true) {
                    $Message = Language::format($lang['sys_nomore_level'], ['building' => $ElementName]);
                } else {
                    $Needed = ElementCost::cost($CurrentUser, $CurrentPlanet, $Element, true, $ForDestroy);
                    $Message = Language::format($lang['sys_notenough_money'], [
                        'building' => $ElementName,
                        'metal' => Format::number($CurrentPlanet['metal']),
                        'metalLabel' => $lang['Metal'],
                        'crystal' => Format::number($CurrentPlanet['crystal']),
                        'crystalLabel' => $lang['Crystal'],
                        'deuterium' => Format::number($CurrentPlanet['deuterium']),
                        'deuteriumLabel' => $lang['Deuterium'],
                        'costMetal' => Format::number($Needed['metal']),
                        'costMetalLabel' => $lang['Metal'],
                        'costCrystal' => Format::number($Needed['crystal']),
                        'costCrystalLabel' => $lang['Crystal'],
                        'costDeuterium' => Format::number($Needed['deuterium']),
                        'costDeuteriumLabel' => $lang['Deuterium'],
                    ]);
                }
                Mailbox::send($CurrentUser['id'], 1, time(), 99, $lang['sys_buildlist'], $lang['sys_buildlist_fail'], $Message);
                array_shift($QueueArray);
            }
        }
        // Paid by difference (the background worker adds the production to the same row) and
        // once: no construction may have started meanwhile, and the resources must still be there.
        $started = Database::query(
            'UPDATE {{table}} SET `metal` = GREATEST(`metal` - ?, 0), `crystal` = GREATEST(`crystal` - ?, 0), `deuterium` = GREATEST(`deuterium` - ?, 0), `b_building` = ?, `b_building_id` = ?
             WHERE universe_id = {{universe}} AND `id` = ? AND `b_building` = 0 AND `metal` >= ? AND `crystal` >= ? AND `deuterium` >= ?',
            'planets', [$Paid['metal'], $Paid['crystal'], $Paid['deuterium'], $BuildEndTime, $NewQueue, $CurrentPlanet['id'], $Paid['metal'], $Paid['crystal'], $Paid['deuterium']]
        )->rowCount() === 1;
        if (!$started) {
            // Changed by another request: the page goes on with the stored state.
            $CurrentPlanet = array_merge($CurrentPlanet, Database::fetch(
                'SELECT `metal`, `crystal`, `deuterium`, `b_building`, `b_building_id` FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?',
                'planets', [$CurrentPlanet['id']]
            ) ?? []);
            return;
        }
        $CurrentPlanet['b_building'] = $BuildEndTime;
        $CurrentPlanet['b_building_id'] = $NewQueue;
    }

    /** Applies the first entry once its end time has passed (level, fields, points, mining experience). */
    public static function complete(&$CurrentPlanet, &$CurrentUser)
    {
        global $resource;
        if ($CurrentPlanet['b_building_id'] == 0) {
            $CurrentPlanet['b_building'] = 0;
            $CurrentPlanet['b_building_id'] = 0;
            Database::query('UPDATE {{table}} SET `b_building` = ? , `b_building_id` = ? WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$CurrentPlanet['b_building'], $CurrentPlanet['b_building_id'], $CurrentPlanet['id']]);
            return false;
        }
        $CurrentQueue = $CurrentPlanet['b_building_id'];
        $QueueArray = explode(';', $CurrentQueue);
        $BuildArray = explode(',', array_shift($QueueArray));
        $Element = $BuildArray[0];
        $ForDestroy = $BuildArray[4] == 'destroy';
        if (floor($BuildArray[3]) > time() || (int) $CurrentPlanet['b_building'] === 0) {
            return false; // not due, or not started (paid) yet
        }
        $Needed = ElementCost::cost($CurrentUser, $CurrentPlanet, $Element, true, $ForDestroy);
        // Mining experience: + cost / 1000 for a level, - 3 * cost / 1000 for a teardown.
        if (in_array($Element, self::XP_BUILDINGS)) {
            $Units = $Needed['metal'] + $Needed['crystal'] + $Needed['deuterium'];
            $xpDelta = $ForDestroy ? -(($Units * 3) / 1000) : $Units / 1000;
            $CurrentUser['xp_miner'] += $xpDelta;
        }
        // Level, used fields and fields of a moon base (each level adds fields to a moon) move
        // by one, up for a construction, down for a demolition.
        $step = $ForDestroy ? -1 : 1;
        $fieldsStep = 0;
        $maxStep = 0;
        if ($CurrentPlanet['planet_type'] == 3 && $Element == 41) {
            $fieldsStep = $step;
            $maxStep = $step * FIELDS_BY_MOONBASIS_LEVEL;
        } elseif ($CurrentPlanet['planet_type'] == 1 || ($CurrentPlanet['planet_type'] == 3 && $Element != 0)) {
            $fieldsStep = $step;
        } else {
            $step = 0;
        }
        $column = Database::identifier($resource[$Element]);
        $newQueue = $QueueArray === [] ? 0 : implode(';', $QueueArray);
        // Only the call that completes this queue entry applies it (no double level or points):
        // the queue must still be the one read. Changes by difference, never below zero.
        $completed = Database::query(
            "UPDATE {{table}} SET {$column} = GREATEST({$column} + ?, 0), `b_building` = 0, `b_building_id` = ?,
                shipyard_due = IF(shipyard_due IS NULL, NULL, 0), `field_current` = GREATEST(`field_current` + ?, 0), `field_max` = GREATEST(`field_max` + ?, 0), "
            . \Xmke\Xnova\Game\Planet\ResourceUpdate::INVALIDATE . '
             WHERE universe_id = {{universe}} AND `id` = ? AND COALESCE(`b_building_id`, \'\') = ? AND `b_building` = ?',
            'planets', [$step, $newQueue, $fieldsStep, $maxStep, $CurrentPlanet['id'], $CurrentQueue, $CurrentPlanet['b_building']]
        )->rowCount() === 1;
        if (!$completed) {
            return false;
        }
        $oldLevel = (int) $CurrentPlanet[$resource[$Element]];
        $CurrentPlanet[$resource[$Element]] = max(0, $oldLevel + $step);
        $CurrentPlanet['b_building'] = 0;
        $CurrentPlanet['b_building_id'] = $newQueue;
        $CurrentPlanet['field_current'] = max(0, (int) $CurrentPlanet['field_current'] + $fieldsStep);
        $CurrentPlanet['field_max'] = max(0, (int) $CurrentPlanet['field_max'] + $maxStep);
        $newLevel = (int) $CurrentPlanet[$resource[$Element]];
        if ($newLevel !== $oldLevel) {
            (new ScoreChange())->levels((int) $Element, $oldLevel, $newLevel)->apply((int) $CurrentUser['id']);
        }
        if (($xpDelta ?? 0) != 0) {
            // By difference: the player may complete constructions on several planets.
            Database::query('UPDATE {{table}} SET `xp_miner` = `xp_miner` + ? WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$xpDelta, $CurrentUser['id']]);
        }
        return true;
    }

    /**
     * Saves the queue changed by a player's action, only if the queue is still the one read
     * ($before: b_building_id and b_building as read): the queue worker completes and starts the
     * constructions at the same time. False when it changed meanwhile (read it again, retry).
     * @param array{0: string, 1: string}|null $before
     */
    public static function savePlanet($CurrentPlanet, ?array $before = null): bool
    {
        if ($before === null) {
            Database::query('UPDATE {{table}} SET `b_building_id` = ?, `b_building` = ? WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$CurrentPlanet['b_building_id'], $CurrentPlanet['b_building'], $CurrentPlanet['id']]);
            return true;
        }
        return Database::query(
            'UPDATE {{table}} SET `b_building_id` = ?, `b_building` = ? WHERE universe_id = {{universe}} AND `id` = ? AND COALESCE(`b_building_id`, \'\') = ? AND `b_building` = ?',
            'planets', [(string) $CurrentPlanet['b_building_id'], $CurrentPlanet['b_building'], $CurrentPlanet['id'], $before[0], $before[1]]
        )->rowCount() === 1;
    }

    /**
     * Queue worker: completes the entries whose end time has passed and starts the next ones
     * (paid then), as long as some are due at $now. Each step is guarded on the stored queue: a
     * step that finds it changed (a player's action) stops, the next tick goes on.
     * @return int steps applied (completions and starts)
     */
    public static function process(array &$CurrentPlanet, array &$CurrentUser, int $now): int
    {
        $steps = 0;
        // A queue cannot have more entries than this: a bound against any loop.
        for ($round = 0; $round < 2 * MAX_BUILDING_QUEUE_SIZE + 2; $round++) {
            $queue = (string) $CurrentPlanet['b_building_id'];
            if ($queue === '0' || $queue === '') {
                break;
            }
            if ((int) $CurrentPlanet['b_building'] === 0) {
                // Waiting entry (added by the player, or after a completion): paid and started,
                // or dropped with a message when it cannot be paid.
                $before = [(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']];
                self::startNext($CurrentPlanet, $CurrentUser);
                if ([(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']] === $before) {
                    break; // changed by another request: read again at the next tick
                }
                $steps++;
                continue;
            }
            if ((int) $CurrentPlanet['b_building'] > $now) {
                break; // running
            }
            if (!self::complete($CurrentPlanet, $CurrentUser)) {
                break;
            }
            $steps++;
        }
        return $steps;
    }

    public static function saveUser($CurrentUser)
    {
        Database::query('UPDATE {{table}} SET `xp_miner` = ? WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$CurrentUser['xp_miner'], $CurrentUser['id']]);
    }
}
