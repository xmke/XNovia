<?php

// Page code moved from admin/active_planets.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

final class ActivePlanetsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/interface');

        		$parse          = $lang;

        		$PageTPL        = Template::get('admin/active_planets_body');
        		$ActiveTime = time() - (15 * 60);
        		$AllActivePlanets = Database::query('SELECT * FROM ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN . ' WHERE universe_id = {{universe}} AND `last_update` >= ? AND `id_owner` > 0 ORDER BY `last_update` ASC', '', [$ActiveTime]);
        		$Count          = 0;

        		$parse['planets'] = [];
        		while ($ActivePlanet = $AllActivePlanets->fetch(PDO::FETCH_BOTH)) {
        			$parse['planets'][] = [
        				'name' => $ActivePlanet['name'],
        				'galaxy' => $ActivePlanet['galaxy'], 'system' => $ActivePlanet['system'], 'planet' => $ActivePlanet['planet'],
        				'points' => Format::number((new \Xmke\Xnova\Game\Score\ScoreChange())->planet($ActivePlanet)->totalPoints()),
        				'idle' => Format::duration(time() - $ActivePlanet['last_update']),
        			];
        			$Count++;
        		}
        		$parse['active_count'] = $Count;

        		$page = Template::renderString($PageTPL	, $parse );
        		Page::display( $page, $lang['adm_pl_title'], false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
