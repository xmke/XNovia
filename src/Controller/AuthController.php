<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use RuntimeException;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\CurrentUser;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Lobby\AccountSettings;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Sign-in, registration, password reset and e-mail verification. */
final class AuthController implements \Xmke\Xnova\Http\Controller
{
    /** Sign-in names: letters, digits, "_" and "-". */
    public const string NAME_PATTERN = '/\A[\p{L}\p{M}\p{N}_-]{3,20}\z/u';

    public function handle(): void
    {
        $this->login();
    }

    /** Sign-in of a lobby account; the account then chooses its universe in the lobby. */
    public function login(): void
    {
        global $lang, $game_config;
        Language::load('login');

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $username = $_POST['username'] ?? null;
            $password = $_POST['password'] ?? null;
            $login = is_string($username) && strlen($username) <= 256 && is_string($password) && strlen($password) <= 1024
                ? Database::fetch('SELECT id, password, banned, banned_until FROM {{table}} WHERE username = ? LIMIT 1', 'accounts', [$username])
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
        Page::display(Template::render('login_body', $parse), $lang['Login']);
    }

    /**
     * Registration of a lobby account. The player and home planet of a universe are created when
     * the account joins it from the lobby.
     */
    public function register(): void
    {
        global $lang, $game_config;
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
                Page::message(Template::render('register_errors', ['errors' => $errors]), $lang['Register']);
            }

            Database::query(
                'INSERT INTO {{table}} (username, password, email, lang, register_time, last_login, last_ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
                'accounts',
                [$name, Authentication::hash($password), $email, Language::resolve(null), time(), time(), substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]
            );
            $account = Database::fetch('SELECT id, password FROM {{table}} WHERE id = ?', 'accounts', [Database::lastInsertId()]);
            Authentication::startSession($account);
            \Xmke\Xnova\Http\Request::redirect(Kernel::url('lobby'));
        }

        $parse = $lang + ['captcha' => false];
        if ($captcha) {
            $_SESSION['captcha_first'] = random_int(0, 50);
            $_SESSION['captcha_second'] = random_int(0, 50);
            $_SESSION['registration_captcha'] = $_SESSION['captcha_first'] + $_SESSION['captcha_second'];
            $parse['captcha'] = ['first' => $_SESSION['captcha_first'], 'second' => $_SESSION['captcha_second']];
        }
        Page::display(Template::render('registry_form', $parse), $lang['registry'], false);
    }

    /** Password reset of a lobby account, with a code mailed to its verified address. */
    public function lostPassword(): void
    {
        global $lang;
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
        Page::display(Template::render('lostpassword', $parse), $lang['ResetPass'] ?? 'Lost password');
    }

    /** Verification of the email address of the lobby account (needed for password resets). */
    public function verifyEmail(): void
    {
        global $lang;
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

        $page = Template::render('verify_email', $lang + [
            'csrf_token' => Csrf::token(), 'email' => $account['email'], 'verified' => $verified, 'notice' => $notice,
        ]);
        Page::display($page, $lang['email_verify_heading'] ?? 'Email', false);
    }
}
