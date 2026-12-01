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

if (!defined('INSIDE')) {
	die("Hacking attempt");
}

require_once ROOT_PATH . 'includes/ResolveMissileAttack.php';

// $pendingMissiles and $dueAt come from \Xmke\Xnova\Game\DueEvents::find() (common.php).
$dueAt ??= time();
$pendingMissiles ??= [];
foreach ($pendingMissiles as $id) {
    Database::transaction(static function () use ($id, $dueAt, $lang): void {
        $missile = Database::fetch(
            'SELECT id, galaxy, `system`, planet, owner, target_id, missile_count, primary_target
             FROM {{table}} WHERE id = ? AND impact_time <= ? FOR UPDATE',
            'iraks', [$id, $dueAt]
        );
        if ($missile === null) {
            return;
        }

        $fields = [
            'missile_launcher', 'small_laser', 'big_laser', 'gauss_cannon', 'ion_cannon', 'plasma_cannon',
            'small_protection_shield', 'big_protection_shield', 'interplanetary_missile', 'interceptor_missile',
        ];
        $columns = implode(', ', $fields);
        $target = Database::fetch(
            "SELECT id, name, {$columns} FROM {{table}}
             WHERE id_owner = ? AND galaxy = ? AND `system` = ? AND planet = ? AND planet_type = 1 AND destroyed = 0
             ORDER BY id LIMIT 1 FOR UPDATE",
            'planets', [$missile['target_id'], $missile['galaxy'], $missile['system'], $missile['planet']]
        );
        if ($target !== null && (int) $missile['missile_count'] > 0) {
            $defender = Database::fetch('SELECT defence_tech FROM {{table}} WHERE uid = ?', 'users_tech', [$missile['target_id']]);
            $attacker = Database::fetch('SELECT military_tech FROM {{table}} WHERE uid = ?', 'users_tech', [$missile['owner']]);
            $defences = array_map(static fn($field) => (int) $target[$field], $fields);
            $primary = (int) $missile['primary_target'];
            $impact = ResolveMissileAttack(
                (int) ($defender['defence_tech'] ?? 0), (int) ($attacker['military_tech'] ?? 0),
                (int) $missile['missile_count'], $defences, $primary >= 0 && $primary <= 7 ? $primary : 0
            );
            $assignments = [];
            $remaining = [];
            foreach ($fields as $index => $field) {
                $assignments[] = "`{$field}` = ?";
                // MySQL interprets an integer bound to an ENUM as its ordinal.
                $remaining[] = (string) (int) $impact['remaining'][$index];
            }
            Database::query('UPDATE {{table}} SET ' . implode(', ', $assignments) . ' WHERE id = ?', 'planets', [...$remaining, $target['id']]);
            $elements = array_flip(\Xmke\Xnova\Game\GameData::columns());
            $before = $after = [];
            foreach ($fields as $index => $field) {
                $before[$elements[$field]] = $defences[$index];
                $after[$elements[$field]] = (int) $impact['remaining'][$index];
            }
            (new \Xmke\Xnova\Game\Score\ScoreChange())->losses($before, $after)->apply((int) $missile['target_id']);
            $destroyed = array_sum(array_slice($impact['destroyed'], 0, 9));
            $report = sprintf(
                $lang['missile_attack_report'],
                $missile['missile_count'], htmlspecialchars($target['name'] ?? ''), $impact['destroyed'][9], $destroyed
            );
            Database::query(
                "INSERT INTO {{table}} (message_owner, message_sender, message_time, message_type, message_from, message_subject, message_text)
                 VALUES (?, 0, ?, 0, 'QG', 'Attaque de MIP', ?)",
                'messages', [$missile['target_id'], time(), $report]
            );
            Database::query('UPDATE {{table}} SET new_message = new_message + 1 WHERE id = ?', 'users', [$missile['target_id']]);
        }
        Database::query('DELETE FROM {{table}} WHERE id = ?', 'iraks', [$id]);
    });
}
