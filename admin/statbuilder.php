<?php
/**
 * This file is part of XNova:Legacies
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
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Security\Csrf;

define('INSIDE'  , true);
define('INSTALL' , false);
define('IN_ADMIN', true);

require_once dirname(dirname(__FILE__)) .'/common.php';

// Points follow each game event; this tool rebuilds them from the game state
// (after a manual database change) and refreshes the rankings.
if (strtolower(substr(PHP_SAPI, 0, 3)) == 'cli' || in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
	Language::load('admin/interface');

	if (PHP_SAPI !== 'cli' && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
		Page::adminMessage('<form method="post" action="statbuilder.php"><p>' . $lang['adm_stat_explain'] . '</p><input type="submit" value="' . $lang['adm_stat_run'] . '"></form>', $lang['adm_stat_title']);
	}
	if (PHP_SAPI !== 'cli') {
		Csrf::requirePost();
	}
	set_time_limit(0);
	$players = \Xmke\Xnova\Game\Score\Scoreboard::recalculateAll();

	Page::adminMessage(sprintf($lang['adm_stat_done'], $players), $lang['adm_stat_title']);
} else {
	Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
}
