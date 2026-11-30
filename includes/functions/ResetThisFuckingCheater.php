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

function ResetThisFuckingCheater ( $UserID ) {
	global $lang;
	//$lang['user_reset_cheater']
	$TheUser        = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'users', [$UserID]);
	if($TheUser['authlevel'] == 0){
		$UserPlanet     = Database::fetch('SELECT `name` FROM {{table}} WHERE `id` = ?;', 'planets', [$TheUser['id_planet']]);
		DeleteSelectedUser ( $UserID );
		if ($UserPlanet['name'] != "") {
			// Creation de l'utilisateur
			$QryInsertUser  = "INSERT INTO {{table}} SET ";
			$QryInsertUser .= "`id` = ?, ";
			$QryInsertUser .= "`username` = ?, ";
			$QryInsertUser .= "`email` = ?, ";
			$QryInsertUser .= "`id_planet` = '0', ";
			$QryInsertUser .= "`authlevel` = ?, ";
			$QryInsertUser .= "`galaxy` = ?, ";
			$QryInsertUser .= "`system` = ?, ";
			$QryInsertUser .= "`planet` = ?, ";
			$QryInsertUser .= "`register_time` = ?, ";
			$QryInsertUser .= "`password` = ?;";
			Database::query($QryInsertUser, 'users', [$TheUser['id'], $TheUser['username'], $TheUser['email'], $TheUser['authlevel'], $TheUser['galaxy'], $TheUser['system'], $TheUser['planet'], $TheUser['register_time'], $TheUser['password']]);
	
			// On cherche le numero d'enregistrement de l'utilisateur fraichement cr??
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

			//Warning Message
			$sender = 1;
			$Subject = $lang['user_reset_attempt'];
			$message = $lang['user_reset_cheater'];
			SendSimpleMessage($NewUser['id'], $sender, time(), 1, "System", $Subject, $message);

			//Warn Admins
			$universeOperators = Database::query("SELECT `id` FROM {{table}} WHERE authlevel != 0", "users");
			$Subject = $lang['user_reset_attempt'];
			$message = $lang['user_reset_attempt_adm'].$NewUser['id'];
			while($operator = $universeOperators->fetch(PDO::FETCH_BOTH)){
				
				SendSimpleMessage($operator['id'], $sender, time(), 1, "System", $Subject, $message);
			}

		}
	}
	

	return;
}

?>