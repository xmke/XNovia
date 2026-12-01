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
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Planet\PlanetFactory;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

Language::load('admin/interface');

function ResetUniverse ( $CurrentUser ) {
	global $lang;

	if ((int) $CurrentUser['authlevel'] !== LEVEL_ADMIN) {
		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

	// Keep every account that was active during the last 15 days, with its home planet name.
	$activeSince = time() - 15 * 24 * 60 * 60;
	$keptUsers = Database::query(
		'SELECT u.username, u.password, u.email, u.authlevel, u.galaxy, u.`system`, u.planet, u.register_time, p.name AS planet_name
		 FROM {{table}}users AS u JOIN {{table}}planets AS p ON p.id = u.id_planet
		 WHERE u.onlinetime > ? AND p.name <> \'\'',
		'', [$activeSince]
	)->fetchAll(PDO::FETCH_ASSOC);

	// Deleting the accounts fires the triggers that remove their planets, statistics and technologies.
	Database::query('DELETE FROM {{table}}', 'users');
	foreach (['acs', 'alliance', 'announcements', 'banned', 'buddy', 'galaxy', 'errors', 'fleets', 'iraks', 'moons', 'messages', 'notes', 'combat_reports', 'statpoints', 'planets', 'multi', 'declared'] as $table) {
		Database::query('DELETE FROM {{table}}', $table);
	}

	foreach ($keptUsers as $keptUser) {
		Database::query(
			'INSERT INTO {{table}} SET `username` = ?, `email` = ?, `id_planet` = 0, `authlevel` = ?, `galaxy` = ?, `system` = ?, `planet` = ?, `register_time` = ?, `password` = ?;',
			'users',
			[$keptUser['username'], $keptUser['email'], $keptUser['authlevel'], $keptUser['galaxy'], $keptUser['system'], $keptUser['planet'], $keptUser['register_time'], $keptUser['password']]
		);
		$newUserId = Database::lastInsertId();
		PlanetFactory::createPlanet($keptUser['galaxy'], $keptUser['system'], $keptUser['planet'], $newUserId, $keptUser['planet_name'], true);
		$planet = Database::fetch('SELECT `id` FROM {{table}} WHERE `id_owner` = ? LIMIT 1;', 'planets', [$newUserId]);
		Database::query('UPDATE {{table}} SET `id_planet` = ?, `current_planet` = ? WHERE `id` = ?;', 'users', [$planet['id'], $planet['id'], $newUserId]);
	}
	Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'users_amount\' LIMIT 1;', 'config', [count($keptUsers)]);

	Page::adminMessage(count($keptUsers) . $lang['adm_rz_done'], $lang['adm_rz_ttle']);
}

	$PageTpl   = Template::get("admin/reset_body");
	$parse     = $lang;
	$parse['csrf_token'] = Csrf::token();

	if (($_POST['mode'] ?? '') === 'reset') {
		Csrf::requirePost();
		ResetUniverse ( $user );
	} else {
		$Page = $MustacheEngine->render($PageTpl, $parse);
		Page::display($Page, $lang['adm_rz_ttle'], false, true);
	}
