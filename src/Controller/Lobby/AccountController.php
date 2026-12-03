<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Lobby;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Lobby\AccountSettings;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Lobby account: email, password, language, deletion.
 */
final class AccountController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang;

        Language::load('lobby');
        $account = Account::current();
        $languages = Language::available();
        $notice = '';
        $error = '';

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
            if ($action === 'language') {
                $requested = $_POST['language'] ?? null;
                if (is_string($requested) && isset($languages[$requested])) {
                    AccountSettings::setLanguage((int) $account['id'], $requested);
                    $this->done('lobby_saved');
                }
                $error = $lang['lobby_error_invalid'];
            } elseif (in_array($action, ['email', 'password', 'delete'], true)) {
                // A stolen session must not allow guessing the password it does not know.
                if (!RateLimit::hit(['password-check:account:' . $account['id'] => 10], 900)) {
                    RateLimit::refuse();
                }
                $current = $_POST['current_password'] ?? null;
                if (!is_string($current) || strlen($current) > 1024 || !Authentication::verify($current, $account['password'])) {
                    $error = $lang['lobby_error_password_check'];
                } else {
                    $error = $this->{$action}($account);
                }
            }
        }

        $options = [];
        $active = Language::resolve($account['lang']);
        foreach ($languages as $code => $label) {
            $options[] = ['code' => $code, 'label' => $label, 'selected' => $code === $active];
        }
        $notice = $notice !== '' ? $notice : $this->takeNotice();
        $page = Template::render('lobby/account', $lang + [
            'account_name' => $account['username'],
            'email' => $account['email'],
            'email_verified' => $account['verified_email'] !== null,
            'language_options' => $options,
            'notice' => $notice,
            'error' => $error,
        ]);
        Page::display($page, $lang['lobby_account_title'], false);
    }

    private function email(array $account): string
    {
        global $lang;
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if (strlen($email) > 64 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $lang['lobby_error_email'];
        }
        if (AccountSettings::emailTaken($email, (int) $account['id'])) {
            return $lang['lobby_error_email_taken'];
        }
        AccountSettings::setEmail((int) $account['id'], $email);
        $this->done('lobby_saved');
    }

    private function password(array $account): string
    {
        global $lang;
        $password = $_POST['new_password'] ?? null;
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 1024 || $password !== ($_POST['confirm_password'] ?? null)) {
            return $lang['lobby_error_new_password'];
        }
        AccountSettings::setPassword((int) $account['id'], $password);
        Authentication::setRememberCookie('', time() - 3600);
        $this->done('lobby_password_saved');
    }

    private function delete(array $account): string
    {
        global $lang;
        if (($_POST['confirm'] ?? '') !== 'on') {
            return $lang['lobby_error_delete_confirm'];
        }
        AccountSettings::delete((int) $account['id']);
        Authentication::setRememberCookie('', time() - 3600);
        \Xmke\Xnova\Security\Session::reopen();
        $_SESSION = [];
        session_regenerate_id(true);
        Page::message($lang['lobby_account_deleted'], $lang['lobby_account_title']);
    }

    private function done(string $notice): never
    {
        $_SESSION['lobby_notice'] = $notice;
        header('Location: ' . Kernel::url('lobby/account'), true, 303);
        exit;
    }

    private function takeNotice(): string
    {
        global $lang;
        $key = $_SESSION['lobby_notice'] ?? '';
        unset($_SESSION['lobby_notice']);
        return is_string($key) && isset($lang[$key]) ? $lang[$key] : '';
    }
}
