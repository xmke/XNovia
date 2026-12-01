<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\AccountSettings;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Registration of a lobby account. The player and home planet of a universe are created when
 * the account joins it from the lobby.
 */
final class RegController implements \Xmke\Xnova\Http\Controller
{
    /** Sign-in names: letters, digits, "_" and "-". */
    public const string NAME_PATTERN = '/\A[\p{L}\p{M}\p{N}_-]{3,20}\z/u';

    public function handle(): void
    {
        global $lang, $game_config, $MustacheEngine;

        Language::load('reg');
        $captcha = ($game_config['registration_captcha'] ?? '0') == 1;

        if ($_POST) {
            if (!RateLimit::hit(['register:address:' . RateLimit::address() => 20], 3600)) {
                RateLimit::refuse(3600);
            }
            $field = static fn (string $name): string => is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
            [$name, $email, $password] = [$field('character'), $field('email'), $_POST['passwrd'] ?? ''];
            $errors = [];
            // One answer per question: a solved captcha cannot be replayed for further accounts.
            $expectedCaptcha = $_SESSION['registration_captcha'] ?? null;
            unset($_SESSION['registration_captcha'], $_SESSION['captcha_first'], $_SESSION['captcha_second']);
            if ($captcha && ($expectedCaptcha === null || $field('registration_captcha') === '' || $field('registration_captcha') != $expectedCaptcha)) {
                $errors[] = $lang['error_captcha'];
            }
            if (strlen($email) > 64 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = '"' . htmlspecialchars($email) . '" ' . $lang['error_mail'];
            }
            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                $errors[] = $lang['error_charalpha'];
            }
            if (!is_string($password) || strlen($password) < 8 || strlen($password) > 1024) {
                $errors[] = $lang['error_password'];
            }
            if (($_POST['rgt'] ?? '') !== 'on') {
                $errors[] = $lang['error_rgt'];
            }
            if ($errors === [] && Database::fetchColumn('SELECT 1 FROM {{table}} WHERE username = ? LIMIT 1', 'accounts', [$name]) !== null) {
                $errors[] = $lang['error_userexist'];
            }
            if ($errors === [] && AccountSettings::emailTaken($email)) {
                $errors[] = $lang['error_emailexist'];
            }
            if ($errors !== []) {
                Page::message(implode('<br>', $errors), $lang['Register']);
            }

            Database::query(
                'INSERT INTO {{table}} (username, password, email, lang, register_time, last_login, last_ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
                'accounts',
                [$name, Authentication::hash($password), $email, Language::resolve(null), time(), time(), substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]
            );
            $account = Database::fetch('SELECT * FROM {{table}} WHERE id = ?', 'accounts', [Database::lastInsertId()]);
            Authentication::startSession($account);
            header('Location: ' . Kernel::url('lobby'), true, 303);
            exit;
        }

        $parse = $lang + ['captcha_code' => '', 'affiche' => ''];
        $parse['servername'] = '<img src="images/xnova.png" align="top" border="0" >';
        if ($captcha) {
            $_SESSION['captcha_first'] = random_int(0, 50);
            $_SESSION['captcha_second'] = random_int(0, 50);
            $_SESSION['registration_captcha'] = $_SESSION['captcha_first'] + $_SESSION['captcha_second'];
            $parse['captcha_code'] = '<th>Securite: </th>';
            $parse['affiche'] = $_SESSION['captcha_first'] . ' + ' . $_SESSION['captcha_second'] . " = <input name='registration_captcha' size='3' maxlength='3' type='text'>";
        }
        Page::display($MustacheEngine->render(Template::get('registry_form'), $parse), $lang['registry'], false);
    }
}
