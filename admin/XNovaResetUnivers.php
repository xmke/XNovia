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

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

includeLang('admin/interface');

function XNovaResetUnivers ( $CurrentUser ) {
	global $lang;

	if (in_array($CurrentUser['authlevel'], array(LEVEL_ADMIN))) {

		// Back up the users and planets tables.
		Database::query("RENAME TABLE {{table}} TO {{table}}_s", 'planets');
		Database::query("RENAME TABLE {{table}} TO {{table}}_s", 'users');
		Database::query("RENAME TABLE {{table}} TO {{table}}_s", 'galaxy');
		Database::query("RENAME TABLE {{table}} TO {{table}}_s", 'banned');

		// Recreate the structure of the renamed tables.
		Database::query("CREATE  TABLE IF NOT EXISTS {{table}} ( LIKE {{table}}_s );", 'planets');
		Database::query("CREATE  TABLE IF NOT EXISTS {{table}} ( LIKE {{table}}_s );", 'users');
		Database::query("CREATE  TABLE IF NOT EXISTS {{table}} ( LIKE {{table}}_s );", 'galaxy');
		Database::query("CREATE  TABLE IF NOT EXISTS {{table}} ( LIKE {{table}}_s );", 'banned');

		// Empty all tables.
		Database::query("TRUNCATE TABLE {{table}}", 'aks');
		Database::query("TRUNCATE TABLE {{table}}", 'alliance');
		Database::query("TRUNCATE TABLE {{table}}", 'annonce');
		Database::query("TRUNCATE TABLE {{table}}", 'banned');
		Database::query("TRUNCATE TABLE {{table}}", 'buddy');
		Database::query("TRUNCATE TABLE {{table}}", 'galaxy');
		Database::query("TRUNCATE TABLE {{table}}", 'errors');
		Database::query("TRUNCATE TABLE {{table}}", 'fleets');
		Database::query("TRUNCATE TABLE {{table}}", 'iraks');
		Database::query("TRUNCATE TABLE {{table}}", 'lunas');
		Database::query("TRUNCATE TABLE {{table}}", 'messages');
		Database::query("TRUNCATE TABLE {{table}}", 'notes');
		Database::query("TRUNCATE TABLE {{table}}", 'rw');
		Database::query("TRUNCATE TABLE {{table}}", 'statpoints');

		$AllUsers  = Database::query("SELECT `username`,`password`,`email`, `authlevel`,`galaxy`,`system`,`planet`, `onlinetime`, `register_time`, `id_planet` FROM {{table}} WHERE 1;", 'users_s');
		$LimitTime = time() - (15 * (24 * (60 * 60)));
		$TransUser = 0;
		while ( $TheUser = $AllUsers->fetch(PDO::FETCH_ASSOC) ) {
			if ( $TheUser['onlinetime'] > $LimitTime ) {
				$UserPlanet     = Database::fetch('SELECT `name` FROM {{table}} WHERE `id` = ?;', 'planets_s', [$TheUser['id_planet']]);
				if ($UserPlanet['name'] != "") {
					// Creation de l'utilisateur
					$QryInsertUser  = "INSERT INTO {{table}} SET ";
					$QryInsertUser .= "`username` = ?, ";
					$QryInsertUser .= "`email` = ?, ";
					$QryInsertUser .= "`id_planet` = '0', ";
					$QryInsertUser .= "`authlevel` = ?, ";
					$QryInsertUser .= "`galaxy` = ?, ";
					$QryInsertUser .= "`system` = ?, ";
					$QryInsertUser .= "`planet` = ?, ";
					$QryInsertUser .= "`register_time` = ?, ";
					$QryInsertUser .= "`password` = ?;";
					Database::query($QryInsertUser, 'users', [$TheUser['username'], $TheUser['email'], $TheUser['authlevel'], $TheUser['galaxy'], $TheUser['system'], $TheUser['planet'], $TheUser['register_time'], $TheUser['password']]);

					// On cherche le numero d'enregistrement de l'utilisateur fraichement cr��
					$NewUser        = Database::fetch('SELECT `id` FROM {{table}} WHERE `username` = ? LIMIT 1;', 'users', [$TheUser['username']]);

					CreateOnePlanetRecord ($TheUser['galaxy'], $TheUser['system'], $TheUser['planet'], $NewUser['id'], $UserPlanet['name'], true);
					// Find the newly created planet, which should have a unique ID.
					$PlanetID       = Database::fetch('SELECT `id` FROM {{table}} WHERE `id_owner` = ? LIMIT 1;', 'planets', [$NewUser['id']]);

					// Update the player with their home planet details.
					$QryUpdateUser  = "UPDATE {{table}} SET ";
					$QryUpdateUser .= "`id_planet` = ?, ";
					$QryUpdateUser .= "`current_planet` = ? ";
					$QryUpdateUser .= "WHERE ";
					$QryUpdateUser .= "`id` = ?;";
					Database::query($QryUpdateUser, 'users', [$PlanetID['id'], $PlanetID['id'], $NewUser['id']]);
					$TransUser++;
				}
			}
		} // while
		// Update the registered player count.
		Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'users_amount\' LIMIT 1;', 'config', [$TransUser]);

		// Remove the temporary tables.
		Database::query("DROP TABLE {{table}}", 'planets_s');
		Database::query("DROP TABLE {{table}}", 'users_s');

		AdminMessage ( $TransUser . $lang['adm_rz_done'], $lang['adm_rz_ttle'] );
	} else {
		AdminMessage ( $lang['sys_noalloaw'], $lang['sys_noaccess'] );
	}
	die;
}

	$mode      = $_POST['mode'] ?? '';
	$PageTpl   = gettemplate("admin/reset_body");
	$parse     = $lang;

	if ($mode == 'reset') {
		XNovaResetUnivers ( $user );
	} else {
		$Page = $MustacheEngine->render($PageTpl, $parse);
		display ($Page, $lang['adm_rz_ttle'], false, true);
	}

?>