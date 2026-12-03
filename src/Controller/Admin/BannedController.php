<?php

// Page code moved from admin/banned.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;

final class BannedController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
        		Language::load('admin/interface');

        		$mode      = isset($_POST['mode']) ? $_POST['mode'] : "";

        		$PageTpl   = Template::get("admin/banned");

        		$parse = $lang + ['csrf_token' => Csrf::token()];
        		if ($mode == 'banit') {
                    Csrf::requirePost();
        			$name              = $_POST['name'];
        			$banReason              = $_POST['why'];
        			$days              = $_POST['days'];
        			$hour              = $_POST['hour'];
        			$mins              = $_POST['mins'];
        			$secs              = $_POST['secs'];

        			$admin             = $user['username'];
        			$mail              = (string) (\Xmke\Xnova\Lobby\Account::current()['email'] ?? '');

        			$Now               = time();
        			$BanTime           = $days * 86400;
        			$BanTime          += $hour * 3600;
        			$BanTime          += $mins * 60;
        			$BanTime          += $secs;
        			$BannedUntil       = $Now + $BanTime;

        			$QryInsertBan      = "INSERT INTO {{table}} SET universe_id = {{universe}}, ";
        			$QryInsertBan     .= "`who` = ?, ";
        			$QryInsertBan     .= "`theme` = ?, ";
        			$QryInsertBan     .= "`who2` = ?, ";
        			$QryInsertBan     .= "`time` = ?, ";
        			$QryInsertBan     .= "`longer` = ?, ";
        			$QryInsertBan     .= "`author` = ?, ";
        			$QryInsertBan     .= "`email` = ?;";
        			Database::query($QryInsertBan, 'banned', [$name, $banReason, $name, $Now, $BannedUntil, $admin, $mail]);

        			$QryUpdateUser     = "UPDATE {{table}} SET ";
        			$QryUpdateUser    .= "`banned` = '1', ";
        			$QryUpdateUser    .= "`banned_until` = ? ";
        			$QryUpdateUser    .= "WHERE universe_id = {{universe}} AND ";
        			$QryUpdateUser    .= "`username` = ?;";
        			Database::query($QryUpdateUser, 'users', [$BannedUntil, $name]);

        			$DoneMessage       = $lang['adm_bn_thpl'] ." ". $name ." ". $lang['adm_bn_isbn'];
        			$targetId = (int) Database::fetchColumn('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?', 'users', [$name]);
        			StaffLog::record('ban', StaffLog::TARGET_PLAYER, $targetId, (string) $name, trim($banReason . ' (' . date('d/m/Y H:i', (int) $BannedUntil) . ')'));
        			if ($targetId > 0) {
        			    \Xmke\Xnova\Admin\Sanctions::notifyBan($targetId, (string) $banReason, (int) $BannedUntil);
        			}
        			Page::adminMessage(Html::escape($DoneMessage), $lang['adm_bn_ttle'], 'lime');
        		}

        		$Page = $MustacheEngine->render($PageTpl, $parse);
        		Page::display( $Page, $lang['adm_bn_ttle'], false, true);
        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
