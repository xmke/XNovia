<?php

// Page code moved from admin/active_planets.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

final class ActivePlanetsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/interface');

        		$parse          = $lang;

        		$PageTPL        = Template::get('admin/active_planets_body');
        		$ActiveTime = time() - (15 * 60);
        		$AllActivePlanets = Database::query('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `last_update` >= ? AND `id_owner` > 0 ORDER BY `last_update` ASC', 'planets', [$ActiveTime]);
        		$Count          = 0;

        		$parse['online_list'] = "";
        		while ($ActivePlanet = $AllActivePlanets->fetch(PDO::FETCH_BOTH)) {
        			$parse['online_list'] .= "<tr>";
        			$parse['online_list'] .= "<td class=b><center><b>". Html::escape($ActivePlanet['name']) ."</b></center></td>";
        			$parse['online_list'] .= "<td class=b><center><b>[". $ActivePlanet['galaxy'] .":". $ActivePlanet['system'] .":". $ActivePlanet['planet'] ."]</b></center></td>";
        			$parse['online_list'] .= "<td class=m><center><b>". Format::number((new \Xmke\Xnova\Game\Score\ScoreChange())->planet($ActivePlanet)->totalPoints()) ."</b></center></td>";
        			$parse['online_list'] .= "<td class=b><center><b>". Format::duration(time() - $ActivePlanet['last_update']) . "</b></center></td>";
        			$parse['online_list'] .= "</tr>";
        			$Count++;
        		}
        		$parse['online_list'] .= "<tr>";
        		$parse['online_list'] .= "<th class=\"b\" colspan=\"4\">". $lang['adm_pl_they'] ." ". $Count ." ". $lang['adm_pl_apla'] ."</th>";
        		$parse['online_list'] .= "</tr>";

        		$page = $MustacheEngine->render( $PageTPL	, $parse );
        		Page::display( $page, $lang['adm_pl_title'], false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
