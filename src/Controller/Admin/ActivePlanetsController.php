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
        			$parse['online_list'] .= "<td class=\"adm-left\">". Html::escape($ActivePlanet['name']) ."</td>";
        			$parse['online_list'] .= "<td>[". $ActivePlanet['galaxy'] .":". $ActivePlanet['system'] .":". $ActivePlanet['planet'] ."]</td>";
        			$parse['online_list'] .= "<td class=\"adm-num\">". Format::number((new \Xmke\Xnova\Game\Score\ScoreChange())->planet($ActivePlanet)->totalPoints()) ."</td>";
        			$parse['online_list'] .= "<td class=\"adm-nowrap\">". Format::duration(time() - $ActivePlanet['last_update']) . "</td>";
        			$parse['online_list'] .= "</tr>";
        			$Count++;
        		}
        		$parse['active_count'] = $Count;

        		$page = $MustacheEngine->render( $PageTPL	, $parse );
        		Page::display( $page, $lang['adm_pl_title'], false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
