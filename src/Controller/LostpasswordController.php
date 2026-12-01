<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Password reset of a lobby account, with a code mailed to its verified address.
 */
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
            if (!RateLimit::hit(['pwreset:address:' . RateLimit::address() => 20], 900)) {
                RateLimit::refuse();
            }
            if (($_POST['action'] ?? '') === 'reset') {
                $token = $_POST['reset_code'] ?? null;
                $password = $_POST['password'] ?? null;
                if (Authentication::validToken($token) && is_string($password)
                    && strlen($password) >= 12 && strlen($password) <= 1024
                    && $password === ($_POST['confirm_password'] ?? null)) {
                    $result = Database::query(
                        "UPDATE {{table}}accounts AS a JOIN {{table}}auth_tokens AS t ON t.account_id = a.id
                         SET a.password = ?
                         WHERE t.purpose = 'reset' AND t.token_hash = ? AND t.expires_at > ?
                         AND t.password_version = SHA2(CONCAT(a.password, CHAR(0), a.verified_email), 256)",
                        '', [Authentication::hash($password), hash('sha256', $token), time()]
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
                    $account = Database::fetch('SELECT id, verified_email, password FROM {{table}} WHERE username = ? LIMIT 1', 'accounts', [$username]);
                } elseif (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $account = Database::fetch('SELECT id, verified_email, password FROM {{table}} WHERE verified_email = ? LIMIT 1', 'accounts', [$email]);
                }
                if ($account !== null && filter_var($account['verified_email'], FILTER_VALIDATE_EMAIL)
                    && RateLimit::hit(['pwreset:account:' . $account['id'] => 3], 3600)) {
                    $recent = Database::fetch(
                        "SELECT 1 FROM {{table}} WHERE account_id = ? AND purpose = 'reset' AND expires_at > ?",
                        'auth_tokens', [$account['id'], time() + 1500]
                    );
                    if ($recent === null) {
                        $token = Authentication::newToken($account, 'reset', 1800);
                        if (!Authentication::mailCode($account['verified_email'], 'XNova - Password reset', $lang['pwreset_mail'], $token)) {
                            Authentication::removeToken('reset', $token);
                        }
                    }
                }
                $notice = $lang['pwreset_sent'];
            }
        }

        $parse = $lang + ['csrf_token' => Csrf::token(), 'notice' => $notice];
        Page::display($MustacheEngine->render(Template::get('lostpassword'), $parse), $lang['ResetPass'] ?? 'Lost password');
    }
}
