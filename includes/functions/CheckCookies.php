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

function CheckCookies($IsUserChecked)
{
    global $lang, $game_config, $user;

    includeLang('cookies');
    
    $fields = defined('QRYLESS') ? 'u.id, u.authlevel, u.banned, u.password, u.lang' : 'u.*';
    $userData = null;
    if (isset($_SESSION['user_id'], $_SESSION['password_version'])) {
        $userData = Database::fetch("SELECT {$fields} FROM {{table}} AS u WHERE u.id = ?", 'users', [$_SESSION['user_id']]);
        if ($userData === null || !hash_equals(hash('sha256', $userData['password']), $_SESSION['password_version'])) {
            $userData = null;
            unset($_SESSION['user_id'], $_SESSION['password_version'], $_SESSION['csrf_token']);
        }
    } else {
        $token = $_COOKIE[Authentication::REMEMBER_COOKIE] ?? null;
        if (Authentication::validToken($token)) {
            $userData = Database::fetch(
                "SELECT {$fields} FROM {{table}}auth_tokens AS t JOIN {{table}}users AS u ON u.id = t.user_id
                 WHERE t.purpose = 'remember' AND t.token_hash = ? AND t.expires_at > ?
                 AND t.password_version = SHA2(u.password, 256)",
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

    $sessionData = array(
        'request_uri' => $_SERVER['REQUEST_URI'],
        'remote_addr' => $_SERVER['REMOTE_ADDR']/* . (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? '|' . $_SERVER['HTTP_X_FORWARDED_FOR'] : '')*/,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        );
        if(!defined('QRYLESS')){ // the requested page handles the rest
            $now = time();
    $sql =<<<EOF
UPDATE {{table}}
    SET `onlinetime` = ?,
        `current_page` = ?,
        `user_lastip` = ?,
        `user_agent` = ?
    WHERE `id`=?
    LIMIT 1;
EOF;
    Database::query($sql, 'users', [$now, $sessionData['request_uri'], $sessionData['remote_addr'], $sessionData['user_agent'], $_SESSION['user_id']]);
        }
    
    $IsUserChecked = true;

    return array(
        'state' => $IsUserChecked,
        'record' => $userData
        );
}
