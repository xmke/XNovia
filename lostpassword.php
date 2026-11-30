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
define('DISABLE_IDENTITY_CHECK', true);
require_once dirname(__FILE__) . '/common.php';

use Xmke\Xnova\Common\Authentication;

includeLang('lostpassword');

$notice = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrfPost();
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
                 AND t.password_version = SHA2(u.password, 256)",
                '', $parameters
            );
        }
        if (isset($validReset)) {
            $result = Database::query(
                "UPDATE {{table}}users AS u JOIN {{table}}auth_tokens AS t ON t.user_id = u.id
                 SET u.password = ?
                 WHERE t.purpose = 'reset' AND t.token_hash = ? AND t.expires_at > ?
                 AND t.password_version = SHA2(u.password, 256)",
                '', [Authentication::hash($password), $parameters[0], time()]
            );
            if ($result->rowCount() === 1) {
                Authentication::removeToken('reset', $token);
                message('Mot de passe mis ? jour. Vous pouvez vous connecter.', 'Nouveau mot de passe', 'login.php');
            }
        }
        $notice = 'Code invalide ou expir?. V?rifiez aussi que les deux mots de passe correspondent.';
    } else {
        $username = $_POST['pseudo'] ?? '';
        $email = $_POST['email'] ?? '';
        $account = null;
        if (is_string($username) && $username !== '') {
            $account = Database::fetch('SELECT id, email, password FROM {{table}} WHERE username = ? LIMIT 1', 'users', [$username]);
        } elseif (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $account = Database::fetch('SELECT id, email, password FROM {{table}} WHERE email = ? LIMIT 1', 'users', [$email]);
        }
        if ($account !== null && filter_var($account['email'], FILTER_VALIDATE_EMAIL)) {
            $recent = Database::fetch(
                "SELECT 1 FROM {{table}} WHERE user_id = ? AND purpose = 'reset' AND expires_at > ?",
                'auth_tokens', [$account['id'], time() + 1500]
            );
            if ($recent === null) {
                $token = Authentication::newToken($account, 'reset', 1800);
                $body = "Saisissez ce code sur la page de r?cup?ration XNova. Il expire dans 30 minutes.\n\n" . $token;
                $sender = getenv('XNOVA_MAIL_FROM');
                $headers = ['Content-Type' => 'text/plain; charset=UTF-8'];
                if (filter_var($sender, FILTER_VALIDATE_EMAIL)) {
                    $headers['From'] = $sender;
                }
                if (!mail($account['email'], 'XNova - Password reset', $body, $headers)) {
                    Authentication::removeToken('reset', $token);
                }
            }
        }
        $notice = 'Si le compte existe et peut recevoir des e-mails, un code lui sera envoy?.';
    }
}

$parse = $lang + ['csrf_token' => csrfToken(), 'notice' => $notice];
$page = $MustacheEngine->render(gettemplate('lostpassword'), $parse);
display($page, $lang['ResetPass'] ?? 'Lost password');
