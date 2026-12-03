<?php

// Page code moved from alliance.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\UserText;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\MessageBox;
use Xmke\Xnova\Game\Mailbox;

final class AllianceController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        // Request parameters (0 / '' when absent).
        $sort1 = intval($_GET['sort1'] ?? 0);
        $sort2 = intval($_GET['sort2'] ?? 0);
        $d = isset($_GET['d']) && is_numeric($_GET['d']) ? (int) $_GET['d'] : null;
        $rank = intval($_GET['rank'] ?? 0);
        $kick = intval($_POST['kick'] ?? 0);
        $id = intval($_GET['id'] ?? 0);


        if(empty($user['id'])){
        echo '<script nonce="' . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . '">';
        echo 'parent.location="../";';
        echo '</script>';
        exit;
        }

        $mode     = $_GET['mode'] ?? '';
        $yes      = $_GET['yes'] ?? '';
        $edit     = $_GET['edit'] ?? '';
        $allyid   = intval($_GET['allyid'] ?? 0);
        $show     = intval($_GET['show'] ?? 0);
        $sort     = intval($_GET['sort'] ?? 0);
        $sendmail = intval($_GET['sendmail'] ?? 0);
        $t        = $_GET['t'] ?? '';
        $a        = intval($_GET['a'] ?? 0);
        $tag      = $_GET['tag'] ?? '';

        if ($mode === 'admin' && in_array($edit, ['ally', 'give', 'members', 'requests'], true)) {
            if (isset($_GET['kick'])) {
                http_response_code(405);
                header('Allow: POST');
                exit;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                Csrf::requirePost();
            }
        }

        $page = '';

        Language::load('alliance');

        /* The alliance page has three parts: the common part (no membership check), the part for players without an alliance and the part for members. */
        // Initial request handling.

        if ($mode === 'ainfo') {
        	$a = intval($_GET['a'] ?? 0);
        	$tag = $_GET['tag'] ?? '';
        	// Guard against invalid input.
        	// query
        	$lang['Alliance_information'] = $lang['ally_info_title'];

        	if (isset($_GET['tag'])) {
        		$allyrow = Database::fetch('SELECT id, ally_name, ally_tag, ally_members, ally_image, ally_description, ally_web FROM {{table}} WHERE universe_id = {{universe}} AND ally_tag=?', "alliance", [$tag]);
        	} elseif (is_numeric($a) && $a != 0) {
        		$allyrow = Database::fetch('SELECT id, ally_name, ally_tag, ally_members, ally_image, ally_description, ally_web FROM {{table}} WHERE universe_id = {{universe}} AND id=?', "alliance", [$a]);
        	} else {
              Page::message($lang['ally_not_found'], $lang['ally_info_title']);
        	}
        	// Handle a missing alliance.
        	if (!$allyrow) {
              Page::message($lang['ally_not_found'], $lang['ally_info_title']);
        	}
            extract($allyrow, EXTR_SKIP);
            $id = $allyrow['id'];
            $ally_image = UserText::url($ally_image ?? '');
            $ally_web = UserText::url($ally_web ?? '');
            $ally_description = UserText::alliance($ally_description ?? '');

        	if ($ally_image !== "") {
        		$ally_image = "<tr><th colspan=2><img src=\"{$ally_image}\"></td></tr>";
        	}

        	if ($ally_description != "") {
        		$ally_description = "<tr><th colspan=2 height=100>{$ally_description}</th></tr>";
        	} else
        		$ally_description = "<tr><th colspan=2 height=100>" . $lang['ally_no_description'] . "</th></tr>";

        	if ($ally_web != "") {
        		$ally_web = "<tr>
		<th>{$lang['Initial_page']}</th>
		<th><a href=\"{$ally_web}\">{$ally_web}</a></th>
		</tr>";
        	}

        	$lang['ally_member_scount'] = $ally_members;
        	$lang['ally_name'] = htmlspecialchars($ally_name);
        	$lang['ally_tag'] = htmlspecialchars($ally_tag);
        	$lang['ally_description'] = $ally_description;
        	$lang['ally_image'] = $ally_image;
        	$lang['ally_web'] = $ally_web;

        	if ($user['ally_id'] == 0) {
        		$lang['bewerbung'] = "<tr>
	  <th>Candidature</th>
	  <th><a href=\"index.php?page=alliance&mode=apply&amp;allyid=" . $id . "\">" . $lang['ally_apply_link'] . "</a></th>

	</tr>";
        	} else
        		$lang['bewerbung'] = "Candidature";

        	$page .= $MustacheEngine->render(Template::get('alliance_ainfo'), $lang);
        	Page::display($page, str_replace('%s', htmlspecialchars((string) $ally_name), $lang['Info_of_Alliance']));
        }
        // --[Alliance checks]-------------------------
        if ($user['ally_id'] == 0) { // Player without an alliance
        	if ($mode == 'make' && $user['ally_request'] == 0) { // Make alliance
        		/* Alliance creation */
        		if ($yes == 1 && $_POST) {
        			/* Check that the name and tag are free, then create the alliance. */
        			$newTag = self::allianceText($_POST['atag'] ?? null, self::TAG_LENGTH);
        			$newName = self::allianceText($_POST['aname'] ?? null, self::NAME_LENGTH);
        			if ($newTag === '') {
        				Page::message($lang['have_not_tag'], $lang['make_alliance']);
        			}
        			if ($newName === '') {
        				Page::message($lang['have_not_name'], $lang['make_alliance']);
        			}

        			if (self::tagTaken($newTag)) {
        				Page::message(str_replace('%s', htmlspecialchars($newTag), $lang['always_exist']), $lang['make_alliance']);
        			}

        			// The founder must still be without alliance (a second request may have created one).
        			$created = Database::transaction(static function () use ($newName, $newTag, $user): bool {
        				Database::query('INSERT INTO {{table}} SET
			universe_id = {{universe}}, `ally_name`=?,
			`ally_tag`=? ,
			`ally_owner`=?,
			`ally_owner_range`=\'Leader\',
			`ally_members`=\'1\',
			`ally_register_time`=?', "alliance", [$newName, $newTag, $user['id'], time()]);
        				$allianceId = Database::lastInsertId();
        				$joined = Database::query('UPDATE {{table}} SET
			`ally_id`=?,
			`ally_name`=?,
			`ally_register_time`=?
			WHERE universe_id = {{universe}} AND `id`=? AND ally_id = 0 AND ally_request = 0', "users", [$allianceId, $newName, (time()), $user['id']]);
        				if ($joined->rowCount() !== 1) {
        					Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$allianceId]);
        					return false;
        				}
        				return true;
        			});
        			if (!$created) {
        				Page::message($lang['it_is_not_posible_to_apply'], $lang['make_alliance']);
        			}

        			$page = MessageBox::form(str_replace('%s', htmlspecialchars($newTag), $lang['ally_maked']),

        				str_replace('%s', htmlspecialchars($newTag), $lang['alliance_has_been_maked']) . "<br><br>", "", $lang['Ok']);
        		} else {
        			$page .= $MustacheEngine->render(Template::get('alliance_make'), $lang);
        		}

        		Page::display($page, $lang['make_alliance']);
        	}

        	if ($mode == 'search' && $user['ally_request'] == 0) { // search one

        		$parse = $lang;
        		$lang['searchtext'] = Html::escape($_POST['searchtext'] ?? '');
        		$page = $MustacheEngine->render(Template::get('alliance_searchform'), $lang);

        		if ($_POST) { // Same search as index.php?page=search
        			// searchtext
        			$search = Database::query('SELECT id, ally_name, ally_tag, ally_members FROM {{table}} WHERE universe_id = {{universe}} AND (ally_name LIKE ? or ally_tag LIKE ?) LIMIT 30', "alliance", [Database::containsPattern((string) ($_POST['searchtext'] ?? '')), Database::containsPattern((string) ($_POST['searchtext'] ?? ''))]);

        			if ($search->rowCount() != 0) {
        				$template = Template::get('alliance_searchresult_row');
        				$parse['result'] = '';

        				while ($s = $search->fetch(PDO::FETCH_BOTH)) {
        					$entry = array();
                            $entry['ally_tag'] = '[<a href="index.php?page=alliance&mode=apply&amp;allyid=' . (int) $s['id'] . '">' . htmlspecialchars($s['ally_tag']) . '</a>]';
        					$entry['ally_name'] = htmlspecialchars($s['ally_name']);
        					$entry['ally_members'] = $s['ally_members'];

        					$parse['result'] .= $MustacheEngine->render($template, $entry);
        				}

        				$page .= $MustacheEngine->render(Template::get('alliance_searchresult_table'), $parse);
        			}
        		}

        		Page::display($page, $lang['search_alliance']);
        	}

        	if ($mode == 'apply' && $user['ally_request'] == 0) { // solicitudes
        		if (!is_numeric($_GET['allyid']) || !$_GET['allyid'] || $user['ally_request'] != 0 || $user['ally_id'] != 0) {
        			Page::message($lang['it_is_not_posible_to_apply'], $lang['it_is_not_posible_to_apply']);
        		}
        		// Fetch the alliance details.
        		$allyrow = Database::fetch('SELECT ally_tag,ally_request,ally_request_notallow FROM {{table}} WHERE universe_id = {{universe}} AND id=?', "alliance", [(intval($_GET['allyid']))]);

        		if (!$allyrow) {
        			Page::message($lang['it_is_not_posible_to_apply'], $lang['it_is_not_posible_to_apply']);
        		}
        		// Alliance closed to applications by its administrators.
        		if ((int) $allyrow['ally_request_notallow'] === 1) {
        			Page::message($lang['No_allow_request'], $lang['it_is_not_posible_to_apply']);
        		}

        		extract($allyrow);

        		if (($_POST['further'] ?? '') == $lang['Send']) { // Same search as index.php?page=search
        			$applicationText = is_string($_POST['text'] ?? null) ? mb_substr(strip_tags($_POST['text']), 0, 5000) : '';
        			Database::query('UPDATE {{table}} SET `ally_request`=?, ally_request_text=?, ally_register_time=? WHERE universe_id = {{universe}} AND `id`=? AND ally_id = 0 AND ally_request = 0', "users", [(intval($allyid)), $applicationText, (time()), $user['id']]);
        			// Show the success message.
        			Page::message($lang['apply_registered'], $lang['your_apply']);
        			// Show the failure message.
        			// message($lang['apply_cantbeadded'], $lang['your_apply']);
        		} else {
        			$text_apply = ($ally_request) ? $ally_request : $lang['There_is_no_a_text_apply'];
        		}

        		$parse = $lang;
        		$parse['allyid'] = intval($_GET['allyid']);
        		$parse['chars_count'] = mb_strlen($text_apply, 'UTF-8');
        		$parse['text_apply'] = Html::escape($text_apply);
        		$parse['Write_to_alliance'] = str_replace('%s', htmlspecialchars($ally_tag), $lang['Write_to_alliance']);

        		$page = $MustacheEngine->render(Template::get('alliance_applyform'), $parse);

        		Page::display($page, $lang['Write_to_alliance']);
        	}

        	if ($user['ally_request'] != 0) { // Waiting for an answer to the application
        		// Look up the alliance tag.
        		$allyquery = Database::fetch('SELECT ally_tag FROM {{table}} WHERE universe_id = {{universe}} AND id=? ORDER BY `id`', "alliance", [(intval($user['ally_request']))]);

        		extract($allyquery);
        		if ($_POST['bcancel']) {
        			Database::query('UPDATE {{table}} SET `ally_request`=0 WHERE universe_id = {{universe}} AND `id`=?', "users", [$user['id']]);

        			$lang['request_text'] = str_replace('%s', htmlspecialchars($ally_tag), $lang['Canceled_a_request_text']);
        			$lang['button_text'] = $lang['Ok'];
        			$page = $MustacheEngine->render(Template::get('alliance_apply_waitform'), $lang);
        		} else {
        			$lang['request_text'] = str_replace('%s', htmlspecialchars($ally_tag), $lang['Waiting_a_request_text']);
        			$lang['button_text'] = $lang['Delete_apply'];
        			$page = $MustacheEngine->render(Template::get('alliance_apply_waitform'), $lang);
        		}

        		Page::display($page, $lang['Your_request']);
        	} else { // View for players without an alliance
        		// Default view: no application and no alliance
        		$page .= $MustacheEngine->render(Template::get('alliance_defaultmenu'), $lang);
        		Page::display($page, $lang['alliance']);
        	}
        }

        //---------------------------------------------------------------------------------------------------------------------------------------------------
        // Alliance member actions.
        elseif ($user['ally_id'] != 0 && $user['ally_request'] == 0) { // Alliance member view

        	// The number of pending applications comes with the alliance row.
        	$ally = Database::fetch(
        		'SELECT a.*, (SELECT COUNT(*) FROM {{table}}users AS r WHERE r.universe_id = {{universe}} AND r.ally_request = a.id) AS request_count
		 FROM {{table}}alliance AS a WHERE a.universe_id = {{universe}} AND a.id = ?',
        		'', [$user['ally_id']]
        	);
        	if ($ally === null) {
        		// The alliance no longer exists: detach the player.
        		Database::query('UPDATE {{table}} SET `ally_id` = 0, `ally_name` = \'\', `ally_rank_id` = 0, `ally_request` = 0 WHERE universe_id = {{universe}} AND `id` = ?', 'users', [$user['id']]);
        		Page::message($lang['ally_notexist'], $lang['your_alliance']);
        	}

        	$ally_ranks = \Xmke\Xnova\Common\SerializedArray::decode($ally['ally_ranks'] ?? null);
        	$allianceRanks = $ally_ranks;
        	$isAllianceOwner = $ally['ally_owner'] == $user['id'];
        	$userRank = $ally_ranks[(int) $user['ally_rank_id'] - 1] ?? [];
        	$hasRight = static fn (string $right): bool => $isAllianceOwner || (int) ($userRank[$right] ?? 0) === 1;

        	$user_can_watch_memberlist_status = $hasRight('online_status');
        	$user_can_watch_memberlist = $hasRight('member_list');
        	$user_can_send_mails = $hasRight('circular_mail');
        	$user_can_kick = $hasRight('kick');
        	$user_can_edit_rights = $hasRight('edit_rights');
        	$user_can_exit_alliance = $hasRight('disband');
        	$user_can_view_applications = $hasRight('view_applications');
        	$user_can_manage_applications = $hasRight('manage_applications');
        	$user_admin = $hasRight('administer');
        	$user_onlinestatus = $user_can_watch_memberlist_status;

        	if ($mode == 'exit') {
        		if ($ally['ally_owner'] == $user['id']) {
        			Page::message($lang['Owner_cant_go_out'], $lang['Alliance']);
        		}
        		$allianceName = htmlspecialchars($ally['ally_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        		// Leave the alliance (the member count used to stay unchanged).
        		if ($yes == 1 && Request::isPost()) {
        			Database::transaction(static function () use ($user, $ally): void {
        				Database::query('UPDATE {{table}} SET `ally_id` = 0, `ally_name` = \'\', `ally_rank_id` = 0 WHERE universe_id = {{universe}} AND `id` = ?', 'users', [$user['id']]);
        				Database::query('UPDATE {{table}} SET `ally_members` = GREATEST(`ally_members` - 1, 0) WHERE universe_id = {{universe}} AND `id` = ?', 'alliance', [$ally['id']]);
        			});
        			$lang['Go_out_welldone'] = str_replace("%s", $allianceName, $lang['Go_out_welldone']);
        			$page = MessageBox::form($lang['Go_out_welldone'], "<br>", 'index.php?page=alliance', $lang['Ok']);
        		} else {
        			// Ask the player to confirm leaving.
        			$lang['Want_go_out'] = str_replace("%s", $allianceName, $lang['Want_go_out']);
        			$page = MessageBox::form($lang['Want_go_out'], "<br>", "index.php?page=alliance&mode=exit&yes=1", $lang['sys_yes']);
        		}
        		Page::display($page);
        	}

        	if ($mode == 'memberslist') {
        		// Member list: members of the alliance with their home planet coordinates and points.
        		// Load the alliance ranks.
        		$allianceRanks = $ally_ranks;
        		// $user_can_watch_memberlist
        		// Check permissions.
        		if ($ally['ally_owner'] != $user['id'] && !$user_can_watch_memberlist) {
        			Page::message($lang['Denied_access'], $lang['Members_list']);
        		}
        		// Display order.
        		$sortSql = '';
        		if ($sort2) {
        			$sort1 = intval($_GET['sort1'] ?? 0);
        			$sort2 = intval($_GET['sort2'] ?? 0);

        			if ($sort1 == 1) {
        				$sort = " ORDER BY `username`";
        			} elseif ($sort1 == 2) {
        				$sort = " ORDER BY `username`";
        			} elseif ($sort1 == 4) {
        				$sort = " ORDER BY `ally_register_time`";
        			} elseif ($sort1 == 5) {
        				$sort = " ORDER BY `onlinetime`";
        			} else {
        				$sort = " ORDER BY `id`";
        			}

        			if ($sort2 == 1) {
        				$sort .= " DESC;";
        			} elseif ($sort2 == 2) {
        				$sort .= " ASC;";
        			}
        			$sortSql = $sort;
                }
                $listuser = Database::query(
                    "SELECT u.id, u.username, u.galaxy, u.system, u.planet, u.ally_rank_id, u.ally_register_time, u.onlinetime,
                    (SELECT s.total_points FROM {{table}}statpoints AS s
                     WHERE s.stat_type = 1 AND s.stat_code = 1 AND s.id_owner = u.id LIMIT 1) AS total_points
             FROM {{table}}users AS u WHERE u.universe_id = {{universe}} AND u.ally_id = ?{$sortSql}",
                    '', [$user['ally_id']]
                );
        		// Count the members.
        		$i = 0;
        		// Use the table row template.
        		$template = Template::get('alliance_memberslist_row');
        		$page_list = '';
        		while ($u = $listuser->fetch(PDO::FETCH_BOTH)) {

        			$i++;
        			$u['i'] = $i;

        			if ($u["onlinetime"] + 60 * 10 >= time() && $user_can_watch_memberlist_status) {
        				[$u['online_color'], $u['online_text']] = ['lime', $lang['On']];
        			} elseif ($u["onlinetime"] + 60 * 20 >= time() && $user_can_watch_memberlist_status) {
        				[$u['online_color'], $u['online_text']] = ['yellow', $lang['15_min']];
        			} elseif ($user_can_watch_memberlist_status) {
        				[$u['online_color'], $u['online_text']] = ['red', $lang['Off']];
        			} else {
        				[$u['online_color'], $u['online_text']] = ['orange', '-'];
        			}
        			// Rank name.
        			if ($ally['ally_owner'] == $u['id']) {
        				$u["ally_range"] = ($ally['ally_owner_range'] == '')?"Leader":$ally['ally_owner_range'];
        			} elseif (isset($allianceRanks[$u['ally_rank_id']]['name'])) {
        				$u["ally_range"] = $allianceRanks[$u['ally_rank_id']]['name'];
        			} else {
        				$u["ally_range"] = $lang['Novate'];
        			}

        			$u['points'] = "" . Format::number($u['total_points'] ?? 0) . "";

        			if ($u['ally_register_time'] > 0)
        				$u['ally_register_time'] = date("Y-m-d h:i:s", $u['ally_register_time']);
        			else
        				$u['ally_register_time'] = "-";

        			$page_list .= $MustacheEngine->render($template, $u);
        		}
        		// Update the sort link.
        		if ($sort2 == 1) {
        			$s = 2;
        		} elseif ($sort2 == 2) {
        			$s = 1;
        		} else {
        			$s = 1;
        		}

        		if ($i != $ally['ally_members']) {
        			Database::query('UPDATE {{table}} SET `ally_members`=? WHERE universe_id = {{universe}} AND `id`=?', 'alliance', [$i, $ally['id']]);
        		}

        		$parse = $lang;
        		$parse['i'] = $i;
        		$parse['s'] = $s;
        		$parse['list'] = $page_list;

        		$page .= $MustacheEngine->render(Template::get('alliance_memberslist_table'), $parse);

        		Page::display($page, $lang['Members_list']);
        	}

        	if ($mode == 'circular') { // Correo circular
        		/* Send a circular message to the members. */
        		// Loop through the ranks.
        		$allianceRanks = $ally_ranks;
        		// Check permissions.
        		if ($ally['ally_owner'] != $user['id'] && !$user_can_send_mails) {
        			Page::message($lang['Denied_access'], $lang['Send_circular_mail']);
        		}

        		if ($sendmail == 1) {
        			$mutedUntil = \Xmke\Xnova\Admin\Sanctions::mutedUntil((int) $user['id']);
        			if ($mutedUntil > 0) {
        			    \Xmke\Xnova\Common\Language::load('sanctions');
        			    Page::message(sprintf($lang['sanction_muted'], date('d/m/Y H:i', $mutedUntil)), $lang['Send_circular_mail']);
        			}
        			$_POST['r'] = intval($_POST['r']);
        			$_POST['text'] = strip_tags($_POST['text']);

        			if ($_POST['r'] == 0) {
        				$sq = Database::query('SELECT id,username FROM {{table}} WHERE universe_id = {{universe}} AND ally_id=?', "users", [$user['ally_id']]);
        			} else {
        				$sq = Database::query('SELECT id,username FROM {{table}} WHERE universe_id = {{universe}} AND ally_id=? AND ally_rank_id=?', "users", [$user['ally_id'], $_POST['r']]);
        			}
        			// Loop through the recipients.
        			$list = '';
        			while ($u = $sq->fetch(PDO::FETCH_BOTH)) {
        				Database::query('INSERT INTO {{table}} SET
				universe_id = {{universe}}, `message_owner`=?,
				`message_sender`=? ,
				`message_time`=?,
				`message_type`=\'2\',
				`message_from`=?,
				`message_subject`=?,
				`message_text`=?
				', "messages", [$u['id'], $user['id'], (time()), $ally['ally_tag'], $user['username'], $_POST['text']]);
        				$list .= "<br>" . Html::escape($u['username']) . " ";
        			}

        			Database::query('UPDATE {{table}} SET `new_message`=new_message+1 WHERE universe_id = {{universe}} AND ally_id=? AND ally_rank_id=?', "users", [$user['ally_id'], $_POST['r']]);
        			Database::query('UPDATE {{table}} SET `mnl_alliance`=mnl_alliance+1 WHERE universe_id = {{universe}} AND ally_id=? AND ally_rank_id=?', "users", [$user['ally_id'], $_POST['r']]);
        			/* Confirmation listing the recipients. */
        			$page = MessageBox::form($lang['Circular_sended'], $lang['ally_circular_recipients'] . $list, "index.php?page=alliance", $lang['Ok'], true);
        			Page::display($page, $lang['Send_circular_mail']);
        		}

        		$lang['r_list'] = "<option value=\"0\">{$lang['All_players']}</option>";
        		if ($allianceRanks) {
        			foreach($allianceRanks as $id => $array) {
        				$lang['r_list'] .= "<option value=\"" . ($id + 1) . "\">" . Html::escape($array['name']) . "</option>";
        			}
        		}

        		$page .= $MustacheEngine->render(Template::get('alliance_circular'), $lang);

        		Page::display($page, $lang['Send_circular_mail']);
        	}

        	if ($mode == 'admin' && $edit == 'rights') { // Manage alliance rank permissions.
        		$allianceRanks = $ally_ranks;

        		if ($ally['ally_owner'] != $user['id'] && !$user_can_edit_rights) {
        			Page::message($lang['Denied_access'], $lang['Members_list']);
        		} elseif (!empty($_POST['newrangname'])) {
        			$name = strip_tags($_POST['newrangname']);

        			$allianceRanks[] = array('name' => $name,
        				'circular_mail' => 0,
        				'disband' => 0,
        				'kick' => 0,
        				'view_applications' => 0,
        				'administer' => 0,
        				'manage_applications' => 0,
        				'member_list' => 0,
        				'online_status' => 0,
        				'edit_rights' => 0
        				);

        			$ranks = serialize($allianceRanks);

        			Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE universe_id = {{universe}} AND `id`=?', "alliance", [$ranks, $ally['id']]);

        			$goto = "index.php?" . ($_SERVER["QUERY_STRING"] ?? "page=alliance");

        			header("Location: " . $goto);
        			exit();
        		} elseif (isset($_POST['id']) && is_array($_POST['id'])) {
        			$ally_ranks_new = array();

        			foreach ($_POST['id'] as $id) {
        				if (!isset($allianceRanks[$id]['name'])) {
        					continue; // unknown rank
        				}
        				$name = $allianceRanks[$id]['name'];

        				$ally_ranks_new[$id]['name'] = $name;

        				if (isset($_POST['u' . $id . 'r0'])) {
        					$ally_ranks_new[$id]['disband'] = 1;
        				} else {
        					$ally_ranks_new[$id]['disband'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r1']) && $ally['ally_owner'] == $user['id']) {
        					$ally_ranks_new[$id]['kick'] = 1;
        				} else {
        					$ally_ranks_new[$id]['kick'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r2'])) {
        					$ally_ranks_new[$id]['view_applications'] = 1;
        				} else {
        					$ally_ranks_new[$id]['view_applications'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r3'])) {
        					$ally_ranks_new[$id]['member_list'] = 1;
        				} else {
        					$ally_ranks_new[$id]['member_list'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r4'])) {
        					$ally_ranks_new[$id]['manage_applications'] = 1;
        				} else {
        					$ally_ranks_new[$id]['manage_applications'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r5'])) {
        					$ally_ranks_new[$id]['administer'] = 1;
        				} else {
        					$ally_ranks_new[$id]['administer'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r6'])) {
        					$ally_ranks_new[$id]['online_status'] = 1;
        				} else {
        					$ally_ranks_new[$id]['online_status'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r7'])) {
        					$ally_ranks_new[$id]['circular_mail'] = 1;
        				} else {
        					$ally_ranks_new[$id]['circular_mail'] = 0;
        				}

        				if (isset($_POST['u' . $id . 'r8'])) {
        					$ally_ranks_new[$id]['edit_rights'] = 1;
        				} else {
        					$ally_ranks_new[$id]['edit_rights'] = 0;
        				}
        			}

        			$ranks = serialize($ally_ranks_new);

        			Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE universe_id = {{universe}} AND `id`=?', "alliance", [$ranks, $ally['id']]);

        			$goto = "index.php?" . ($_SERVER["QUERY_STRING"] ?? "page=alliance");

        			header("Location: " . $goto);
        			exit();
        		}
        		// Delete an entry.
        		elseif (isset($d) && isset($ally_ranks[$d])) {
        			Csrf::requireToken();
        			unset($ally_ranks[$d]);
        			$ally['ally_rank'] = serialize($ally_ranks);

        			Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE universe_id = {{universe}} AND `id`=?', "alliance", [$ally['ally_rank'], $ally['id']]);
        		}

        		if (empty($ally_ranks)) { // No ranks defined
        			$list = "<th>{$lang['There_is_not_range']}</th>";
        		} else { // Ranks defined
        			// Load the table template.
        			$list = $MustacheEngine->render(Template::get('alliance_admin_laws_head'), $lang);
        			$template = Template::get('alliance_admin_laws_row');
        			// Build the rank list.
        			$i = 0;

        			foreach($ally_ranks as $a => $b) {
        				if ($ally['ally_owner'] == $user['id']) {
        					// $i++;u2r5
        					$lang['id'] = $a;
        					$lang['delete'] = "<a href=\"index.php?page=alliance&mode=admin&amp;edit=rights&amp;d={$a}&amp;" . Csrf::query() . "\"><img src=\"" . DEFAULT_SKINPATH . "pic/abort.gif\" alt=\"" . Html::escape(strip_tags($lang['Delete_range'])) . "\" border=0></a>";
        					$lang['r0'] = Html::escape($b['name']);
        					$lang['a'] = $a;
        					$lang['r1'] = "<input type=checkbox name=\"u{$a}r0\"" . (($b['disband'] == 1)?' checked="checked"':'') . ">"; //{$b[1]}
        					$lang['r2'] = "<input type=checkbox name=\"u{$a}r1\"" . (($b['kick'] == 1)?' checked="checked"':'') . ">";
        					$lang['r3'] = "<input type=checkbox name=\"u{$a}r2\"" . (($b['view_applications'] == 1)?' checked="checked"':'') . ">";
        					$lang['r4'] = "<input type=checkbox name=\"u{$a}r3\"" . (($b['member_list'] == 1)?' checked="checked"':'') . ">";
        					$lang['r5'] = "<input type=checkbox name=\"u{$a}r4\"" . (($b['manage_applications'] == 1)?' checked="checked"':'') . ">";
        					$lang['r6'] = "<input type=checkbox name=\"u{$a}r5\"" . (($b['administer'] == 1)?' checked="checked"':'') . ">";
        					$lang['r7'] = "<input type=checkbox name=\"u{$a}r6\"" . (($b['online_status'] == 1)?' checked="checked"':'') . ">";
        					$lang['r8'] = "<input type=checkbox name=\"u{$a}r7\"" . (($b['circular_mail'] == 1)?' checked="checked"':'') . ">";
        					$lang['r9'] = "<input type=checkbox name=\"u{$a}r8\"" . (($b['edit_rights'] == 1)?' checked="checked"':'') . ">";

        					$list .= $MustacheEngine->render($template, $lang);
        				} else {
        					$lang['id'] = $a;
        					$lang['r0'] = Html::escape($b['name']);
        					$lang['delete'] = "<a href=\"index.php?page=alliance&mode=admin&amp;edit=rights&amp;d={$a}&amp;" . Csrf::query() . "\"><img src=\"" . DEFAULT_SKINPATH . "pic/abort.gif\" alt=\"" . Html::escape(strip_tags($lang['Delete_range'])) . "\" border=0></a>";
        					$lang['a'] = $a;
        					$lang['r1'] = "<b>-</b>";
        					$lang['r2'] = "<input type=checkbox name=\"u{$a}r1\"" . (($b['kick'] == 1)?' checked="checked"':'') . ">";
        					$lang['r3'] = "<input type=checkbox name=\"u{$a}r2\"" . (($b['view_applications'] == 1)?' checked="checked"':'') . ">";
        					$lang['r4'] = "<input type=checkbox name=\"u{$a}r3\"" . (($b['member_list'] == 1)?' checked="checked"':'') . ">";
        					$lang['r5'] = "<input type=checkbox name=\"u{$a}r4\"" . (($b['manage_applications'] == 1)?' checked="checked"':'') . ">";
        					$lang['r6'] = "<input type=checkbox name=\"u{$a}r5\"" . (($b['administer'] == 1)?' checked="checked"':'') . ">";
        					$lang['r7'] = "<input type=checkbox name=\"u{$a}r6\"" . (($b['online_status'] == 1)?' checked="checked"':'') . ">";
        					$lang['r8'] = "<input type=checkbox name=\"u{$a}r7\"" . (($b['circular_mail'] == 1)?' checked="checked"':'') . ">";
        					$lang['r9'] = "<input type=checkbox name=\"u{$a}r8\"" . (($b['edit_rights'] == 1)?' checked="checked"':'') . ">";

        					$list .= $MustacheEngine->render($template, $lang);
        				}
        			}

        			if (count($ally_ranks) != 0) {
        				$list .= $MustacheEngine->render(Template::get('alliance_admin_laws_feet'), $lang);
        			}
        		}

        		$lang['list'] = $list;
        		$page .= $MustacheEngine->render(Template::get('alliance_admin_laws'), $lang);

        		Page::display($page, $lang['Law_settings']);
        	}

        	if ($mode == 'admin' && $edit == 'ally') {
                if (!$user_admin) {
                    http_response_code(403);
                    Page::message($lang['Denied_access'], $lang['Alliance_admin']);
                }
        		if ($t != 1 && $t != 2 && $t != 3) {
        			$t = 1;
        		}
        		if (!empty($_POST['options'])) {
        			$ally['ally_owner_range'] = htmlspecialchars(strip_tags($_POST['owner_range']));

        			$ally['ally_web'] = htmlspecialchars(strip_tags($_POST['web']));

        			$ally['ally_image'] = htmlspecialchars(strip_tags($_POST['image']));

        			$ally['ally_request_notallow'] = intval($_POST['request_notallow']);

        			if ($ally['ally_request_notallow'] != 0 && $ally['ally_request_notallow'] != 1) {
                    Page::message($lang['ally_choose_application_option'], $lang['sys_error_title']);
        				exit;
        			}

        			Database::query('UPDATE {{table}} SET
			`ally_owner_range`=?,
			`ally_image`=?,
			`ally_web`=?,
			`ally_request_notallow`=?
			WHERE universe_id = {{universe}} AND `id`=?', "alliance", [$ally['ally_owner_range'], $ally['ally_image'], $ally['ally_web'], $ally['ally_request_notallow'], $ally['id']]);
        		} elseif (!empty($_POST['t'])) {
        			if ($t == 3) {
        				$ally['ally_request'] = strip_tags($_POST['text']);

        				Database::query('UPDATE {{table}} SET
				`ally_request`=?
				WHERE universe_id = {{universe}} AND `id`=?', "alliance", [$ally['ally_request'], $ally['id']]);
        			} elseif ($t == 2) {
        				$ally['ally_text'] = strip_tags($_POST['text']);
        				Database::query('UPDATE {{table}} SET
				`ally_text`=?
				WHERE universe_id = {{universe}} AND `id`=?', "alliance", [$ally['ally_text'], $ally['id']]);
        			} else {
        				$ally['ally_description'] = strip_tags($_POST['text']);

        				Database::query('UPDATE {{table}} SET
				`ally_description`=?
				WHERE universe_id = {{universe}} AND `id`=?', "alliance", [$ally['ally_description'], $ally['id']]);
        			}
        		}
        		/* Show the form of the text selected by $t. */
        		if ($t == 3) {
        			$lang['request_type'] = $lang['Show_of_request_text'];
        		} elseif ($t == 2) {
        			$lang['request_type'] = $lang['Internal_text_of_alliance'];
        		} else {
        			$lang['request_type'] = $lang['Public_text_of_alliance'];
        		}

        		// The request text (t=3) used to show the public text instead.
        		$lang['text'] = htmlspecialchars(match ((int) $t) {
        			2 => $ally['ally_text'] ?? '',
        			3 => $ally['ally_request'] ?? '',
        			default => $ally['ally_description'] ?? '',
        		});
        		$lang['t'] = $t;

        		$lang['ally_web'] = UserText::url($ally['ally_web'] ?? '');
        		$lang['ally_image'] = UserText::url($ally['ally_image'] ?? '');
        		$lang['ally_request_notallow_0'] = (($ally['ally_request_notallow'] == 1) ? ' SELECTED' : '');
        		$lang['ally_request_notallow_1'] = (($ally['ally_request_notallow'] == 0) ? ' SELECTED' : '');
        		$lang['csrf_token'] = Csrf::token();
                $lang['ally_owner_range'] = htmlspecialchars($ally['ally_owner_range'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        		$lang['Transfer_alliance'] = MessageBox::form($lang['ally_transfer_title'], "", "index.php?page=alliance&mode=admin&edit=give", $lang['Continue']);
        		$lang['Disolve_alliance'] = MessageBox::form("Dissoudre L'alliance", "", "index.php?page=alliance&mode=admin&edit=exit", $lang['Continue']);

        		$page .= $MustacheEngine->render(Template::get('alliance_admin'), $lang);
        		Page::display($page, $lang['Alliance_admin']);
        	}

            if ($mode == 'admin' && $edit == 'give') {
                if ($ally['ally_owner'] != $user['id']) {
                    http_response_code(403);
                    Page::message($lang['Denied_access'], $lang['Alliance_admin']);
                }
                if (isset($_POST['id'])) {
                    $successor = filter_var($_POST['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $transfer = Database::query(
                        'UPDATE {{table}}alliance AS a JOIN {{table}}users AS u ON u.ally_id = a.id
                 SET a.ally_owner = u.id WHERE a.universe_id = {{universe}} AND u.universe_id = {{universe}} AND a.id = ? AND a.ally_owner = ? AND u.id = ? AND u.ally_request = 0',
                        '', [$ally['id'], $user['id'], $successor ?: 0]
                    );
                    if ($transfer->rowCount() === 0) {
                        http_response_code(403);
                        Page::message($lang['Denied_access'], $lang['Alliance_admin']);
                    }
                    header('Location: index.php?page=alliance');
                    exit;
                }
                $selection = Database::query('SELECT id, username FROM {{table}} WHERE universe_id = {{universe}} AND ally_id = ? AND ally_request = 0 AND id <> ?', 'users', [$ally['id'], $user['id']]);
                $select = '';
                while ($member = $selection->fetch(PDO::FETCH_ASSOC)) {
                    $select .= '<option value="' . (int) $member['id'] . '">' . htmlspecialchars($member['username']) . '</option>';
                }
                $page .= '<form method="post" action="index.php?page=alliance&mode=admin&amp;edit=give">'
                    . '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">'
                    . '<select name="id">' . $select . '</select><button type="submit">Donner</button></form>';
                Page::display($page, $lang['Alliance_admin']);
            }

        	if ($mode == 'admin' && $edit == 'members') { // Manage alliance members.
        		/* Member management: assign the ranks that grant permissions. */
        		// Check permissions.
        		if ($ally['ally_owner'] != $user['id'] && !$user_can_kick) {
        			Page::message($lang['Denied_access'], $lang['Members_list']);
        		}

        		/* Kicking members requires permission number 1. */
                if ($kick !== 0) {
                    Database::query(
                        "UPDATE {{table}} SET ally_id = 0, ally_name = '', ally_rank_id = 0
                 WHERE universe_id = {{universe}} AND id = ? AND ally_id = ? AND id <> ?",
                        'users', [$kick, $ally['id'], $ally['ally_owner']]
                    );
                } elseif (isset($_POST['newrang'])) {
                    $rank = filter_var($_POST['newrang'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                    if ($ally['ally_owner'] != $user['id'] || $rank === false || ($rank !== 0 && !isset($ally_ranks[$rank - 1]))) {
                        http_response_code(403);
                        Page::message($lang['Denied_access'], $lang['Members_list']);
                    }
                    Database::query(
                        'UPDATE {{table}} SET ally_rank_id = ? WHERE universe_id = {{universe}} AND id = ? AND ally_id = ? AND id <> ?',
                        'users', [$rank, $id, $ally['id'], $ally['ally_owner']]
                    );
                }
        		// Load the row templates.
        		$template = Template::get('alliance_admin_members_row');
        		$f_template = Template::get('alliance_admin_members_function');
        		// Display order.
        		$sortSql = '';
        		if ($sort2) {
        			// Append =0 for the coordinates.
        			if ($sort1 == 1) {
        				$sort = " ORDER BY `username`";
        			} elseif ($sort1 == 2) {
        				$sort = " ORDER BY `username`";
        			} elseif ($sort1 == 4) {
        				$sort = " ORDER BY `ally_register_time`";
        			} elseif ($sort1 == 5) {
        				$sort = " ORDER BY `onlinetime`";
        			} else {
        				$sort = " ORDER BY `id`";
        			}

        			if ($sort2 == 1) {
        				$sort .= " DESC;";
        			} elseif ($sort2 == 2) {
        				$sort .= " ASC;";
        			}
        			$sortSql = $sort;
                }
                $listuser = Database::query(
                    "SELECT u.id, u.username, u.galaxy, u.system, u.planet, u.ally_rank_id, u.ally_register_time, u.onlinetime,
                    (SELECT s.total_points FROM {{table}}statpoints AS s
                     WHERE s.stat_type = 1 AND s.stat_code = 1 AND s.id_owner = u.id LIMIT 1) AS total_points
             FROM {{table}}users AS u WHERE u.universe_id = {{universe}} AND u.ally_id = ?{$sortSql}",
                    '', [$user['ally_id']]
                );
        		// Count the members.
        		$i = 0;
        		// Use the table row template.
        		$page_list = '';
        		$lang['memberzahl'] = $listuser->rowCount();

        		while ($u = $listuser->fetch(PDO::FETCH_BOTH)) {

        			$i++;
        			$u['i'] = $i;
        			// Days inactive.
        			$u['points'] = "" . Format::number($u['total_points'] ?? 0) . "";
        			$days = intdiv(time() - (int) $u['onlinetime'], 3600) % 24;
        			$u["onlinetime"] = str_replace("%s", $days, "%s d");
        			// Rank name.
        			if ($ally['ally_owner'] == $u['id']) {
        				$ally_range = ($ally['ally_owner_range'] == '')?$lang['Founder']:$ally['ally_owner_range'];
        			} elseif ($u['ally_rank_id'] == 0 || !isset($ally_ranks[$u['ally_rank_id']-1]['name'])) {
        				$ally_range = $lang['Novate'];
        			} else {
        				$ally_range = $ally_ranks[$u['ally_rank_id']-1]['name'];
        			}

        			/* Member rows with the available actions. */
        			if ($ally['ally_owner'] == $u['id'] || $rank == $u['id']) {
        				$u["functions"] = '';
        			} elseif ($user_can_kick) {
        				$f['Expel_user'] = $lang['Expel_user'];
        				$f['Set_range'] = $lang['Set_range'];
        				$f['You_are_sure_want_kick_to'] = str_replace("%s", Html::escape($u['username']), $lang['You_are_sure_want_kick_to']);
        				$f['id'] = $u['id'];
                        $f['csrf_token'] = Csrf::token();
        				$u["functions"] = $MustacheEngine->render($f_template, $f);
        			} else {
        				$u["functions"] = '';
        			}
        			// Form controls.
        			if ($rank != $u['id']) {
        				$u['ally_range'] = $ally_range;
        			} else {
        				$u['ally_range'] = '';
        			}
        			$u['ally_register_time'] = date("Y-m-d h:i:s", $u['ally_register_time']);
        			$page_list .= $MustacheEngine->render($template, $u);
        			if ($rank == $u['id']) {
        				$r['Rank_for'] = str_replace("%s", $u['username'], $lang['Rank_for']);
        				$r['options'] .= "<option value=\"0\">{$lang['Novate']}</option>";

        				foreach($ally_ranks as $a => $b) {
        					$r['options'] .= "<option value=\"" . ($a + 1) . "\"";
        					if ($u['ally_rank_id']-1 == $a) {
        						$r['options'] .= ' selected=selected';
        					}
        					$r['options'] .= ">" . Html::escape($b['name']) . "</option>";
        				}
        				$r['id'] = $u['id'];
        				$r['Save'] = $lang['Save'];
        				$page_list .= $MustacheEngine->render(Template::get('alliance_admin_members_row_edit'), $r + ['csrf_token' => Csrf::token()]);
        			}
        		}
        		// Update the sort link.
        		if ($sort2 == 1) {
        			$s = 2;
        		} elseif ($sort2 == 2) {
        			$s = 1;
        		} else {
        			$s = 1;
        		}

        		if ($i != $ally['ally_members']) {
        			Database::query('UPDATE {{table}} SET `ally_members`=? WHERE universe_id = {{universe}} AND `id`=?', 'alliance', [$i, $ally['id']]);
        		}

        		$lang['memberslist'] = $page_list;
        		$lang['s'] = $s;
        		$page .= $MustacheEngine->render(Template::get('alliance_admin_members_table'), $lang);

        		Page::display($page, $lang['Members_administrate']);
        		// Action 9 changes the alliance tag.
        		// Action 10 changes the alliance name.
        	}

        	if ($mode == 'admin' && $edit == 'requests') { // Manage membership applications.
        		if ($ally['ally_owner'] != $user['id'] && !$user_can_manage_applications) {
        			Page::message($lang['Denied_access'], $lang['Check_the_requests']);
        		}

                $action = $_POST['action'] ?? '';
                if ($action === 'Accepter' || $action === 'Refuser') {
                    $accept = $action === 'Accepter';
                    $application = Database::query(
                        "UPDATE {{table}} SET ally_name = ?, ally_id = ?, ally_rank_id = 0, ally_request = 0, ally_request_text = ''
                 WHERE universe_id = {{universe}} AND id = ? AND ally_request = ? AND ally_id = 0",
                        'users', [$accept ? $ally['ally_name'] : '', $accept ? $ally['id'] : 0, $show, $ally['id']]
                    );
                    if ($application->rowCount() !== 1) {
                        http_response_code(403);
                        Page::message($lang['Denied_access'], $lang['Check_the_requests']);
                    }
                    if ($accept) {
                        Database::query('UPDATE {{table}} SET ally_members = ally_members + 1 WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$ally['id']]);
                    }
                    $subject = $accept ? 'vous a acceptee!' : 'vous a refuse!';
                    $reason = is_string($_POST['text'] ?? null) ? strip_tags($_POST['text']) : '';
                    Mailbox::send(
                        $show, $user['id'], time(), 2, $ally['ally_tag'], '[' . $ally['ally_name'] . '] ' . $subject,
                        "Hi!<br>L'Alliance <b>" . $ally['ally_name'] . '</b> ' . $subject . '<br>' . $reason
                    );
                    header('Location: index.php?page=alliance&mode=admin&edit=requests');
                    exit;
                }

        		$row = Template::get('alliance_admin_request_row');
        		$i = 0;
        		$parse = $lang;
        		$query = Database::query('SELECT id,username,ally_request_text,ally_register_time FROM {{table}} WHERE universe_id = {{universe}} AND ally_request=?', 'users', [$ally['id']]);
        		while ($r = $query->fetch(PDO::FETCH_BOTH)) {
        			// Collect the selected applicant's details.
        			if ($show !== 0 && $r['id'] == $show) {
        				$s['username'] = Html::escape($r['username']);
        				$s['ally_request_text'] = nl2br(htmlspecialchars($r['ally_request_text']));
        				$s['id'] = $r['id'];
        			}
        			// Application submission date.
        			$r['time'] = date("Y-m-d h:i:s", $r['ally_register_time']);
        			$r['username'] = Html::escape($r['username']);
        			$parse['list'] .= $MustacheEngine->render($row, $r);
        			$i++;
        		}
        		if ($parse['list'] == '') {
        			$parse['list'] = '<tr><th colspan=2>' . $lang['ally_no_applications'] . '</th></tr>';
        		}
        		// When displaying the selected application.
        		if ($show !== 0 && $parse['list'] != '') {
        			// Application details.
        			$s['Request_from'] = str_replace('%s', $s['username'], $lang['Request_from']);
        			// Application form.
        			$parse['request'] = $MustacheEngine->render(Template::get('alliance_admin_request_form'), $s + ['csrf_token' => Csrf::token()] + $lang);
        		} else {
        			$parse['request'] = '';
        		}

        		$parse['ally_tag'] = htmlspecialchars($ally['ally_tag']);
        		$parse['Back'] = $lang['Back'];

        		$parse['There_is_hanging_request'] = str_replace('%n', $i, $lang['There_is_hanging_request']);

        		$page = $MustacheEngine->render(Template::get('alliance_admin_request_table'), $parse);
        		Page::display($page, $lang['Check_the_requests']);
        	}

        	if ($mode == 'admin' && $edit == 'name') {
        		 // Change the alliance name.

        		// Check permissions.
        		if ($ally['ally_owner'] != $user['id'] && !$user_admin) {
        			Page::message($lang['Denied_access'], $lang['Members_list']);
        		}

        		$newName = self::allianceText($_POST['newname'] ?? null, self::NAME_LENGTH);
        		if ($newName !== '') {
        			// A new name was submitted.
        			$ally['ally_name'] = $newName;
        			Database::query('UPDATE {{table}} SET `ally_name` = ? WHERE universe_id = {{universe}} AND `id` = ?;', 'alliance', [$ally['ally_name'], $user['ally_id']]);
        			Database::query('UPDATE {{table}} SET `ally_name` = ? WHERE universe_id = {{universe}} AND `ally_id` = ?;', 'users', [$ally['ally_name'], $ally['id']]);
        		}

        		$parse['question']           = str_replace('%s', htmlspecialchars($ally['ally_name']), $lang['How_you_will_call_the_alliance_in_the_future']);
        		$parse['New_name']           = $lang['New_name'];
        		$parse['Change']             = $lang['Change'];
        		$parse['name']               = 'newname';
        		$parse['Return_to_overview'] = $lang['Return_to_overview'];
        		$page .= $MustacheEngine->render(Template::get('alliance_admin_rename'), $parse);
        		Page::display($page, $lang['Alliance_admin']);

        	}

        	if ($mode == 'admin' && $edit == 'tag') {
        		// Change the alliance tag.

        		// Check permissions.
        		if ($ally['ally_owner'] != $user['id'] && !$user_admin) {
        			Page::message($lang['Denied_access'], $lang['Members_list']);
        		}

        		$newTag = self::allianceText($_POST['newtag'] ?? null, self::TAG_LENGTH);
        		if ($newTag !== '' && $newTag !== $ally['ally_tag'] && self::tagTaken($newTag, (int) $ally['id'])) {
        			Page::message(str_replace('%s', htmlspecialchars($newTag), $lang['always_exist']), $lang['Alliance_admin']);
        		}
        		if ($newTag !== '') {
        			// A new tag was submitted.
        			$ally['ally_tag'] = $newTag;
        			Database::query('UPDATE {{table}} SET `ally_tag` = ? WHERE universe_id = {{universe}} AND `id` = ?;', 'alliance', [$ally['ally_tag'], $user['ally_id']]);
        		}

        		$parse['question']           = str_replace('%s', htmlspecialchars($ally['ally_tag']), $lang['How_you_will_call_the_alliance_in_the_future']);
        		$parse['New_name']           = $lang['New_name'];
        		$parse['Change']             = $lang['Change'];
        		$parse['name']               = 'newtag';
        		$parse['Return_to_overview'] = $lang['Return_to_overview'];
        		$page .= $MustacheEngine->render(Template::get('alliance_admin_rename'), $parse);
        		Page::display($page, $lang['Alliance_admin']);
        	}

        	if ($mode == 'admin' && $edit == 'exit') { // Disband the alliance.
        		// Load the alliance ranks.
        		// Check permissions.
        		if ($ally['ally_owner'] != $user['id'] && !$user_can_exit_alliance) {
        			Page::message($lang['Denied_access'], $lang['Members_list']);
        		}
        		/* Disbanding is confirmed by the POST form. */
        		if (!Request::isPost()) {
        			header('Location: index.php?page=alliance&mode=admin&edit=ally');
        			exit;
        		}
        		Database::transaction(static function () use ($ally): void {
        			Database::query('UPDATE {{table}} SET `ally_id` = 0, `ally_name` = \'\', `ally_rank_id` = 0 WHERE universe_id = {{universe}} AND `ally_id` = ?', 'users', [$ally['id']]);
        			Database::query('UPDATE {{table}} SET `ally_request` = 0, `ally_request_text` = \'\' WHERE universe_id = {{universe}} AND `ally_request` = ?', 'users', [$ally['id']]);
        			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = 2 AND `id_owner` = ?', 'statpoints', [$ally['id']]);
        			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$ally['id']]);
        		});
        		header('Location: index.php?page=alliance');
        		exit;
        	}
        	{
        	 // Default view. TODO: Review this branch.
        		// Alliance image.
        		// Temporary rank display.
        		if ($ally['ally_owner'] == $user['id']) {
        			$range = ($ally['ally_owner_range'] != '') ? $ally['ally_owner_range'] : $lang['Founder'];
        		} elseif ($user['ally_rank_id'] != 0 && isset($ally_ranks[$user['ally_rank_id']-1]['name'])) {
        			$range = $ally_ranks[$user['ally_rank_id']-1]['name'];
        		} else {
        			$range = $lang['member'];
        		}
        		// Member list link.
        		if ($user_can_watch_memberlist) {
        			$lang['members_list'] = " (<a href=\"index.php?page=alliance&mode=memberslist\">{$lang['Members_list']}</a>)";
        		} else {
        			$lang['members_list'] = '';
        		}
        		// Alliance administration link.
        		if ($user_admin) {
        			$lang['alliance_admin'] = " (<a href=\"index.php?page=alliance&mode=admin&edit=ally\">{$lang['Alliance_admin']}</a>)";
        		} else {
        			$lang['alliance_admin'] = '';
        		}
        		// Circular message link.
        		if ($user_can_send_mails) {
        			$lang['send_circular_mail'] = "<tr><th>{$lang['Circular_message']}</th><th><a href=\"index.php?page=alliance&mode=circular\">{$lang['Send_circular_mail']}</a></th></tr>";
        		} else {
        			$lang['send_circular_mail'] = '';
        		}
        		// Membership applications link.
        		$lang['requests'] = '';
        		$request_count = (int) $ally['request_count'];
        		if ($request_count != 0) {
        			if ($user_can_view_applications)
        				$lang['requests'] = "<tr><th>{$lang['Requests']}</th><th><a href=\"index.php?page=alliance&mode=admin&edit=requests\">{$request_count} {$lang['XRequests']}</a></th></tr>";
        		}
        		$lang['ally_owner'] = '';
        		if ($ally['ally_owner'] != $user['id']) {
        			$lang['ally_owner'] .= MessageBox::form($lang['Exit_of_this_alliance'], "", "index.php?page=alliance&mode=exit", $lang['Continue']);
        		}
        		// Alliance logo.
        		$imageUrl = UserText::url($ally['ally_image'] ?? '');
                $lang['ally_image'] = $imageUrl === '' ? '' : '<tr><th colspan="2"><img src="' . $imageUrl . '"></th></tr>';

        		$lang['range'] = Html::escape($range);
                $lang['ally_description'] = UserText::alliance($ally['ally_description'] ?? '');
                $lang['ally_text'] = UserText::alliance($ally['ally_text'] ?? '');
                $lang['ally_web'] = UserText::url($ally['ally_web'] ?? '');
                $lang['ally_tag'] = htmlspecialchars($ally['ally_tag']);
        		$lang['ally_members'] = $ally['ally_members'];
        		$lang['ally_name'] = htmlspecialchars($ally['ally_name']);

        		$page .= $MustacheEngine->render(Template::get('alliance_frontpage'), $lang);
        		Page::display($page, $lang['your_alliance']);
        	}
        }
        
    }

    /** Sizes of alliance.ally_name and alliance.ally_tag. */
    private const int NAME_LENGTH = 32;
    private const int TAG_LENGTH = 8;

    /** Alliance name or tag typed by a player, or '' when missing, not text or too long. */
    private static function allianceText(mixed $value, int $maxLength): string
    {
        if (!is_string($value)) {
            return '';
        }
        $text = trim(strip_tags($value));
        return mb_strlen($text, 'UTF-8') <= $maxLength ? $text : '';
    }

    /** Whether another alliance of the universe uses this tag. */
    private static function tagTaken(string $tag, int $exceptAlliance = 0): bool
    {
        return Database::fetchColumn(
            'SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND ally_tag = ? AND id <> ? LIMIT 1',
            'alliance', [$tag, $exceptAlliance]
        ) !== null;
    }
}
