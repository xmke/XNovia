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

define('INSIDE' , true);
define('INSTALL' , false);
define('LOGIN'   , true);
define('DISABLE_IDENTITY_CHECK', true);
define('QRYLESS', true);
require_once dirname(__FILE__) .'/common.php';

includeLang('login');

if (!empty($_POST)) {
    if (!is_string($_POST['username'] ?? null) || !is_string($_POST['password'] ?? null)) {
        http_response_code(400);
        message($lang['Login_FailUser'], $lang['Login_Error']);
    }
    $userData = array(
        'username' => $_POST['username'],
        'password' => $_POST['password']
    );
    $sql =<<<EOF
SELECT
    users.id,
    users.username,
    users.banaday,
    (CASE WHEN MD5(?)=users.password THEN 1 ELSE 0 END) AS login_success,
    CONCAT((@salt:=LEFT(MD5(RAND()), 3)), SHA1(CONCAT(CAST(users.username AS BINARY), CAST(users.password AS BINARY), @salt))) AS login_rememberme
    FROM {{table}}users AS users
        WHERE users.username=?
        LIMIT 1
EOF;

    $login = Database::fetch($sql, '', [$userData['password'], $userData['username']]);

    if ($login && $login['banaday'] <= time() && $login['banaday'] != '0'){
        Database::query('UPDATE {{table}} SET `banaday` = \'0\', `bana` = \'0\', `urlaubs_modus` =\'0\'  WHERE `username` = ? LIMIT 1;', 'users', [$login['username']]);
        Database::query('DELETE FROM {{table}} WHERE `who` = ?', 'banned', [$login['username']]);
    }

    if ($login) {
        if (intval($login['login_success'])) {
            if (isset($_POST["rememberme"])) {
                setcookie('nova-cookie', serialize(array('id' => $login['id'], 'key' => $login['login_rememberme'])), time() + 2592000);
            }

            $sql =<<<EOF
UPDATE {{table}} AS users
  SET users.onlinetime=UNIX_TIMESTAMP()
  WHERE users.id=?
EOF;
            Database::query($sql, 'users', [$login['id']]);

            $_SESSION['user_id'] = $login['id'];
            header("Location: frames.php");
            exit(0);
        } else {
            message($lang['Login_FailPassword'], $lang['Login_Error']);
        }
    } else {
        message($lang['Login_FailUser'], $lang['Login_Error']);
    }
} else {
    

   
    


    $parse                 = $lang;
    $Count                 = Database::fetch('SELECT COUNT(DISTINCT users.id) AS `players` FROM {{table}} AS users WHERE users.authlevel < 3', 'users');
    $LastPlayer            = Database::fetch('SELECT users.`username` FROM {{table}} AS users ORDER BY `register_time` DESC LIMIT 1', 'users');
    $parse['last_user']    = $LastPlayer['username'];
    $PlayersOnline         = Database::fetch("SELECT COUNT(DISTINCT id) AS `onlinenow` FROM {{table}} AS users WHERE `onlinetime` > (UNIX_TIMESTAMP()-900) AND users.authlevel < 3", 'users');
    $parse['online_users'] = $PlayersOnline['onlinenow'];
    $parse['users_amount'] = $Count['players'];
    $parse['servername']   = $game_config['game_name'];
    $parse['forum_url']    = $game_config['forum_url'];
    $parse['PasswordLost'] = $lang['PasswordLost'];

    $page = $MustacheEngine->render(gettemplate('login_body'), $parse); // "Hello, World!"
   

    // Return the total and online player counts when requested.
    if (isset($_GET['ucount']) && $_GET['ucount'] == 1) {
        $page = $PlayersOnline['onlinenow']."/".$Count['players'];
        die ( $page );
    } else {
        display($page, $lang['Login']);
    }
}

