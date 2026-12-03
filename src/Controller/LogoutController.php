<?php

// Page code moved from logout.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;

final class LogoutController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang;

        Language::load('logout');

        // A cross-site link must not end the session: the menu link carries the CSRF token.
        if (!Csrf::isValid($_GET['csrf_token'] ?? null)) {
            header('Location: index.php?page=overview');
            exit;
        }

        $token = $_COOKIE[Authentication::REMEMBER_COOKIE] ?? null;
        if (Authentication::validToken($token)) {
            Authentication::removeToken('remember', $token);
        }
        Authentication::setRememberCookie('', time() - 3600);
        setcookie('nova-cookie', '', time() - 3600);
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $params['path'], 'domain' => $params['domain'],
            'secure' => $params['secure'], 'httponly' => $params['httponly'], 'samesite' => $params['samesite']]);
        \Xmke\Xnova\Security\Session::reopen();
        $_SESSION = [];
        session_destroy();

        Page::message($lang['see_you'], $lang['session_closed']);
        
    }
}
