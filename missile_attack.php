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

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

Csrf::requirePost();

$coordinates = [];
foreach (['galaxy' => MAX_GALAXY_IN_WORLD, 'system' => MAX_SYSTEM_IN_GALAXY, 'planet' => MAX_PLANET_IN_SYSTEM] as $field => $max) {
    $coordinates[] = filter_var($_GET[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
}
$count = filter_var($_POST['SendMI'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
$selected = $_POST['Target'] ?? 'all';
$primary = $selected === 'all' ? 0 : filter_var($selected, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 7]]);
if (in_array(false, $coordinates, true) || $count === false || $primary === false) {
    http_response_code(400);
    exit;
}
[$galaxy, $system, $planet] = $coordinates;
$user = Player::withTechnology($user);
$speed = (int) ($game_config['game_speed'] ?? 0);
$distance = abs($system - (int) $planetrow['system']);
if ($speed <= 0 || $galaxy !== (int) $planetrow['galaxy'] || $distance > \Xmke\Xnova\Game\Range::missile($user)
    || (int) $user['impulse_motor_tech'] < 1 || (int) $user['vacation_mode'] !== 0) {
    http_response_code(403);
    exit;
}

$flightTime = max(1, (int) round((30 + 60 * $distance) * 2500 / $speed));
$sent = Database::transaction(static function () use ($coordinates, $count, $primary, $flightTime, $planetrow, $user): bool {
    $target = Database::fetch(
        'SELECT p.id_owner, u.vacation_mode FROM {{table}}planets AS p
         JOIN {{table}}users AS u ON u.id = p.id_owner
         WHERE p.galaxy = ? AND p.system = ? AND p.planet = ? AND p.planet_type = 1 AND p.destroyed = 0',
        '', $coordinates
    );
    if ($target === null || $target['id_owner'] == $user['id'] || (int) $target['vacation_mode'] !== 0) {
        return false;
    }
    $debit = Database::query(
        'UPDATE {{table}} SET interplanetary_missile = interplanetary_missile - ?
         WHERE id = ? AND id_owner = ? AND planet_type = 1 AND destroyed = 0 AND silo >= 4 AND interplanetary_missile >= ?',
        'planets', [$count, $planetrow['id'], $user['id'], $count]
    );
    if ($debit->rowCount() !== 1) {
        return false;
    }
    // Launched missiles are spent: they no longer count as defense.
    (new \Xmke\Xnova\Game\Score\ScoreChange())->units(\Xmke\Xnova\Game\Element::ID_SPECIAL_INTERPLANETARY_MISSILE, -$count)->apply((int) $user['id']);
    Database::query(
        'INSERT INTO {{table}} (impact_time, galaxy, `system`, planet, attacker_galaxy, attacker_system,
         attacker_planet, owner, target_id, missile_count, primary_target) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        'iraks', [time() + $flightTime, ...$coordinates, $planetrow['galaxy'], $planetrow['system'],
            $planetrow['planet'], $user['id'], $target['id_owner'], $count, $primary]
    );
    return true;
});
if (!$sent) {
    http_response_code(403);
    Page::message('Tir indisponible.', 'Missiles interplan?taires');
}
Page::message($count . ' missile(s) lanc?(s).', 'Missiles interplan?taires');
