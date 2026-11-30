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

/**
 * Store a message and update the recipient's unread counters.
 * $Sender is a player id, or 0/empty for system messages.
 */
function SendSimpleMessage($Owner, $Sender, $Time, $Type, $From, $Subject, $Message): void
{
	global $messfields;

	$type = (int) $Type;
	if (!isset($messfields[$type])) {
		$type = 0;
	}
	$time = (int) $Time > 0 ? (int) $Time : time();
	Database::query(
		'INSERT INTO {{table}} SET message_owner = ?, message_sender = ?, message_time = ?, message_type = ?, message_from = ?, message_subject = ?, message_text = ?',
		'messages', [(int) $Owner, (int) $Sender, $time, $type, (string) $From, (string) $Subject, (string) $Message]
	);
	$counter = Database::identifier($messfields[$type]);
	$total = Database::identifier($messfields[100]);
	Database::query("UPDATE {{table}} SET {$counter} = {$counter} + 1, {$total} = {$total} + 1 WHERE `id` = ?", 'users', [(int) $Owner]);
}
