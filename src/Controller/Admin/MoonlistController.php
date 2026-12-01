<?php

// Page code moved from admin/moonlist.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class MoonlistController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('overview');

        		$parse = $lang;
        $parse['moon'] = '';
        		$query = Database::query("SELECT `id`,`name`,`galaxy`,`system`,`planet`,`last_update` FROM {{table}} WHERE universe_id = {{universe}} AND planet_type='3'", "planets");
        		$i = 0;
        		while ($u = $query->fetch(PDO::FETCH_BOTH)) {
        			$parse['moon'] .= "<tr>"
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
        			$parse['moon'] .= "<tr><th class=b colspan=6>" . $lang['adm_single_moon'] . "</th></tr>";
        		else
        			$parse['moon'] .= "<tr><th class=b colspan=6>" . sprintf($lang['adm_moon_count'], $i) . "</th></tr>";

        		Page::display($MustacheEngine->render(Template::get('admin/moonlist_body'), $parse), 'Lunalist' , false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}
        
    }
}
