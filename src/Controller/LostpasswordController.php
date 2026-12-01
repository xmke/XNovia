<?php

// Page code moved from lostpassword.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class LostpasswordController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $MustacheEngine;

        Language::load('lostpassword');

        $notice = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            // Codes cannot be guessed, but each address may only try a few; requests send mails.
            if (!\Xmke\Xnova\Security\RateLimit::hit(['pwreset:address:' . \Xmke\Xnova\Security\RateLimit::address() => 20], 900)) {
                \Xmke\Xnova\Security\RateLimit::refuse();
            }
            if (($_POST['action'] ?? '') === 'reset') {
                $token = $_POST['reset_code'] ?? null;
                $password = $_POST['password'] ?? null;
                if (Authentication::validToken($token) && is_string($password)
                    && strlen($password) >= 12 && strlen($password) <= 1024
                    && $password === ($_POST['confirm_password'] ?? null)) {
                    $parameters = [hash('sha256', $token), time()];
                    $validReset = Database::fetch(
                        "SELECT 1 FROM {{table}}auth_tokens AS t JOIN {{table}}users AS u ON u.id = t.user_id
                 WHERE t.purpose = 'reset' AND t.token_hash = ? AND t.expires_at > ?
                 AND t.password_version = SHA2(CONCAT(u.password, CHAR(0), u.verified_email), 256)",
                        '', $parameters
                    );
                }
                if (isset($validReset)) {
                    $result = Database::query(
                        "UPDATE {{table}}users AS u JOIN {{table}}auth_tokens AS t ON t.user_id = u.id
                 SET u.password = ?
                 WHERE t.purpose = 'reset' AND t.token_hash = ? AND t.expires_at > ?
                 AND t.password_version = SHA2(CONCAT(u.password, CHAR(0), u.verified_email), 256)",
                        '', [Authentication::hash($password), $parameters[0], time()]
                    );
                    if ($result->rowCount() === 1) {
                        Authentication::removeToken('reset', $token);
                        Page::message($lang['pwreset_done'], $lang['pwreset_title']);
                    }
                }
                $notice = $lang['pwreset_invalid'];
            } else {
                $username = $_POST['pseudo'] ?? '';
                $email = $_POST['email'] ?? '';
                $account = null;
                if (is_string($username) && $username !== '') {
                    $account = Database::fetch('SELECT id, verified_email, password FROM {{table}} WHERE username = ? LIMIT 1', 'users', [$username]);
                } elseif (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $account = Database::fetch('SELECT id, verified_email, password FROM {{table}} WHERE verified_email = ? LIMIT 1', 'users', [$email]);
                }
                if ($account !== null && filter_var($account['verified_email'], FILTER_VALIDATE_EMAIL)
                    && \Xmke\Xnova\Security\RateLimit::hit(['pwreset:account:' . $account['id'] => 3], 3600)) {
                    $recent = Database::fetch(
                        "SELECT 1 FROM {{table}} WHERE user_id = ? AND purpose = 'reset' AND expires_at > ?",
                        'auth_tokens', [$account['id'], time() + 1500]
                    );
                    if ($recent === null) {
                        $token = Authentication::newToken($account, 'reset', 1800);
                        if (!Authentication::mailCode($account['verified_email'], 'XNova - Password reset',
                            $lang['pwreset_mail'], $token)) {
                            Authentication::removeToken('reset', $token);
                        }
                    }
                }
                $notice = $lang['pwreset_sent'];
            }
        }

        $parse = $lang + ['csrf_token' => Csrf::token(), 'notice' => $notice];
        $page = $MustacheEngine->render(Template::get('lostpassword'), $parse);
        Page::display($page, $lang['ResetPass'] ?? 'Lost password');
        
    }
}
