<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\CurrentUser;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Sign-in of a lobby account; the account then chooses its universe in the lobby.
 */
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
                ? Database::fetch('SELECT * FROM {{table}} WHERE username = ? LIMIT 1', 'accounts', [$username])
                : null;
            $bucket = $login === null ? 'unknown:' . (is_string($username) ? substr($username, 0, 256) : '') : 'id:' . $login['id'];
            if (!Authentication::allowLoginAttempt($bucket, $_SERVER['REMOTE_ADDR'] ?? '')) {
                http_response_code(429);
                header('Retry-After: 900');
                Page::message($lang['Login_FailPassword'], $lang['Login_Error']);
            }
            if (!$login || !Authentication::verify($password, $login['password'])) {
                Page::message($lang['Login_FailPassword'], $lang['Login_Error']);
            }

            if (preg_match('/^[a-f0-9]{32}$/D', $login['password'])) {
                $hash = Authentication::hash($password);
                $updated = Database::query('UPDATE {{table}} SET password = ? WHERE id = ? AND BINARY password = ?', 'accounts', [$hash, $login['id'], $login['password']]);
                if ($updated->rowCount() !== 1) {
                    Page::message($lang['Login_FailPassword'], $lang['Login_Error']);
                }
                $login['password'] = $hash;
            }
            if ((int) $login['banned'] === 1 && ((int) $login['banned_until'] === 0 || (int) $login['banned_until'] > time())) {
                CurrentUser::bannedPage((int) $login['banned_until']);
            }

            Database::query('UPDATE {{table}} SET last_login = ?, last_ip = ? WHERE id = ?', 'accounts', [time(), substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), $login['id']]);
            Authentication::startSession($login);
            if (isset($_POST['rememberme'])) {
                $token = Authentication::newToken($login, 'remember', Authentication::REMEMBER_LIFETIME);
                Authentication::setRememberCookie($token, time() + Authentication::REMEMBER_LIFETIME);
            } elseif (Authentication::validToken($_COOKIE[Authentication::REMEMBER_COOKIE] ?? null)) {
                Authentication::removeToken('remember', $_COOKIE[Authentication::REMEMBER_COOKIE]);
                Authentication::setRememberCookie('', time() - 3600);
            }
            header('Location: ' . Kernel::url('lobby'));
            exit;
        }

        // Accounts, players seen in the last 15 minutes in any universe, newest account.
        $counts = Database::fetch(
            'SELECT (SELECT COUNT(*) FROM {{table}}accounts) AS accounts,
                (SELECT COUNT(DISTINCT account_id) FROM {{table}}users WHERE universe_id > 0 AND onlinetime > UNIX_TIMESTAMP() - 900) AS online,
                (SELECT username FROM {{table}}accounts ORDER BY id DESC LIMIT 1) AS newest',
            ''
        );
        if (isset($_GET['ucount']) && $_GET['ucount'] == 1) {
            die($counts['online'] . '/' . $counts['accounts']);
        }
        $parse = $lang + ['csrf_token' => Csrf::token()];
        $parse['last_user'] = $counts['newest'] ?? '';
        $parse['online_users'] = $counts['online'];
        $parse['users_amount'] = $counts['accounts'];
        $parse['servername'] = $game_config['game_name'];
        $parse['forum_url'] = $game_config['forum_url'] ?? '';
        $parse['PasswordLost'] = $lang['PasswordLost'];
        Page::display($MustacheEngine->render(Template::get('login_body'), $parse), $lang['Login']);
    }
}
