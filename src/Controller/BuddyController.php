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
use Xmke\Xnova\View\Template;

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

        if ( $a == 2 && $u > 0 ) {
        	// Enter a message for the buddy request.
        	$u = Database::fetch('SELECT id, username FROM {{table}} WHERE universe_id = {{universe}} AND id=?', "users", [$u]);
        	if ( isset( $u ) && $u["id"] != $user["id"] ) {
        		Page::display( Template::render('buddy_request', array_replace($lang, ['id' => (int) $u['id'], 'username' => $u['username']])), 'buddy' );
        	} elseif ( $u !== null && $u["id"] == $user["id"] ) {
        		Page::message($lang['You_cannot_ask_yourself_for_a_request'], $lang['Buddy_request']);
        	}
        }
        // $a selects the requests, $e tells own requests from received ones
        if ( $a == 1 )
        	$TableTitle = ( $e == 1 ) ? $lang['My_requests']:$lang['Anothers_requests'];
        else
        	$TableTitle = $lang['Buddy_list'];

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

        $rows = [];
        while ( $u = $buddyrow->fetch(PDO::FETCH_ASSOC) ) {
        	$row = [
        		'index' => count($rows) + 1,
        		'buddy_id' => (int) $u['buddy_id'],
        		'id' => (int) $u['id'],
        		'username' => $u['username'],
        		'ally_id' => (int) $u['ally_id'],
        		'ally_name' => $u['ally_name'],
        		'galaxy' => (int) $u['galaxy'],
        		'system' => (int) $u['system'],
        		'planet' => (int) $u['planet'],
        	];
        	if ( $a == 1 ) {
        		$row['text'] = nl2br(Html::escape($u['text']));
        	} elseif ( $u['onlinetime'] + 60 * 10 >= time() ) {
        		$row += ['online_color' => 'lime', 'online_label' => $lang['On']];
        	} elseif ( $u['onlinetime'] + 60 * 20 >= time() ) {
        		$row += ['online_color' => 'yellow', 'online_label' => $lang['15_min']];
        	} else {
        		$row += ['online_color' => 'red', 'online_label' => $lang['Off']];
        	}
        	$rows[] = $row;
        }

        $page = Template::render('buddy', array_replace($lang, [
        	'title' => $TableTitle,
        	'list' => $a === '',
        	'requests' => $a == 1,
        	'own' => $a == 1 && $e == 1,
        	'received' => $a == 1 && $e != 1,
        	'friend' => $a != 1,
        	'rows' => $rows,
        	'has_rows' => $rows !== [],
        	'csrf_query' => Csrf::query(),
        ]));

        Page::display( $page, $lang['Buddy_list'], false );
        // Created by Perberos. All rights reversed (C) 2006
        
    }
}
