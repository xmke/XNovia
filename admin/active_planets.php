<?php
/**
 * Tis file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

	if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
		Language::load('admin/interface');

		$parse          = $lang;

		$PageTPL        = Template::get('admin/active_planets_body');
		$ActiveTime = time() - (15 * 60);
		$AllActivePlanets = Database::query('SELECT * FROM {{table}} WHERE `last_update` >= ? AND `id_owner` > 0 ORDER BY `last_update` ASC', 'planets', [$ActiveTime]);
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

?>