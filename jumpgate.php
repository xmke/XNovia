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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\JumpGate;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

Language::load('infos');
Csrf::requirePost();

$target = filter_var($_POST['jmpto'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$origin = (int) $planetrow['id'];
$owner = (int) $user['id'];
$ships = [];
foreach ($reslist['fleet'] as $ship) {
    $value = $_POST['c' . $ship] ?? '';
    $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($count === false) {
        http_response_code(400);
        exit;
    }
    if ($count > 0) {
        $ships[$resource[$ship]] = $count;
    }
}
if (!$target || $target === $origin || !$ships) {
    Page::message($lang['gate_wait_data'], $lang['tech'][43]);
}

$result = Database::transaction(static function () use ($target, $origin, $owner, $ships): string {
    $fields = implode(', ', array_map(static fn($field) => "`{$field}`", array_keys($ships)));
    $gates = Database::query(
        "SELECT id, jump_gate, last_jump_time, {$fields} FROM {{table}}
         WHERE id IN (?, ?) AND id_owner = ? AND planet_type = 3 AND destroyed = 0 AND jump_gate > 0
         ORDER BY id FOR UPDATE",
        'planets', [$origin, $target, $owner]
    )->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    if (!isset($gates[$origin], $gates[$target])) {
        return 'gate_no_dest_g';
    }
    if (JumpGate::nextJumpWait($gates[$origin])['value'] > 0) {
        return 'gate_wait_star';
    }
    if (JumpGate::nextJumpWait($gates[$target])['value'] > 0) {
        return 'gate_wait_dest';
    }

    $source = [];
    $destination = [];
    foreach ($ships as $field => $count) {
        if ($count > $gates[$origin][$field]) {
            return 'gate_wait_data';
        }
        $source[] = "`{$field}` = `{$field}` - ?";
        $destination[] = "`{$field}` = `{$field}` + ?";
    }
    $counts = array_values($ships);
    $now = time();
    foreach ([$origin => $source, $target => $destination] as $id => $changes) {
        Database::query(
            'UPDATE {{table}} SET ' . implode(', ', $changes) . ', last_jump_time = ? WHERE id = ? AND id_owner = ?',
            'planets', [...$counts, $now, $id, $owner]
        );
    }
    Database::query('UPDATE {{table}} SET current_planet = ? WHERE id = ?', 'users', [$target, $owner]);
    return 'gate_jump_done';
});
Page::message($lang[$result], $lang['tech'][43]);
