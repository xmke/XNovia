<?php

// Page code moved from admin/add_money.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Request;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class AddMoneyController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/interface');

        		$mode      = isset($_POST['mode']) ? $_POST['mode'] : "";

        		$PageTpl   = Template::get("admin/add_money");
        		$parse     = $lang;

        		if ($mode == 'addit') {
        			$id              = Request::int('id', 0, 'post');
        			$metal           = Request::int('metal', 0, 'post');
        			$crystalAmount   = Request::int('crystal_amount', 0, 'post');
        			$deuteriumAmount = Request::int('deut', 0, 'post');

        			$QryUpdatePlanet  = "UPDATE {{table}} SET ";
        			$QryUpdatePlanet .= "`metal` = GREATEST(`metal` + ?, 0), ";
        			$QryUpdatePlanet .= "`crystal` = GREATEST(`crystal` + ?, 0), ";
        			$QryUpdatePlanet .= "`deuterium` = GREATEST(`deuterium` + ?, 0) ";
        			$QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
        			$QryUpdatePlanet .= "`id` = ? ";
        			if (Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'planets', [$id]) === null) {
        				Page::adminMessage($lang['adm_am_ttle'] . ': #' . $id . ' ?', $lang['adm_am_ttle']);
        			}
        			Database::query($QryUpdatePlanet, "planets", [$metal, $crystalAmount, $deuteriumAmount, $id]);

        			StaffLog::record('credit', StaffLog::TARGET_PLANET, $id, StaffLog::planetLabel($id), sprintf('metal %+d, crystal %+d, deuterium %+d', $metal, $crystalAmount, $deuteriumAmount));
        			Page::adminMessage($lang['adm_am_done'], $lang['adm_am_ttle'], 'lime');
        		}
        		$Page = $MustacheEngine->render($PageTpl, $parse);

        		Page::display($Page, $lang['adm_am_ttle'], false, true);
        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
