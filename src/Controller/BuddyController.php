<?php

// Page code moved from buddy.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;

final class BuddyController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        Language::load('buddy');

        $a = isset($_GET['a']) ? $_GET['a'] : "";
        $e = isset($_GET['e']) ? $_GET['e'] : "";
        $s = isset($_GET['s']) ? $_GET['s'] : "";
        $u = isset($_GET['u']) ? intval($_GET['u']) : 0;


        if ( $s == 1 && isset( $_GET['bid'] ) ) {
        	Csrf::requireToken();
        	// Remove an entry from the buddy list.
        	$bid = isset($_GET['bid']) ? $_GET['bid'] : "";

        	$buddy = Database::fetch('SELECT owner, sender, active FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
        	if ( ($buddy['owner'] ?? null) == $user['id'] ) {
        		if ( $buddy['active'] == 0 && $a == 1 ) {
        			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
        		} elseif ( $buddy['active'] == 1 ) {
        			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
        		} elseif ( $buddy['active'] == 0 ) {
        			Database::query('UPDATE {{table}} SET `active` = \'1\' WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
        		}
        	} elseif ( ($buddy['sender'] ?? null) == $user['id'] ) {
        		Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
        	}
        } elseif ( isset($_POST['s']) && $_POST["s"] == 3 && $_POST["a"] == 1 && $_POST["e"] == 1 && isset( $_POST["u"] ) ) {
        	// Process the buddy request.
        	$uid = $user["id"];
        	$u = isset($_POST['u']) ? intval($_POST['u']) : 0;

        	$buddy = Database::fetch('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND (sender=? AND owner=? OR sender=? AND owner=?)', 'buddy', [$uid, $u, $u, $uid]);

        	if ( !$buddy ) {
        		$text = $_POST['text'] ?? '';
        		$text = is_string($text) ? $text : '';
        		if ( mb_strlen($text, 'UTF-8') > 5000 ) {
        			Page::message($lang['buddy_text_too_long'], $lang['sys_error_title']);
        		}
        		$text = strip_tags($text);
        		Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, sender=?, owner=?, active=0, text=?', 'buddy', [$uid, $u, $text]);
        		Page::message($lang['Request_sent'], $lang['Buddy_request']);
        	} else {
        		Page::message($lang['A_request_exists_already_for_this_user'], $lang['Buddy_request']);
        	}
        }

        $page = "<br>";

        if ( $a == 2 && $u > 0 ) {
        	// Enter a message for the buddy request.
        	$u = Database::fetch('SELECT id, username FROM {{table}} WHERE universe_id = {{universe}} AND id=?', "users", [$u]);
        	if ( isset( $u ) && $u["id"] != $user["id"] ) {
        		$page .= "
		<script src=\"scripts/cntchar.js?v=" . \Xmke\Xnova\View\Asset::version() . "\"></script>
		<script src=\"scripts/win.js?v=" . \Xmke\Xnova\View\Asset::version() . "\"></script>
		<center>
			<form action=index.php?page=buddy method=post>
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
				<th><textarea name=text cols=60 rows=10 data-keyup=\"cntchar\" data-args=\"[5000]\"></textarea></th>
			</tr><tr>
				<td class=c><a href=\"#\" data-click=\"back\">{$lang['Back']}</a></td>
				<td class=c><input type=submit value='{$lang['Send']}'></td>
			</tr>
		</table></form>
		</center>
		</body>
		</html>";
        		Page::display( $page, 'buddy' );
        	} elseif ( $u !== null && $u["id"] == $user["id"] ) {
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
		<th colspan=6><a href=index.php?page=buddy&a=1>{$lang['Requests']}</a></th>
	</tr><tr>
		<th colspan=6><a href=index.php?page=buddy&a=1&e=1>{$lang['My_requests']}</a></th>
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
        	$query = ( $e == 1 ) ? "WHERE b.universe_id = {{universe}} AND active=0 AND sender=?" : "WHERE b.universe_id = {{universe}} AND active=0 AND owner=?";
        } else {
        	$query = "WHERE b.universe_id = {{universe}} AND active=1 AND (sender=? OR owner=?)";
        }
        $params = $a == 1 ? [$user['id']] : [$user['id'], $user['id']];
        $presence = $a == 1 ? 'b.text' : 'u.onlinetime';
        $buddyrow = Database::query(
            "SELECT b.id AS buddy_id, {$presence}, u.id, u.username, u.galaxy, u.system, u.planet, u.ally_id, u.ally_name
     FROM {{table}}buddy AS b
     JOIN {{table}}users AS u ON u.id = CASE WHEN b.owner = ? THEN b.sender ELSE b.owner END AND u.universe_id = {{universe}}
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
        		$UserAlly = "<a href=index.php?page=alliance&mode=ainfo&a=" . $u["ally_id"] . ">" . htmlspecialchars($u["ally_name"]) . "</a>";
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
        		$UserCommand = "<a href=\"index.php?page=buddy&s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Delete_request']}</a>";
        	} elseif ( $a == 1 ) {
        		$UserCommand = "<a href=\"index.php?page=buddy&s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Ok']}</a><br/>";
        		$UserCommand .= "<a href=\"index.php?page=buddy&a=1&amp;s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Reject']}</a></a>";
        	} else {
        		$UserCommand = "<a href=\"index.php?page=buddy&s=1&amp;bid=" . (int) $u["buddy_id"] . "&amp;" . Csrf::query() . "\">{$lang['Delete']}</a>";
        	}

        	$page .= "
	<tr>
		<th width=20>" . $i . "</th>
		<th><a href=index.php?page=messages&mode=write&id=" . $u["id"] . ">" . Html::escape($u["username"]) . "</a></th>
		<th>{$UserAlly}</th>
		<th><a href=\"index.php?page=galaxy&mode=3&galaxy=" . $u["galaxy"] . "&system=" . $u["system"] . "\">" . $u["galaxy"] . ":" . $u["system"] . ":" . $u["planet"] . "</a></th>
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
		<td colspan=6 class=c><a href=index.php?page=buddy>{$lang['Back']}</a></td>
	</tr>";
        }

        $page .= "
	</table>
	</center>";

        Page::display( $page, $lang['Buddy_list'], false );
        // Created by Perberos. All rights reversed (C) 2006
        
    }
}
