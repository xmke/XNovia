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
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

	Language::load('buddy');

$a = isset($_GET['a']) ? $_GET['a'] : "";
$e = isset($_GET['e']) ? $_GET['e'] : "";
$s = isset($_GET['s']) ? $_GET['s'] : "";
$u = isset($_GET['u']) ? intval($_GET['u']) : 0;


if ( $s == 1 && isset( $_GET['bid'] ) ) {
	Csrf::requireToken();
	// Remove an entry from the buddy list.
	$bid = isset($_GET['bid']) ? $_GET['bid'] : "";

	$buddy = Database::fetch('SELECT owner, sender, active FROM {{table}} WHERE `id` = ?;', 'buddy', [$bid]);
	if ( ($buddy['owner'] ?? null) == $user['id'] ) {
		if ( $buddy['active'] == 0 && $a == 1 ) {
			Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'buddy', [$bid]);
		} elseif ( $buddy['active'] == 1 ) {
			Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'buddy', [$bid]);
		} elseif ( $buddy['active'] == 0 ) {
			Database::query('UPDATE {{table}} SET `active` = \'1\' WHERE `id` = ?;', 'buddy', [$bid]);
		}
	} elseif ( ($buddy['sender'] ?? null) == $user['id'] ) {
		Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'buddy', [$bid]);
	}
} elseif ( isset($_POST['s']) && $_POST["s"] == 3 && $_POST["a"] == 1 && $_POST["e"] == 1 && isset( $_POST["u"] ) ) {
	// Process the buddy request.
	$uid = $user["id"];
	$u = isset($_POST['u']) ? intval($_POST['u']) : 0;

	$buddy = Database::fetch('SELECT 1 FROM {{table}} WHERE sender=? AND owner=? OR sender=? AND owner=?', 'buddy', [$uid, $u, $u, $uid]);

	if ( !$buddy ) {
		$text = $_POST['text'] ?? '';
		$text = is_string($text) ? $text : '';
		if ( mb_strlen($text, 'UTF-8') > 5000 ) {
			Page::message($lang['buddy_text_too_long'], $lang['sys_error_title']);
		}
		$text = strip_tags($text);
		Database::query('INSERT INTO {{table}} SET sender=?, owner=?, active=0, text=?', 'buddy', [$uid, $u, $text]);
		Page::message($lang['Request_sent'], $lang['Buddy_request']);
	} else {
		Page::message($lang['A_request_exists_already_for_this_user'], $lang['Buddy_request']);
	}
}

$page = "<br>";

if ( $a == 2 && $u > 0 ) {
	// Enter a message for the buddy request.
	$u = Database::fetch('SELECT id, username FROM {{table}} WHERE id=?', "users", [$u]);
	if ( isset( $u ) && $u["id"] != $user["id"] ) {
		$page .= "
		<script src=\"scripts/cntchar.js\" type=\"text/javascript\"></script>
		<script src=\"scripts/win.js\" type=\"text/javascript\"></script>
		<center>
			<form action=buddy.php method=post>
			<input type=hidden name=a value=1>
			<input type=hidden name=s value=3>
			<input type=hidden name=e value=1>
			<input type=hidden name=u value=" . $u["id"] . ">
			<table width=519>
			<tr>
				<td class=c colspan=2>{$lang['Buddy_request']}</td>
			</tr><tr>
				<th>{$lang['Player']}</th>
				<th>" . Html::escape($u["username"]) . "</th>
			</tr><tr>
				<th>{$lang['Request_text']} (<span id=\"cntChars\">0</span> / 5000 {$lang['characters']})</th>
				<th><textarea name=text cols=60 rows=10 onKeyUp=\"javascript:cntchar(5000)\"></textarea></th>
			</tr><tr>
				<td class=c><a href=\"javascript:back();\">{$lang['Back']}</a></td>
				<td class=c><input type=submit value='{$lang['Send']}'></td>
			</tr>
		</table></form>
		</center>
		</body>
		</html>";
		Page::display( $page, 'buddy' );
	} elseif ( $u["id"] == $user["id"] ) {
		Page::message($lang['You_cannot_ask_yourself_for_a_request'], $lang['Buddy_request']);
	}
}
// $a selects the requests, $e tells own requests from received ones
if ( $a == 1 )
	$TableTitle = ( $e == 1 ) ? $lang['My_requests']:$lang['Anothers_requests'];
else
	$TableTitle = $lang['Buddy_list'];

$page .= "
<table width=519>
<tr>
	<td class=c colspan=6>{$TableTitle}</td>
</tr>";

if ( $a === "" ) {
	$page .= "
	<tr>
		<th colspan=6><a href=?a=1>{$lang['Requests']}</a></th>
	</tr><tr>
		<th colspan=6><a href=?a=1&e=1>{$lang['My_requests']}</a></th>
	</tr><tr>
		<td class=c></td>
		<td class=c>{$lang['Name']}</td>
		<td class=c>{$lang['Alliance']}</td>
		<td class=c>{$lang['Coordinates']}</td>
		<td class=c>{$lang['Position']}</td>
		<td class=c></td>
	</tr>";
}

if ( $a == 1 ) {
	$query = ( $e == 1 ) ? "WHERE active=0 AND sender=?" : "WHERE active=0 AND owner=?";
} else {
	$query = "WHERE active=1 AND (sender=? OR owner=?)";
}
$params = $a == 1 ? [$user['id']] : [$user['id'], $user['id']];
$presence = $a == 1 ? 'b.text' : 'u.onlinetime';
$buddyrow = Database::query(
    "SELECT b.id AS buddy_id, {$presence}, u.id, u.username, u.galaxy, u.system, u.planet, u.ally_id, u.ally_name
     FROM {{table}}buddy AS b
     JOIN {{table}}users AS u ON u.id = CASE WHEN b.owner = ? THEN b.sender ELSE b.owner END
     {$query}",
    '', [$user['id'], ...$params]
);

$i = 0;
while ( $u = $buddyrow->fetch(PDO::FETCH_ASSOC) ) {
	// Requests
	if ( $i === 0 && $a == 1 ) {
		$page .= "
		<tr>
			<td class=c></td>
			<td class=c>{$lang['User']}</td>
			<td class=c>{$lang['Alliance']}</td>
			<td class=c>{$lang['Coordinates']}</td>
			<td class=c>{$lang['Text']}</td>
			<td class=c></td>
		</tr>";
	}

	$i++;
	$UserAlly = "";
	if ( $u["ally_id"] != 0 ) { // Alliance

		// if($allyrow){
		$UserAlly = "<a href=alliance.php?mode=ainfo&a=" . $u["ally_id"] . ">" . htmlspecialchars($u["ally_name"]) . "</a>";
		// }
	}

	if ( $a == 1 ) {
		$LastOnline = nl2br(Html::escape($u["text"]));
	} else {
		$LastOnline = "<font color=";
		if ( $u["onlinetime"] + 60 * 10 >= time() ) {
			$LastOnline .= "lime>{$lang['On']}";
		} elseif ( $u["onlinetime"] + 60 * 20 >= time() ) {
			$LastOnline .= "yellow>{$lang['15_min']}";
		} else {
			$LastOnline .= "red>{$lang['Off']}";
		}
		$LastOnline .= "</font>";
	}

	if ( $a == 1 && $e == 1 ) {
		$UserCommand = "<a href=\"?s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Delete_request']}</a>";
	} elseif ( $a == 1 ) {
		$UserCommand = "<a href=\"?s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Ok']}</a><br/>";
		$UserCommand .= "<a href=\"?a=1&amp;s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Reject']}</a></a>";
	} else {
		$UserCommand = "<a href=\"?s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Delete']}</a>";
	}

	$page .= "
	<tr>
		<th width=20>" . $i . "</th>
		<th><a href=messages.php?mode=write&id=" . $u["id"] . ">" . Html::escape($u["username"]) . "</a></th>
		<th>{$UserAlly}</th>
		<th><a href=\"galaxy.php?mode=3&galaxy=" . $u["galaxy"] . "&system=" . $u["system"] . "\">" . $u["galaxy"] . ":" . $u["system"] . ":" . $u["planet"] . "</a></th>
		<th>{$LastOnline}</th>
		<th>{$UserCommand}</th>
	</tr>";
}

if ( $i === 0 ) {
	$page .= "
	<tr>
		<th colspan=6>{$lang['There_is_no_request']}</th>
	</tr>";
}

if ( $a == 1 ) {
	$page .= "
	<tr>
		<td colspan=6 class=c><a href=buddy.php>{$lang['Back']}</a></td>
	</tr>";
}

$page .= "
	</table>
	</center>";

Page::display( $page, $lang['Buddy_list'], false );
// Created by Perberos. All rights reversed (C) 2006
