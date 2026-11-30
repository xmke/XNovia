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

function SendSimpleMessage ( $Owner, $Sender, $Time, $Type, $From, $Subject, $Message) {
	global $messfields;

	if ($Time == '') {
		$Time = time();
	}

	Database::query('INSERT INTO {{table}} SET message_owner=?, message_sender=?, message_time=?, message_type=?, message_from=?, message_subject=?, message_text=?', 'messages', [$Owner, $Sender, $Time, $Type, $From, $Subject, $Message]);

	$QryUpdateUser  = "UPDATE {{table}} SET ";
	$QryUpdateUser .= Database::identifier($messfields[$Type]) . ' = ' . Database::identifier($messfields[$Type]) . ' + 1, ';
	$QryUpdateUser .= Database::identifier($messfields[100]) . ' = ' . Database::identifier($messfields[100]) . ' + 1 ';
	$QryUpdateUser .= "WHERE ";
	$QryUpdateUser .= "`id` = ?;";
	Database::query($QryUpdateUser, 'users', [$Owner]);

}

// Revision history :
// 1.0 - Initial release as a reusable function.
// 1.1 - Handle messages by type.
// 1.2 - Fix apostrophe handling in text fields.
// 1.3 - Use $Time to display the exact timestamp of fleet events.

?>