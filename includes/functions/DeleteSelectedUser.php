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

function DeleteSelectedUser ( $UserID ) {

	//Warning : technologies record will be deleted by MySQL Trigger (BEFORE DROP trigger)
	$TheUser = Database::fetch('SELECT ally_id FROM {{table}} WHERE `id` = ?;', 'users', [$UserID]);
	if ( $TheUser['ally_id'] != 0 ) {
		$TheAlly = Database::fetch('SELECT id, ally_members FROM {{table}} WHERE `id` = ?;', 'alliance', [$TheUser['ally_id']]);
		$TheAlly['ally_members'] -= 1;
		if ( $TheAlly['ally_members'] > 0 ) {
			Database::query('UPDATE {{table}} SET `ally_members` = ? WHERE `id` = ?;', 'alliance', [$TheAlly['ally_members'], $TheAlly['id']]);
		} else {
			Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'alliance', [$TheAlly['id']]);
			Database::query('DELETE FROM {{table}} WHERE `stat_type` = \'2\' AND `id_owner` = ?;', 'statpoints', [$TheAlly['id']]);
		}
	}
	Database::query('DELETE FROM {{table}} WHERE `stat_type` = \'1\' AND `id_owner` = ?;', 'statpoints', [$UserID]);

	$ThePlanets = Database::query('SELECT id, `galaxy`, `system`, planet, planet_type FROM {{table}} WHERE `id_owner` = ?;', 'planets', [$UserID]);
	while ( $OnePlanet = $ThePlanets->fetch(PDO::FETCH_ASSOC) ) {
		if ( $OnePlanet['planet_type'] == 1 ) {
			Database::query('DELETE FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'galaxy', [$OnePlanet['galaxy'], $OnePlanet['system'], $OnePlanet['planet']]);
		} elseif ( $OnePlanet['planet_type'] == 3 ) {
			Database::query('DELETE FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `lunapos` = ?;', 'lunas', [$OnePlanet['galaxy'], $OnePlanet['system'], $OnePlanet['planet']]);
		}
		Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'planets', [$OnePlanet['id']]);
	}
	Database::query('DELETE FROM {{table}} WHERE `message_sender` = ?;', 'messages', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `message_owner` = ?;', 'messages', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `owner` = ?;', 'notes', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `fleet_owner` = ?;', 'fleets', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `id_owner1` = ?;', 'rw', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `id_owner2` = ?;', 'rw', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `sender` = ?;', 'buddy', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `owner` = ?;', 'buddy', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `user` = ?;', 'annonce', [$UserID]);
	Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'users', [$UserID]);

}

?>