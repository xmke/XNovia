<?php

// Page code moved from admin/add_money.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;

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
        			$id          = $_POST['id'];
        			$metal       = $_POST['metal'];
        			$crystalAmount     = $_POST['crystal_amount'];
        			$deuteriumAmount        = $_POST['deut'];

        			$QryUpdatePlanet  = "UPDATE {{table}} SET ";
        			$QryUpdatePlanet .= "`metal` = `metal` + ?, ";
        			$QryUpdatePlanet .= "`crystal` = `crystal` + ?, ";
        			$QryUpdatePlanet .= "`deuterium` = `deuterium` + ? ";
        			$QryUpdatePlanet .= "WHERE ";
        			$QryUpdatePlanet .= "`id` = ? ";
        			Database::query($QryUpdatePlanet, "planets", [$metal, $crystalAmount, $deuteriumAmount, $id]);

        			Page::adminMessage($lang['adm_am_done'], $lang['adm_am_ttle']);
        		}
        		$Page = $MustacheEngine->render($PageTpl, $parse);

        		Page::display($Page, $lang['adm_am_ttle'], false, true);
        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
