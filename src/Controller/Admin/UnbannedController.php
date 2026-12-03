<?php

// Page code moved from admin/unbanned.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Template;

final class UnbannedController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {

        		$parse = $lang + ['csrf_token' => Csrf::token()];

        		$mode = isset($_GET['mode']) ? $_GET['mode'] : "";

        		if ($mode != 'change') {
        			$parse['Name'] = $lang['adm_player_name'];
        		} elseif ($mode == 'change') {
                    Csrf::requirePost();
        			$playerName = is_string($_POST['nam'] ?? null) ? trim($_POST['nam']) : '';
        			if ($playerName === '') {
        				Page::adminMessage($lang['adm_player_name'], $lang['sys_error_title'] ?? 'Error');
        			}
        			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND who2=?', 'banned', [$playerName]);
        			Database::query('UPDATE {{table}} SET banned=0, banned_until=0 WHERE universe_id = {{universe}} AND username=?', "users", [$playerName]);
        			$targetId = (int) Database::fetchColumn('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?', 'users', [$playerName]);
        			StaffLog::record('unban', StaffLog::TARGET_PLAYER, $targetId, $playerName);
        			if ($targetId > 0) {
        			    \Xmke\Xnova\Admin\Sanctions::notifyLift($targetId, 'ban');
        			}
        			Page::adminMessage(sprintf($lang['adm_unban_done'], Html::escape($playerName)), 'Information', 'lime');
        		}

        		Page::display($MustacheEngine->render(Template::get('admin/unbanned'), $parse), "Overview", false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
