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

function CheckCookies($IsUserChecked)
{
    global $lang, $game_config, $user;

    includeLang('cookies');
    
    $userData = array();
    if (isset($_SESSION['user_id'])) {
        if(!defined('QRYLESS')){
            $sql =<<<EOF
            SELECT * FROM {{table}}
                WHERE id      =?
                LIMIT 1
            EOF;
        }else{
            $sql =<<<EOF
SELECT authlevel, bana FROM {{table}}
    WHERE id      =?
    LIMIT 1
EOF;
        }
        
        $userData = Database::fetch($sql, 'users', [$_SESSION['user_id']]);
    } else if (isset($_COOKIE['nova-cookie'])) {
        $cookieData = \Xmke\Xnova\Common\SerializedArray::decode(is_string($_COOKIE['nova-cookie']) ? stripslashes($_COOKIE['nova-cookie']) : '');
        $cookieData = array(
            'id' => (isset($cookieData['id']) ? (int) $cookieData['id'] : 0),
            'key' => (isset($cookieData['key']) ? (string) $cookieData['key'] : null)
            );

        $sql =<<<EOF
SELECT * FROM {{table}} AS user
    WHERE id=?
      AND (
          CAST(? AS BINARY)=CONCAT(?, SHA1(CONCAT(CAST(user.username AS BINARY), CAST(user.password AS BINARY), ?)))
          OR (
              CAST(CONVERT(CONVERT(user.username USING latin1) USING utf8mb4) AS BINARY)
                  = CAST(CONVERT(user.username USING utf8mb4) AS BINARY)
              AND CAST(? AS BINARY)=CONCAT(?, SHA1(CONCAT(CAST(CONVERT(user.username USING latin1) AS BINARY), CAST(user.password AS BINARY), ?)))
          )
      )
    LIMIT 1
EOF;
        // Cookies created before the charset migration hash the legacy username bytes.
        $key = $cookieData['key'] ?? '';
        $salt = substr($key, 0, 3);
        $userData = Database::fetch($sql, 'users', [$cookieData['id'], $key, $salt, $salt, $key, $salt, $salt]);
        if (!isset($userData) || empty($userData)) {
            message($lang['cookies']['Error2'] );
        }
        $_SESSION['user_id'] = $userData['id'];
    } else {
        return array(
            'state' => false,
            'record' => array()
            );
    }

    $sessionData = array(
        'request_uri' => $_SERVER['REQUEST_URI'],
        'remote_addr' => $_SERVER['REMOTE_ADDR']/* . (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? '|' . $_SERVER['HTTP_X_FORWARDED_FOR'] : '')*/,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        );
        if(!defined('QRYLESS')){ //la page chargée s'en chargera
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
