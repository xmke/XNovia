<?php

// Page code moved from admin/change_password.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;

use Xmke\Xnova\View\Page;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Template;

final class ChangePasswordController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if ((int) $user['authlevel'] !== LEVEL_ADMIN) {
            http_response_code(403);
            Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }

        Language::load('admin/change_password');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
        }
        if (is_string($_POST['md5q'] ?? null) && $_POST['md5q'] !== '' && is_string($_POST['user'] ?? null)) {
            // The password is the one of the player's lobby account (every universe of the account);
            // lobby administrators and staff of the universe are out of reach.
            $result = Database::query(
                'UPDATE {{table}}accounts AS a JOIN {{table}}users AS u ON u.account_id = a.id
                 SET a.password = ?
                 WHERE u.universe_id = {{universe}} AND u.username = ? AND u.authlevel < ? AND a.lobby_admin = 0',
                '', [\Xmke\Xnova\Common\Authentication::hash($_POST['md5q']), $_POST['user'], LEVEL_ADMIN]
            );
            if ($result->rowCount() === 0) {
                http_response_code(403);
                Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
            }
            $targetId = (int) Database::fetchColumn('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?', 'users', [$_POST['user']]);
            StaffLog::record('password', StaffLog::TARGET_PLAYER, $targetId, (string) $_POST['user']);
            Page::adminMessage('OK !', 'Information', 'lime');
        }

        $page = $MustacheEngine->render(Template::get('admin/change_password'), $lang + ['csrf_token' => Csrf::token()]);
        Page::display($page, $lang['md5_title'], false, true);
        
    }
}
