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

use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

	if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {

		$parse = $lang;
		$query = Database::query("SELECT `id`,`name`,`galaxy`,`system`,`planet`,`last_update` FROM {{table}} WHERE planet_type='1'", "planets");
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
?>