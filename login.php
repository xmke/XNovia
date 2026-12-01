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

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

Language::load('login');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    Csrf::requirePost();
    $username = $_POST['username'] ?? null;
    $password = $_POST['password'] ?? null;
    $login = is_string($username) && strlen($username) <= 256 && is_string($password) && strlen($password) <= 1024
        ? Database::fetch('SELECT id, username, password, banned_until FROM {{table}} WHERE username = ? LIMIT 1', 'users', [$username])
        : null;
    $account = $login === null ? 'unknown:' . (is_string($username) ? substr($username, 0, 256) : '') : 'id:' . $login['id'];
    if (!Authentication::allowLoginAttempt($account, $_SERVER['REMOTE_ADDR'] ?? '')) {
        http_response_code(429);
        header('Retry-After: 900');
        Page::message($lang['Login_FailPassword'], $lang['Login_Error']);
    }
    if (!$login || !Authentication::verify($password, $login['password'])) {
        Page::message($lang['Login_FailPassword'], $lang['Login_Error']);
    }

    if (preg_match('/^[a-f0-9]{32}$/D', $login['password'])) {
        $hash = Authentication::hash($password);
        $updated = Database::query('UPDATE {{table}} SET password = ? WHERE id = ? AND BINARY password = ?', 'users', [$hash, $login['id'], $login['password']]);
        if ($updated->rowCount() !== 1) {
            Page::message($lang['Login_FailPassword'], $lang['Login_Error']);
        }
        $login['password'] = $hash;
    }
    if ($login['banned_until'] > 0 && $login['banned_until'] <= time()) {
        Database::query("UPDATE {{table}} SET banned_until = 0, banned = 0, vacation_mode = 0 WHERE id = ?", 'users', [$login['id']]);
        Database::query('DELETE FROM {{table}} WHERE who = ?', 'banned', [$login['username']]);
    }

    Database::query('UPDATE {{table}} SET onlinetime = ? WHERE id = ?', 'users', [time(), $login['id']]);
    Authentication::startSession($login);
    if (isset($_POST['rememberme'])) {
        $token = Authentication::newToken($login, 'remember', Authentication::REMEMBER_LIFETIME);
        Authentication::setRememberCookie($token, time() + Authentication::REMEMBER_LIFETIME);
    } elseif (Authentication::validToken($_COOKIE[Authentication::REMEMBER_COOKIE] ?? null)) {
        Authentication::removeToken('remember', $_COOKIE[Authentication::REMEMBER_COOKIE]);
        Authentication::setRememberCookie('', time() - 3600);
    }
    header('Location: overview.php');
    exit;
} else {
    $parse = $lang + ['csrf_token' => Csrf::token()];
    $Count                 = Database::fetch('SELECT COUNT(DISTINCT users.id) AS `players` FROM {{table}} AS users WHERE users.authlevel < 3', 'users');
    $LastPlayer            = Database::fetch('SELECT users.`username` FROM {{table}} AS users ORDER BY `register_time` DESC LIMIT 1', 'users');
    $parse['last_user']    = $LastPlayer['username'] ?? '';
    $PlayersOnline         = Database::fetch("SELECT COUNT(DISTINCT id) AS `onlinenow` FROM {{table}} AS users WHERE `onlinetime` > (UNIX_TIMESTAMP()-900) AND users.authlevel < 3", 'users');
    $parse['online_users'] = $PlayersOnline['onlinenow'];
    $parse['users_amount'] = $Count['players'];
    $parse['servername']   = $game_config['game_name'];
    $parse['forum_url']    = $game_config['forum_url'];
    $parse['PasswordLost'] = $lang['PasswordLost'];

    $page = $MustacheEngine->render(Template::get('login_body'), $parse); // "Hello, World!"
   

    // Return the total and online player counts when requested.
    if (isset($_GET['ucount']) && $_GET['ucount'] == 1) {
        $page = $PlayersOnline['onlinenow']."/".$Count['players'];
        die ( $page );
    } else {
        Page::display($page, $lang['Login']);
    }
}

