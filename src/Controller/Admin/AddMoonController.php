<?php

// Page code moved from admin/add_moon.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Planet\PlanetFactory;

final class AddMoonController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/addmoon');

        		$mode      = isset($_POST['mode']) && $_POST['mode'] == "addit" ? $_POST['mode'] : "";

        		$PageTpl   = Template::get("admin/add_moon");
        		$parse     = $lang;

        		if ($mode == 'addit') {

        			$PlanetID  = $_POST['user'];
        			$MoonName  = $_POST['name'];

        			$QrySelectPlanet  = "SELECT galaxy, `system`, planet, id_owner FROM {{table}} ";
        			$QrySelectPlanet .= "WHERE universe_id = {{universe}} AND ";
        			$QrySelectPlanet .= "`id` = ?;";
        			$PlanetSelected = Database::fetch($QrySelectPlanet, 'planets', [$PlanetID]);

        			$Galaxy    = $PlanetSelected['galaxy'];
        			$System    = $PlanetSelected['system'];
        			$Planet    = $PlanetSelected['planet'];
                    $Owner     = $PlanetSelected['id_owner'];
        			$MoonID    = time();

        			PlanetFactory::createMoon( $Galaxy, $System, $Planet, $Owner, $MoonID, $MoonName, 20 );

        			StaffLog::record('add_moon', StaffLog::TARGET_PLAYER, (int) $Owner, StaffLog::playerName((int) $Owner), sprintf('%s [%d:%d:%d]', $MoonName, $Galaxy, $System, $Planet));
        			Page::adminMessage($lang['addm_done'], $lang['addm_title'], 'lime');
        		}
        		$Page = $MustacheEngine->render($PageTpl, $parse);

        		Page::display($Page, $lang['addm_title'], false, true);
        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}
        
    }
}
