<?php

// Page code moved from verify-email.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use RuntimeException;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class VerifyEmailController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        $notice = '';
        $verified = $user['verified_email'] !== null;
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            if (!$verified && ($_POST['action'] ?? '') === 'confirm') {
                $code = $_POST['email_code'] ?? null;
                $notice = $lang['email_verify_failed'];
                if (Authentication::validToken($code)) {
                    try {
                        $result = Database::query(
                            "UPDATE {{table}}users AS u JOIN {{table}}auth_tokens AS t ON t.user_id = u.id
                     SET u.verified_email = u.email
                     WHERE u.id = ? AND u.verified_email IS NULL AND t.purpose = 'email'
                     AND t.token_hash = ? AND t.expires_at > ?
                     AND t.password_version = SHA2(CONCAT(u.password, CHAR(0), u.email), 256)",
                            '', [$user['id'], hash('sha256', $code), time()]
                        );
                        if ($result->rowCount() === 1) {
                            Authentication::removeToken('email', $code);
                            $verified = true;
                            $notice = $lang['email_verified'];
                        }
                    } catch (RuntimeException $exception) {
                        http_response_code(409);
                    }
                }
            } elseif (!$verified && ($_POST['action'] ?? '') === 'send') {
                $recent = Database::fetch(
                    "SELECT 1 FROM {{table}} WHERE user_id = ? AND purpose = 'email' AND expires_at > ? AND password_version = ?",
                    'auth_tokens', [$user['id'], time() + 1500, hash('sha256', $user['password'] . "\0" . $user['email'])]
                );
                $notice = $lang['email_verify_sent'];
                if ($recent === null && filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
                    $code = Authentication::newToken($user, 'email', 1800);
                    if (!Authentication::mailCode($user['email'], 'XNova - Email verification',
                        $lang['email_verify_mail'], $code)) {
                        Authentication::removeToken('email', $code);
                    }
                }
            }
        }

        $page = $MustacheEngine->render(Template::get('verify_email'), $lang + [
            'csrf_token' => Csrf::token(), 'email' => $user['email'], 'verified' => $verified, 'notice' => $notice,
        ]);
        Page::display($page, 'Vérification de l’adresse e-mail', false);
        
    }
}
