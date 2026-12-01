<?php

// Page code moved from admin/planetlist.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class PlanetlistController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {

        		$parse = $lang;
        		$query = Database::query("SELECT `id`,`name`,`galaxy`,`system`,`planet`,`last_update` FROM {{table}} WHERE universe_id = {{universe}} AND planet_type='1'", "planets");
        		$i = 0;
        		$parse['planets'] = "";
        		while ($u = $query->fetch(PDO::FETCH_BOTH)) {
        			$parse['planets'] .= "<tr>"
        			. "<td class=b><center><b>" . $u['id'] . "</center></b></td>"
        			. "<td class=b><center><b>" . Html::escape($u['name']) . "</center></b></td>"
        			. "<td class=b><center><b>" . $u['galaxy'] . "</center></b></td>"
        			. "<td class=b><center><b>" . $u['system'] . "</center></b></td>"
        			. "<td class=b><center><b>" . $u['planet'] . "</center></b></td>"
        			. "<td class=b><center><b>" . date('d/m/Y H:i:s', $u['last_update']) . "</center></b></td>"
        			. "</tr>";
        			$i++;
        		}

        		if ($i == "1")
        			$parse['planets'] .= "<tr><th class=b colspan=6>" . $lang['adm_single_planet'] . "</th></tr>";
        		else
        			$parse['planets'] .= "<tr><th class=b colspan=6>" . sprintf($lang['adm_planet_count'], $i) . "</th></tr>";

        		Page::display($MustacheEngine->render(Template::get('admin/planetlist_body'), $parse), 'Planetlist', false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        // Created by e-Zobar. All rights reversed (C) XNova Team 2008
        
    }
}
