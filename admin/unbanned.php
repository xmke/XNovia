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

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Template;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

	if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {

		$parse = $lang + ['csrf_token' => Csrf::token()];

		$mode = isset($_GET['mode']) ? $_GET['mode'] : "";

		if ($mode != 'change') {
			$parse['Name'] = $lang['adm_player_name'];
		} elseif ($mode == 'change') {
            Csrf::requirePost();
			$playerName = $_POST['nam'];
			Database::query('DELETE FROM {{table}} WHERE who2=?', 'banned', [$playerName]);
			Database::query('UPDATE {{table}} SET banned=0, banned_until=0 WHERE username=?', "users", [$playerName]);
			Page::message(sprintf($lang['adm_unban_done'], Html::escape($playerName)), 'Information');
		}

		Page::display($MustacheEngine->render(Template::get('admin/unbanned'), $parse), "Overview", false, true);
	} else {
		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

?>