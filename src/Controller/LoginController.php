<?php

// Page code moved from login.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class LoginController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $game_config, $MustacheEngine;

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
            header('Location: index.php?page=overview');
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

        
    }
}
