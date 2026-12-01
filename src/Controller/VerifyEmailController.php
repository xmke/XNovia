<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use RuntimeException;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Verification of the email address of the lobby account (needed for password resets).
 */
final class VerifyEmailController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $MustacheEngine;

        $account = Account::current();
        $notice = '';
        $verified = $account['verified_email'] !== null;
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            if (!$verified && ($_POST['action'] ?? '') === 'confirm') {
                $code = $_POST['email_code'] ?? null;
                $notice = $lang['email_verify_failed'];
                if (Authentication::validToken($code)) {
                    try {
                        $result = Database::query(
                            "UPDATE {{table}}accounts AS a JOIN {{table}}auth_tokens AS t ON t.account_id = a.id
                             SET a.verified_email = a.email
                             WHERE a.id = ? AND a.verified_email IS NULL AND t.purpose = 'email'
                             AND t.token_hash = ? AND t.expires_at > ?
                             AND t.password_version = SHA2(CONCAT(a.password, CHAR(0), a.email), 256)",
                            '', [$account['id'], hash('sha256', $code), time()]
                        );
                        if ($result->rowCount() === 1) {
                            Authentication::removeToken('email', $code);
                            $verified = true;
                            $notice = $lang['email_verified'];
                        }
                    } catch (RuntimeException) {
                        http_response_code(409); // address verified by another account meanwhile
                    }
                }
            } elseif (!$verified && ($_POST['action'] ?? '') === 'send') {
                $recent = Database::fetch(
                    "SELECT 1 FROM {{table}} WHERE account_id = ? AND purpose = 'email' AND expires_at > ? AND password_version = ?",
                    'auth_tokens', [$account['id'], time() + 1500, hash('sha256', $account['password'] . "\0" . $account['email'])]
                );
                $notice = $lang['email_verify_sent'];
                if ($recent === null && filter_var($account['email'], FILTER_VALIDATE_EMAIL)) {
                    $code = Authentication::newToken($account, 'email', 1800);
                    if (!Authentication::mailCode($account['email'], 'XNova - Email verification', $lang['email_verify_mail'], $code)) {
                        Authentication::removeToken('email', $code);
                    }
                }
            }
        }

        $page = $MustacheEngine->render(Template::get('verify_email'), $lang + [
            'csrf_token' => Csrf::token(), 'email' => $account['email'], 'verified' => $verified, 'notice' => $notice,
        ]);
        Page::display($page, $lang['email_verify_heading'] ?? 'Email', false);
    }
}
