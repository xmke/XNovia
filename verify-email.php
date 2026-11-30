<?php

use Xmke\Xnova\Common\Authentication;

define('INSIDE', true);
define('INSTALL', false);
require_once __DIR__ . '/common.php';

$notice = '';
$verified = $user['verified_email'] !== null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrfPost();
    if (!$verified && ($_POST['action'] ?? '') === 'confirm') {
        $code = $_POST['email_code'] ?? null;
        $notice = 'La vérification a échoué. Vérifiez le code et l’adresse de votre compte.';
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
                    $notice = 'Votre adresse est vérifiée.';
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
        $notice = 'Si votre adresse est valide et peut recevoir des e-mails, un code lui sera envoyé.';
        if ($recent === null && filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            $code = Authentication::newToken($user, 'email', 1800);
            if (!Authentication::mailCode($user['email'], 'XNova - Email verification',
                'Saisissez ce code dans XNova pour vérifier votre adresse. Il expire dans 30 minutes.', $code)) {
                Authentication::removeToken('email', $code);
            }
        }
    }
}

$page = $MustacheEngine->render(gettemplate('verify_email'), [
    'csrf_token' => csrfToken(), 'email' => $user['email'], 'verified' => $verified, 'notice' => $notice,
]);
display($page, 'Vérification de l’adresse e-mail', false);
