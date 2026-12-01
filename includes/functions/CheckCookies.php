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

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;

function CheckCookies($IsUserChecked)
{
    global $lang, $game_config, $user;

    Language::load('cookies');
    
    // Technologies are joined in so that no page needs a second query for them.
    $qryless = defined('QRYLESS');
    $fields = $qryless ? 'u.id, u.authlevel, u.banned, u.password, u.lang' : 'u.*, t.*';
    $techJoin = $qryless ? '' : ' LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id';
    $userData = null;
    if (isset($_SESSION['user_id'], $_SESSION['password_version'])) {
        $userData = Database::fetch("SELECT {$fields} FROM {{table}}users AS u{$techJoin} WHERE u.id = ?", '', [$_SESSION['user_id']]);
        if ($userData === null || !hash_equals(hash('sha256', $userData['password']), $_SESSION['password_version'])) {
            $userData = null;
            unset($_SESSION['user_id'], $_SESSION['password_version'], $_SESSION['csrf_token']);
        }
    } else {
        $token = $_COOKIE[Authentication::REMEMBER_COOKIE] ?? null;
        if (Authentication::validToken($token)) {
            $userData = Database::fetch(
                "SELECT {$fields} FROM {{table}}auth_tokens AS a JOIN {{table}}users AS u ON u.id = a.user_id{$techJoin}
                 WHERE a.purpose = 'remember' AND a.token_hash = ? AND a.expires_at > ?
                 AND a.password_version = SHA2(u.password, 256)",
                '', [hash('sha256', $token), time()]
            );
            if ($userData !== null) {
                Authentication::startSession($userData);
            }
        }
    }

    if ($userData === null) {
        return ['state' => false, 'record' => []];
    }

    // Online status: written at most once per ONLINE_STATUS_INTERVAL seconds, or
    // when the address or browser changed (it used to be one UPDATE per page).
    if (!$qryless) { // the requested page handles the rest
        $now = time();
        $address = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($now - (int) $userData['onlinetime'] >= ONLINE_STATUS_INTERVAL
            || (string) $userData['user_lastip'] !== $address || (string) $userData['user_agent'] !== $agent) {
            Database::query(
                'UPDATE {{table}} SET `onlinetime` = ?, `current_page` = ?, `user_lastip` = ?, `user_agent` = ? WHERE `id` = ? LIMIT 1',
                'users', [$now, (string) ($_SERVER['REQUEST_URI'] ?? ''), $address, $agent, $userData['id']]
            );
            $userData['onlinetime'] = $now;
        }
    }

    $IsUserChecked = true;

    return array(
        'state' => $IsUserChecked,
        'record' => $userData
        );
}
