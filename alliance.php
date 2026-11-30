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

define('INSTALL' , false);

$mode = $_GET['mode'] ?? null;
if (empty($mode))   { unset($mode); }
$a     = intval($_GET['a'] ?? 0);
if (empty($a))      { unset($a); }
$sort1 = intval($_GET['sort1'] ?? 0);
if (empty($sort1))  { unset($sort1); }
$sort2 = intval($_GET['sort2'] ?? 0);
if (empty($sort2))  { unset($sort2); }
$d = $_GET['d'] ?? null;
if ((!is_numeric($d)) || (empty($d) && $d != 0))
	unset($d);

$edit = $_GET['edit'] ?? null;

if (empty($edit))
	unset($edit);

$rank = intval($_GET['rank'] ?? 0);
if (empty($rank))
	unset($rank);

$kick = intval($_POST['kick'] ?? 0);
if (empty($kick))
	unset($kick);

$id = intval($_GET['id'] ?? 0);
if (empty($id))
	unset($id);

define('INSIDE' , true);
require_once dirname(__FILE__) .'/common.php';


if(empty($user['id'])){
echo '<script language="javascript">';
echo 'parent.location="../";';
echo '</script>';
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
        requireCsrfPost();
    }
}

$page = '';

includeLang('alliance');


/*
  Alianza consiste en tres partes.
  La primera es la comun. Es decir, no se necesita comprobar si se esta en una alianza o no.
  La segunda, es sin alianza. Eso implica las solicitudes.
  La ultima, seria cuando ya se esta dentro de una.
*/
// Initial request handling.

if ($mode === 'ainfo') {
	$a = intval($_GET['a'] ?? 0);
	$tag = $_GET['tag'] ?? '';
	// Guard against invalid input.
	// query
	$lang['Alliance_information'] = "Information Alliance";

	if (isset($_GET['tag'])) {
		$allyrow = Database::fetch('SELECT id, ally_name, ally_tag, ally_members, ally_image, ally_description, ally_web FROM {{table}} WHERE ally_tag=?', "alliance", [$tag]);
	} elseif (is_numeric($a) && $a != 0) {
		$allyrow = Database::fetch('SELECT id, ally_name, ally_tag, ally_members, ally_image, ally_description, ally_web FROM {{table}} WHERE id=?', "alliance", [$a]);
	} else {
      message("Cette alliance n'existe pas !", "Information Alliance (1)");
	}
	// Handle a missing alliance.
	if (!$allyrow) {
      message("Cette alliance n'existe pas !", "Information Alliance (1)");
	}
    extract($allyrow, EXTR_SKIP);
    $id = $allyrow['id'];
    $ally_image = escapeAllianceUrl($ally_image ?? '');
    $ally_web = escapeAllianceUrl($ally_web ?? '');
    $ally_description = renderAllianceText($ally_description ?? '');

	if ($ally_image !== "") {
		$ally_image = "<tr><th colspan=2><img src=\"{$ally_image}\"></td></tr>";
	}

	if ($ally_description != "") {
		$ally_description = "<tr><th colspan=2 height=100>{$ally_description}</th></tr>";
	} else
		$ally_description = "<tr><th colspan=2 height=100>Il n'y as aucune descriptions de cette alliance.</th></tr>";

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
	  <th><a href=\"alliance.php?mode=apply&amp;allyid=" . $id . "\">Cliquer ici pour ecrire votre candidature</a></th>

	</tr>";
	} else
		$lang['bewerbung'] = "Candidature";

	$page .= $MustacheEngine->render(gettemplate('alliance_ainfo'), $lang);
	display($page, str_replace('%s', $ally_name, $lang['Info_of_Alliance']));
}
// --[Alliance checks]-------------------------
if ($user['ally_id'] == 0) { // Sin alianza
	if ($mode == 'make' && $user['ally_request'] == 0) { // Make alliance
		/*
	  Aca se crean las alianzas...
	*/
		if ($yes == 1 && $_POST) {
			/*
		  Por el momento solo estoy improvisando, luego se perfeccionara el sistema :)
		  Creo que aqui se realiza una query para comprovar el nombre, y luego le pregunta si es el tag correcto...
		*/
			if (!$_POST['atag']) {
				message($lang['have_not_tag'], $lang['make_alliance']);
			}
			if (!$_POST['aname']) {
				message($lang['have_not_name'], $lang['make_alliance']);
			}

			$tagquery = Database::fetch('SELECT 1 FROM {{table}} WHERE ally_tag=?', 'alliance', [$_POST['atag']]);

			if ($tagquery) {
				message(str_replace('%s', htmlspecialchars($_POST['atag']), $lang['always_exist']), $lang['make_alliance']);
			}

			Database::query('INSERT INTO {{table}} SET
			`ally_name`=?,
			`ally_tag`=? ,
			`ally_owner`=?,
			`ally_owner_range`=\'Leader\',
			`ally_members`=\'1\',
			`ally_register_time`=?', "alliance", [$_POST['aname'], $_POST['atag'], $user['id'], time()]);

			$allyquery = Database::fetch('SELECT id, ally_name FROM {{table}} WHERE ally_tag=?', 'alliance', [$_POST['atag']]);

			Database::query('UPDATE {{table}} SET
			`ally_id`=?,
			`ally_name`=?,
			`ally_register_time`=?
			WHERE `id`=?', "users", [$allyquery['id'], $allyquery['ally_name'], (time()), $user['id']]);

			$page = MessageForm(str_replace('%s', htmlspecialchars($_POST['atag']), $lang['ally_maked']),

				str_replace('%s', htmlspecialchars($_POST['atag']), $lang['alliance_has_been_maked']) . "<br><br>", "", $lang['Ok']);
		} else {
			$page .= $MustacheEngine->render(gettemplate('alliance_make'), $lang);
		}

		display($page, $lang['make_alliance']);
	}

	if ($mode == 'search' && $user['ally_request'] == 0) { // search one

		$parse = $lang;
		$lang['searchtext'] = e($_POST['searchtext'] ?? '');
		$page = $MustacheEngine->render(gettemplate('alliance_searchform'), $lang);

		if ($_POST) { // esta parte es igual que el buscador de search.php...
			// searchtext
			$search = Database::query('SELECT id, ally_name, ally_tag, ally_members FROM {{table}} WHERE ally_name LIKE ? or ally_tag LIKE ? LIMIT 30', "alliance", [Database::containsPattern((string) ($_POST['searchtext'] ?? '')), Database::containsPattern((string) ($_POST['searchtext'] ?? ''))]);

			if ($search->rowCount() != 0) {
				$template = gettemplate('alliance_searchresult_row');

				while ($s = $search->fetch(PDO::FETCH_BOTH)) {
					$entry = array();
                    $entry['ally_tag'] = '[<a href="alliance.php?mode=apply&amp;allyid=' . (int) $s['id'] . '">' . htmlspecialchars($s['ally_tag']) . '</a>]';
					$entry['ally_name'] = htmlspecialchars($s['ally_name']);
					$entry['ally_members'] = $s['ally_members'];

					$parse['result'] .= $MustacheEngine->render($template, $entry);
				}

				$page .= $MustacheEngine->render(gettemplate('alliance_searchresult_table'), $parse);
			}
		}

		display($page, $lang['search_alliance']);
	}

	if ($mode == 'apply' && $user['ally_request'] == 0) { // solicitudes
		if (!is_numeric($_GET['allyid']) || !$_GET['allyid'] || $user['ally_request'] != 0 || $user['ally_id'] != 0) {
			message($lang['it_is_not_posible_to_apply'], $lang['it_is_not_posible_to_apply']);
		}
		// Fetch the alliance details.
		$allyrow = Database::fetch('SELECT ally_tag,ally_request FROM {{table}} WHERE id=?', "alliance", [(intval($_GET['allyid']))]);

		if (!$allyrow) {
			message($lang['it_is_not_posible_to_apply'], $lang['it_is_not_posible_to_apply']);
		}

		extract($allyrow);

		if ($_POST['further'] == $lang['Send']) { // esta parte es igual que el buscador de search.php...
			Database::query('UPDATE {{table}} SET `ally_request`=?, ally_request_text=?, ally_register_time=? WHERE `id`=?', "users", [(intval($allyid)), (strip_tags($_POST['text'])), (time()), $user['id']]);
			// Show the success message.
			message($lang['apply_registered'], $lang['your_apply']);
			// Show the failure message.
			// message($lang['apply_cantbeadded'], $lang['your_apply']);
		} else {
			$text_apply = ($ally_request) ? $ally_request : $lang['There_is_no_a_text_apply'];
		}

		$parse = $lang;
		$parse['allyid'] = intval($_GET['allyid']);
		$parse['chars_count'] = mb_strlen($text_apply, 'UTF-8');
		$parse['text_apply'] = $text_apply;
		$parse['Write_to_alliance'] = str_replace('%s', htmlspecialchars($ally_tag), $lang['Write_to_alliance']);

		$page = $MustacheEngine->render(gettemplate('alliance_applyform'), $parse);

		display($page, $lang['Write_to_alliance']);
	}

	if ($user['ally_request'] != 0) { // Esperando una respuesta
		// Look up the alliance tag.
		$allyquery = Database::fetch('SELECT ally_tag FROM {{table}} WHERE id=? ORDER BY `id`', "alliance", [(intval($user['ally_request']))]);

		extract($allyquery);
		if ($_POST['bcancel']) {
			Database::query('UPDATE {{table}} SET `ally_request`=0 WHERE `id`=?', "users", [$user['id']]);

			$lang['request_text'] = str_replace('%s', htmlspecialchars($ally_tag), $lang['Canceled_a_request_text']);
			$lang['button_text'] = $lang['Ok'];
			$page = $MustacheEngine->render(gettemplate('alliance_apply_waitform'), $lang);
		} else {
			$lang['request_text'] = str_replace('%s', htmlspecialchars($ally_tag), $lang['Waiting_a_request_text']);
			$lang['button_text'] = $lang['Delete_apply'];
			$page = $MustacheEngine->render(gettemplate('alliance_apply_waitform'), $lang);
		}

		display($page, "Deine Anfrage");
	} else { // Vista sin allianza
		/*
	  Vista normal de cuando no se tiene ni solicitud ni alianza
	*/
		$page .= $MustacheEngine->render(gettemplate('alliance_defaultmenu'), $lang);
		display($page, $lang['alliance']);
	}
}

//---------------------------------------------------------------------------------------------------------------------------------------------------
// Alliance member actions.
elseif ($user['ally_id'] != 0 && $user['ally_request'] == 0) { // Con alianza

	$ally = Database::fetch('SELECT * FROM {{table}} WHERE id=?', "alliance", [$user['ally_id']]);

	$ally_ranks = \Xmke\Xnova\Common\SerializedArray::decode($ally['ally_ranks'] ?? null);

	$allianceRanks = $ally_ranks;

	if ($allianceRanks[$user['ally_rank_id']-1]['onlinestatus'] == 1 || $ally['ally_owner'] == $user['id']) {
		$user_can_watch_memberlist_status = true;
	} else
		$user_can_watch_memberlist_status = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['memberlist'] == 1 || $ally['ally_owner'] == $user['id']) {
		$user_can_watch_memberlist = true;
	} else
		$user_can_watch_memberlist = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['mails'] == 1 || $ally['ally_owner'] == $user['id']) {
		$user_can_send_mails = true;
	} else
		$user_can_send_mails = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['kick'] == 1 || $ally['ally_owner'] == $user['id']) {
		$user_can_kick = true;
	} else
		$user_can_kick = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['rechtehand'] == 1 || $ally['ally_owner'] == $user['id'])
		$user_can_edit_rights = true;
	else
		$user_can_edit_rights = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['delete'] == 1 || $ally['ally_owner'] == $user['id'])
		$user_can_exit_alliance = true;
	else
		$user_can_exit_alliance = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['bewerbungen'] == 1 || $ally['ally_owner'] == $user['id'])
		$user_can_view_applications = true;
	else
		$user_can_view_applications = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['bewerbungenbearbeiten'] == 1 || $ally['ally_owner'] == $user['id'])
		$user_can_manage_applications = true;
	else
		$user_can_manage_applications = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['administrieren'] == 1 || $ally['ally_owner'] == $user['id'])
		$user_admin = true;
	else
		$user_admin = false;

	if ($allianceRanks[$user['ally_rank_id']-1]['onlinestatus'] == 1 || $ally['ally_owner'] == $user['id'])
		$user_onlinestatus = true;
	else
		$user_onlinestatus = false;

	if (!$ally) {
		Database::query('UPDATE {{table}} SET `ally_name`=\'\',`ally_id`=0 WHERE `id`=?', "users", [$user['id']]);
		message($lang['ally_notexist'], $lang['your_alliance'], 'alliance.php');
	}

	if ($mode == 'exit') {
		if ($ally['ally_owner'] == $user['id']) {
			message($lang['Owner_cant_go_out'], $lang['Alliance']);
		}
		// Leave the alliance.
		if ($yes == 1 && isPostRequest()) {
			Database::query('UPDATE {{table}} SET `ally_id`=0, `ally_name` = \'\' WHERE `id`=?', "users", [$user['id']]);
			$lang['Go_out_welldone'] = str_replace("%s", $ally_name, $lang['Go_out_welldone']);
			$page = MessageForm($lang['Go_out_welldone'], "<br>", $PHP_SELF, $lang['Ok']);
			// Remove the player's points from the alliance.
		} else {
			// Ask the player to confirm leaving.
			$lang['Want_go_out'] = str_replace("%s", $ally_name, $lang['Want_go_out']);
			$page = MessageForm($lang['Want_go_out'], "<br>", "?mode=exit&yes=1", "Oui");
		}
		display($page);
	}

	if ($mode == 'memberslist') { // Lista de miembros.
		/*
	  Lista de miembros.
	  Por lo que parece solo se hace una query fijandose los usuarios con el mismo ally_id.
	  seguido del query del planeta principal de cada uno para sacarle la posicion, pero
	  voy a ver si tambien agrego las cordenadas en el id user...
	*/
		// Load the alliance ranks.
		$allianceRanks = $ally_ranks;
		// $user_can_watch_memberlist
		// Check permissions.
		if ($ally['ally_owner'] != $user['id'] && !$user_can_watch_memberlist) {
			message($lang['Denied_access'], $lang['Members_list']);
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
             FROM {{table}}users AS u WHERE u.ally_id = ?{$sortSql}",
            '', [$user['ally_id']]
        );
		// Count the members.
		$i = 0;
		// Use the table row template.
		$template = gettemplate('alliance_memberslist_row');
		$page_list = '';
		while ($u = $listuser->fetch(PDO::FETCH_BOTH)) {


			$i++;
			$u['i'] = $i;

			if ($u["onlinetime"] + 60 * 10 >= time() && $user_can_watch_memberlist_status) {
				$u["onlinetime"] = "lime>{$lang['On']}<";
			} elseif ($u["onlinetime"] + 60 * 20 >= time() && $user_can_watch_memberlist_status) {
				$u["onlinetime"] = "yellow>{$lang['15_min']}<";
			} elseif ($user_can_watch_memberlist_status) {
				$u["onlinetime"] = "red>{$lang['Off']}<";
			} else $u["onlinetime"] = "orange>-<";
			// Rank name.
			if ($ally['ally_owner'] == $u['id']) {
				$u["ally_range"] = ($ally['ally_owner_range'] == '')?"Leader":$ally['ally_owner_range'];
			} elseif (isset($allianceRanks[$u['ally_rank_id']]['name'])) {
				$u["ally_range"] = $allianceRanks[$u['ally_rank_id']]['name'];
			} else {
				$u["ally_range"] = $lang['Novate'];
			}

			$u['points'] = "" . pretty_number($u['total_points'] ?? 0) . "";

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
			Database::query('UPDATE {{table}} SET `ally_members`=? WHERE `id`=?', 'alliance', [$i, $ally['id']]);
		}

		$parse = $lang;
		$parse['i'] = $i;
		$parse['s'] = $s;
		$parse['list'] = $page_list;

		$page .= $MustacheEngine->render(gettemplate('alliance_memberslist_table'), $parse);

		display($page, $lang['Members_list']);
	}

	if ($mode == 'circular') { // Correo circular
		/*
	  Mandar un correo circular.
	  creo que aqui tendria que ver yo como crear el sistema de mensajes...
	*/
		// Loop through the ranks.
		$allianceRanks = $ally_ranks;
		// Check permissions.
		if ($ally['ally_owner'] != $user['id'] && !$user_can_send_mails) {
			message($lang['Denied_access'], $lang['Send_circular_mail']);
		}

		if ($sendmail == 1) {
			$_POST['r'] = intval($_POST['r']);
			$_POST['text'] = strip_tags($_POST['text']);

			if ($_POST['r'] == 0) {
				$sq = Database::query('SELECT id,username FROM {{table}} WHERE ally_id=?', "users", [$user['ally_id']]);
			} else {
				$sq = Database::query('SELECT id,username FROM {{table}} WHERE ally_id=? AND ally_rank_id=?', "users", [$user['ally_id'], $_POST['r']]);
			}
			// Loop through the recipients.
			$list = '';
			while ($u = $sq->fetch(PDO::FETCH_BOTH)) {
				Database::query('INSERT INTO {{table}} SET
				`message_owner`=?,
				`message_sender`=? ,
				`message_time`=?,
				`message_type`=\'2\',
				`message_from`=?,
				`message_subject`=?,
				`message_text`=?
				', "messages", [$u['id'], $user['id'], (time()), $ally['ally_tag'], $user['username'], $_POST['text']]);
				$list .= "<br>" . e($u['username']) . " ";
			}

			Database::query('UPDATE {{table}} SET `new_message`=new_message+1 WHERE ally_id=? AND ally_rank_id=?', "users", [$user['ally_id'], $_POST['r']]);
			Database::query('UPDATE {{table}} SET `mnl_alliance`=mnl_alliance+1 WHERE ally_id=? AND ally_rank_id=?', "users", [$user['ally_id'], $_POST['r']]);
			/*
		  Aca un mensajito diciendo que a quien se mando.
		*/
			$page = MessageForm($lang['Circular_sended'], "Les membres suivants ont reçu un message:" . $list, "alliance.php", $lang['Ok'], true);
			display($page, $lang['Send_circular_mail']);
		}

		$lang['r_list'] = "<option value=\"0\">{$lang['All_players']}</option>";
		if ($allianceRanks) {
			foreach($allianceRanks as $id => $array) {
				$lang['r_list'] .= "<option value=\"" . ($id + 1) . "\">" . e($array['name']) . "</option>";
			}
		}

		$page .= $MustacheEngine->render(gettemplate('alliance_circular'), $lang);

		display($page, $lang['Send_circular_mail']);
	}

	if ($mode == 'admin' && $edit == 'rights') { // Manage alliance rank permissions.
		$allianceRanks = $ally_ranks;

		if ($ally['ally_owner'] != $user['id'] && !$user_can_edit_rights) {
			message($lang['Denied_access'], $lang['Members_list']);
		} elseif (!empty($_POST['newrangname'])) {
			$name = strip_tags($_POST['newrangname']);

			$allianceRanks[] = array('name' => $name,
				'mails' => 0,
				'delete' => 0,
				'kick' => 0,
				'bewerbungen' => 0,
				'administrieren' => 0,
				'bewerbungenbearbeiten' => 0,
				'memberlist' => 0,
				'onlinestatus' => 0,
				'rechtehand' => 0
				);

			$ranks = serialize($allianceRanks);

			Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE `id`=?', "alliance", [$ranks, $ally['id']]);

			$goto = $_SERVER['PHP_SELF'] . "?" . $_SERVER['QUERY_STRING'];

			header("Location: " . $goto);
			exit();
		} elseif ($_POST['id'] != '' && is_array($_POST['id'])) {
			$ally_ranks_new = array();

			foreach ($_POST['id'] as $id) {
				$name = $allianceRanks[$id]['name'];

				$ally_ranks_new[$id]['name'] = $name;

				if (isset($_POST['u' . $id . 'r0'])) {
					$ally_ranks_new[$id]['delete'] = 1;
				} else {
					$ally_ranks_new[$id]['delete'] = 0;
				}

				if (isset($_POST['u' . $id . 'r1']) && $ally['ally_owner'] == $user['id']) {
					$ally_ranks_new[$id]['kick'] = 1;
				} else {
					$ally_ranks_new[$id]['kick'] = 0;
				}

				if (isset($_POST['u' . $id . 'r2'])) {
					$ally_ranks_new[$id]['bewerbungen'] = 1;
				} else {
					$ally_ranks_new[$id]['bewerbungen'] = 0;
				}

				if (isset($_POST['u' . $id . 'r3'])) {
					$ally_ranks_new[$id]['memberlist'] = 1;
				} else {
					$ally_ranks_new[$id]['memberlist'] = 0;
				}

				if (isset($_POST['u' . $id . 'r4'])) {
					$ally_ranks_new[$id]['bewerbungenbearbeiten'] = 1;
				} else {
					$ally_ranks_new[$id]['bewerbungenbearbeiten'] = 0;
				}

				if (isset($_POST['u' . $id . 'r5'])) {
					$ally_ranks_new[$id]['administrieren'] = 1;
				} else {
					$ally_ranks_new[$id]['administrieren'] = 0;
				}

				if (isset($_POST['u' . $id . 'r6'])) {
					$ally_ranks_new[$id]['onlinestatus'] = 1;
				} else {
					$ally_ranks_new[$id]['onlinestatus'] = 0;
				}

				if (isset($_POST['u' . $id . 'r7'])) {
					$ally_ranks_new[$id]['mails'] = 1;
				} else {
					$ally_ranks_new[$id]['mails'] = 0;
				}

				if (isset($_POST['u' . $id . 'r8'])) {
					$ally_ranks_new[$id]['rechtehand'] = 1;
				} else {
					$ally_ranks_new[$id]['rechtehand'] = 0;
				}
			}

			$ranks = serialize($ally_ranks_new);

			Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE `id`=?', "alliance", [$ranks, $ally['id']]);

			$goto = $_SERVER['PHP_SELF'] . "?" . $_SERVER['QUERY_STRING'];

			header("Location: " . $goto);
			exit();
		}
		// Delete an entry.
		elseif (isset($d) && isset($ally_ranks[$d])) {
			requireCsrfToken();
			unset($ally_ranks[$d]);
			$ally['ally_rank'] = serialize($ally_ranks);

			Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE `id`=?', "alliance", [$ally['ally_rank'], $ally['id']]);
		}

		if (empty($ally_ranks)) { // si no hay rangos
			$list = "<th>{$lang['There_is_not_range']}</th>";
		} else { // Si hay rangos
			// Load the table template.
			$list = $MustacheEngine->render(gettemplate('alliance_admin_laws_head'), $lang);
			$template = gettemplate('alliance_admin_laws_row');
			// Build the rank list.
			$i = 0;

			foreach($ally_ranks as $a => $b) {
				if ($ally['ally_owner'] == $user['id']) {
					// $i++;u2r5
					$lang['id'] = $a;
					$lang['delete'] = "<a href=\"alliance.php?mode=admin&amp;edit=rights&amp;d={$a}&amp;" . csrfQuery() . "\"><img src=\"./skins/epicblue/pic/abort.gif\" alt=\"{$lang['Delete_range']}\" border=0></a>";
					$lang['r0'] = $b['name'];
					$lang['a'] = $a;
					$lang['r1'] = "<input type=checkbox name=\"u{$a}r0\"" . (($b['delete'] == 1)?' checked="checked"':'') . ">"; //{$b[1]}
					$lang['r2'] = "<input type=checkbox name=\"u{$a}r1\"" . (($b['kick'] == 1)?' checked="checked"':'') . ">";
					$lang['r3'] = "<input type=checkbox name=\"u{$a}r2\"" . (($b['bewerbungen'] == 1)?' checked="checked"':'') . ">";
					$lang['r4'] = "<input type=checkbox name=\"u{$a}r3\"" . (($b['memberlist'] == 1)?' checked="checked"':'') . ">";
					$lang['r5'] = "<input type=checkbox name=\"u{$a}r4\"" . (($b['bewerbungenbearbeiten'] == 1)?' checked="checked"':'') . ">";
					$lang['r6'] = "<input type=checkbox name=\"u{$a}r5\"" . (($b['administrieren'] == 1)?' checked="checked"':'') . ">";
					$lang['r7'] = "<input type=checkbox name=\"u{$a}r6\"" . (($b['onlinestatus'] == 1)?' checked="checked"':'') . ">";
					$lang['r8'] = "<input type=checkbox name=\"u{$a}r7\"" . (($b['mails'] == 1)?' checked="checked"':'') . ">";
					$lang['r9'] = "<input type=checkbox name=\"u{$a}r8\"" . (($b['rechtehand'] == 1)?' checked="checked"':'') . ">";

					$list .= $MustacheEngine->render($template, $lang);
				} else {
					$lang['id'] = $a;
					$lang['r0'] = $b['name'];
					$lang['delete'] = "<a href=\"alliance.php?mode=admin&amp;edit=rights&amp;d={$a}&amp;" . csrfQuery() . "\"><img src=\"./skins/epicblue/pic/abort.gif\" alt=\"{$lang['Delete_range']}\" border=0></a>";
					$lang['a'] = $a;
					$lang['r1'] = "<b>-</b>";
					$lang['r2'] = "<input type=checkbox name=\"u{$a}r1\"" . (($b['kick'] == 1)?' checked="checked"':'') . ">";
					$lang['r3'] = "<input type=checkbox name=\"u{$a}r2\"" . (($b['bewerbungen'] == 1)?' checked="checked"':'') . ">";
					$lang['r4'] = "<input type=checkbox name=\"u{$a}r3\"" . (($b['memberlist'] == 1)?' checked="checked"':'') . ">";
					$lang['r5'] = "<input type=checkbox name=\"u{$a}r4\"" . (($b['bewerbungenbearbeiten'] == 1)?' checked="checked"':'') . ">";
					$lang['r6'] = "<input type=checkbox name=\"u{$a}r5\"" . (($b['administrieren'] == 1)?' checked="checked"':'') . ">";
					$lang['r7'] = "<input type=checkbox name=\"u{$a}r6\"" . (($b['onlinestatus'] == 1)?' checked="checked"':'') . ">";
					$lang['r8'] = "<input type=checkbox name=\"u{$a}r7\"" . (($b['mails'] == 1)?' checked="checked"':'') . ">";
					$lang['r9'] = "<input type=checkbox name=\"u{$a}r8\"" . (($b['rechtehand'] == 1)?' checked="checked"':'') . ">";

					$list .= $MustacheEngine->render($template, $lang);
				}
			}

			if (count($ally_ranks) != 0) {
				$list .= $MustacheEngine->render(gettemplate('alliance_admin_laws_feet'), $lang);
			}
		}

		$lang['list'] = $list;
		$page .= $MustacheEngine->render(gettemplate('alliance_admin_laws'), $lang);

		display($page, $lang['Law_settings']);
	}

	if ($mode == 'admin' && $edit == 'ally') {
        if (!$user_admin) {
            http_response_code(403);
            message($lang['Denied_access'], $lang['Alliance_admin']);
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
            message("Aller à \"Candidature\" et sur une option dans le formulaire!", "Erreur");
				exit;
			}

			Database::query('UPDATE {{table}} SET
			`ally_owner_range`=?,
			`ally_image`=?,
			`ally_web`=?,
			`ally_request_notallow`=?
			WHERE `id`=?', "alliance", [$ally['ally_owner_range'], $ally['ally_image'], $ally['ally_web'], $ally['ally_request_notallow'], $ally['id']]);
		} elseif ($_POST['t']) {
			if ($t == 3) {
				$ally['ally_request'] = strip_tags($_POST['text']);

				Database::query('UPDATE {{table}} SET
				`ally_request`=?
				WHERE `id`=?', "alliance", [$ally['ally_request'], $ally['id']]);
			} elseif ($t == 2) {
				$ally['ally_text'] = strip_tags($_POST['text']);
				Database::query('UPDATE {{table}} SET
				`ally_text`=?
				WHERE `id`=?', "alliance", [$ally['ally_text'], $ally['id']]);
			} else {
				$ally['ally_description'] = strip_tags($_POST['text']);

				Database::query('UPDATE {{table}} SET
				`ally_description`=?
				WHERE `id`=?', "alliance", [$ally['ally_description'], $ally['id']]);
			}
		}
		/*
	  Depende del $t, muestra el formulario para cada tipo de texto.
	*/
		if ($t == 3) {
			$lang['request_type'] = $lang['Show_of_request_text'];
		} elseif ($t == 2) {
			$lang['request_type'] = $lang['Internal_text_of_alliance'];
		} else {
			$lang['request_type'] = $lang['Public_text_of_alliance'];
		}

		if ($t == 2) {
			$lang['text'] = htmlspecialchars($ally['ally_text'] ?? '');
			$lang['Texts'] = "Interner Text";
			$lang['Show_of_request_text'] = "Internet Allianz Text";
		} else {
			$lang['text'] = htmlspecialchars($ally['ally_description'] ?? '');
		}

		if ($t == 3) {
		}
		$lang['t'] = $t;

		$lang['ally_web'] = escapeAllianceUrl($ally['ally_web'] ?? '');
		$lang['ally_image'] = escapeAllianceUrl($ally['ally_image'] ?? '');
		$lang['ally_request_notallow_0'] = (($ally['ally_request_notallow'] == 1) ? ' SELECTED' : '');
		$lang['ally_request_notallow_1'] = (($ally['ally_request_notallow'] == 0) ? ' SELECTED' : '');
		$lang['csrf_token'] = csrfToken();
        $lang['ally_owner_range'] = htmlspecialchars($ally['ally_owner_range'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
		$lang['Transfer_alliance'] = MessageForm("Abandonner / Transf&eacute;rer L'alliance", "", "?mode=admin&edit=give", $lang['Continue']);
		$lang['Disolve_alliance'] = MessageForm("Dissoudre L'alliance", "", "?mode=admin&edit=exit", $lang['Continue']);

		$page .= $MustacheEngine->render(gettemplate('alliance_admin'), $lang);
		display($page, $lang['Alliance_admin']);
	}

    if ($mode == 'admin' && $edit == 'give') {
        if ($ally['ally_owner'] != $user['id']) {
            http_response_code(403);
            message($lang['Denied_access'], $lang['Alliance_admin']);
        }
        if (isset($_POST['id'])) {
            $successor = filter_var($_POST['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $transfer = Database::query(
                'UPDATE {{table}}alliance AS a JOIN {{table}}users AS u ON u.ally_id = a.id
                 SET a.ally_owner = u.id WHERE a.id = ? AND a.ally_owner = ? AND u.id = ? AND u.ally_request = 0',
                '', [$ally['id'], $user['id'], $successor ?: 0]
            );
            if ($transfer->rowCount() === 0) {
                http_response_code(403);
                message($lang['Denied_access'], $lang['Alliance_admin']);
            }
            header('Location: alliance.php');
            exit;
        }
        $selection = Database::query('SELECT id, username FROM {{table}} WHERE ally_id = ? AND ally_request = 0 AND id <> ?', 'users', [$ally['id'], $user['id']]);
        $select = '';
        while ($member = $selection->fetch(PDO::FETCH_ASSOC)) {
            $select .= '<option value="' . (int) $member['id'] . '">' . htmlspecialchars($member['username']) . '</option>';
        }
        $page .= '<form method="post" action="alliance.php?mode=admin&amp;edit=give">'
            . '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">'
            . '<select name="id">' . $select . '</select><button type="submit">Donner</button></form>';
        display($page, $lang['Alliance_admin']);
    }

	if ($mode == 'admin' && $edit == 'members') { // Manage alliance members.
		/*
	  En la administrar a los miembros se pueden establecer los rangos
	  para dar los diferentes derechos "Leyes"
	*/
		// Check permissions.
		if ($ally['ally_owner'] != $user['id'] && !$user_can_kick) {
			message($lang['Denied_access'], $lang['Members_list']);
		}

		/*
	  Kickear usuarios requiere el permiso numero 1
	*/
        if (isset($kick)) {
            Database::query(
                "UPDATE {{table}} SET ally_id = 0, ally_name = '', ally_rank_id = 0
                 WHERE id = ? AND ally_id = ? AND id <> ?",
                'users', [$kick, $ally['id'], $ally['ally_owner']]
            );
        } elseif (isset($_POST['newrang'])) {
            $rank = filter_var($_POST['newrang'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($ally['ally_owner'] != $user['id'] || $rank === false || ($rank !== 0 && !isset($ally_ranks[$rank - 1]))) {
                http_response_code(403);
                message($lang['Denied_access'], $lang['Members_list']);
            }
            Database::query(
                'UPDATE {{table}} SET ally_rank_id = ? WHERE id = ? AND ally_id = ? AND id <> ?',
                'users', [$rank, $id, $ally['id'], $ally['ally_owner']]
            );
        }
		// Load the row templates.
		$template = gettemplate('alliance_admin_members_row');
		$f_template = gettemplate('alliance_admin_members_function');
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
             FROM {{table}}users AS u WHERE u.ally_id = ?{$sortSql}",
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
			$u['points'] = "" . pretty_number($u['total_points'] ?? 0) . "";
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

			/*
		  Aca viene la parte jodida...
		*/
			if ($ally['ally_owner'] == $u['id'] || $rank == $u['id']) {
				$u["functions"] = '';
			} elseif ($ally_ranks[$user['ally_rank_id']-1][5] == 1 || $ally['ally_owner'] == $user['id']) {
				$f['Expel_user'] = $lang['Expel_user'];
				$f['Set_range'] = $lang['Set_range'];
				$f['You_are_sure_want_kick_to'] = str_replace("%s", e($u['username']), $lang['You_are_sure_want_kick_to']);
				$f['id'] = $u['id'];
                $f['csrf_token'] = csrfToken();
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
					$r['options'] .= ">" . e($b['name']) . "</option>";
				}
				$r['id'] = $u['id'];
				$r['Save'] = $lang['Save'];
				$page_list .= $MustacheEngine->render(gettemplate('alliance_admin_members_row_edit'), $r + ['csrf_token' => csrfToken()]);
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
			Database::query('UPDATE {{table}} SET `ally_members`=? WHERE `id`=?', 'alliance', [$i, $ally['id']]);
		}

		$lang['memberslist'] = $page_list;
		$lang['s'] = $s;
		$page .= $MustacheEngine->render(gettemplate('alliance_admin_members_table'), $lang);

		display($page, $lang['Members_administrate']);
		// Action 9 changes the alliance tag.
		// Action 10 changes the alliance name.
	}


	if ($mode == 'admin' && $edit == 'requests') { // Manage membership applications.
		if ($ally['ally_owner'] != $user['id'] && !$user_can_manage_applications) {
			message($lang['Denied_access'], $lang['Check_the_requests']);
		}

        $action = $_POST['action'] ?? '';
        if ($action === 'Accepter' || $action === 'Refuser') {
            $accept = $action === 'Accepter';
            $application = Database::query(
                "UPDATE {{table}} SET ally_name = ?, ally_id = ?, ally_rank_id = 0, ally_request = 0, ally_request_text = ''
                 WHERE id = ? AND ally_request = ? AND ally_id = 0",
                'users', [$accept ? $ally['ally_name'] : '', $accept ? $ally['id'] : 0, $show, $ally['id']]
            );
            if ($application->rowCount() !== 1) {
                http_response_code(403);
                message($lang['Denied_access'], $lang['Check_the_requests']);
            }
            if ($accept) {
                Database::query('UPDATE {{table}} SET ally_members = ally_members + 1 WHERE id = ?', 'alliance', [$ally['id']]);
            }
            $subject = $accept ? 'vous a acceptee!' : 'vous a refuse!';
            $reason = is_string($_POST['text'] ?? null) ? strip_tags($_POST['text']) : '';
            SendSimpleMessage(
                $show, $user['id'], time(), 2, $ally['ally_tag'], '[' . $ally['ally_name'] . '] ' . $subject,
                "Hi!<br>L'Alliance <b>" . $ally['ally_name'] . '</b> ' . $subject . '<br>' . $reason
            );
            header('Location: alliance.php?mode=admin&edit=requests');
            exit;
        }

		$row = gettemplate('alliance_admin_request_row');
		$i = 0;
		$parse = $lang;
		$query = Database::query('SELECT id,username,ally_request_text,ally_register_time FROM {{table}} WHERE ally_request=?', 'users', [$ally['id']]);
		while ($r = $query->fetch(PDO::FETCH_BOTH)) {
			// Collect the selected applicant's details.
			if (isset($show) && $r['id'] == $show) {
				$s['username'] = e($r['username']);
				$s['ally_request_text'] = nl2br(htmlspecialchars($r['ally_request_text']));
				$s['id'] = $r['id'];
			}
			// Application submission date.
			$r['time'] = date("Y-m-d h:i:s", $r['ally_register_time']);
			$parse['list'] .= $MustacheEngine->render($row, $r);
			$i++;
		}
		if ($parse['list'] == '') {
			$parse['list'] = '<tr><th colspan=2>Il ne reste plus aucune candidature</th></tr>';
		}
		// When displaying the selected application.
		if (isset($show) && $show != 0 && $parse['list'] != '') {
			// Application details.
			$s['Request_from'] = str_replace('%s', $s['username'], $lang['Request_from']);
			// Application form.
			$parse['request'] = $MustacheEngine->render(gettemplate('alliance_admin_request_form'), $s + ['csrf_token' => csrfToken()] + $lang);
		} else {
			$parse['request'] = '';
		}

		$parse['ally_tag'] = htmlspecialchars($ally['ally_tag']);
		$parse['Back'] = $lang['Back'];

		$parse['There_is_hanging_request'] = str_replace('%n', $i, $lang['There_is_hanging_request']);
		// $parse['list'] = $lang['Return_to_overview'];
		$page = $MustacheEngine->render(gettemplate('alliance_admin_request_table'), $parse);
		display($page, $lang['Check_the_requests']);
	}

	if ($mode == 'admin' && $edit == 'name') {
		 // Change the alliance name.

		// Check permissions.
		if ($ally['ally_owner'] != $user['id'] && !$user_admin) {
			message($lang['Denied_access'], $lang['Members_list']);
		}

		if ($_POST['newname']) {
			// A new name was submitted.
			$ally['ally_name'] = strip_tags($_POST['newname']);
			Database::query('UPDATE {{table}} SET `ally_name` = ? WHERE `id` = ?;', 'alliance', [$ally['ally_name'], $user['ally_id']]);
			Database::query('UPDATE {{table}} SET `ally_name` = ? WHERE `ally_id` = ?;', 'users', [$ally['ally_name'], $ally['id']]);
		}

		$parse['question']           = str_replace('%s', htmlspecialchars($ally['ally_name']), $lang['How_you_will_call_the_alliance_in_the_future']);
		$parse['New_name']           = $lang['New_name'];
		$parse['Change']             = $lang['Change'];
		$parse['name']               = 'newname';
		$parse['Return_to_overview'] = $lang['Return_to_overview'];
		$page .= $MustacheEngine->render(gettemplate('alliance_admin_rename'), $parse);
		display($page, $lang['Alliance_admin']);

	}

	if ($mode == 'admin' && $edit == 'tag') {
		// Change the alliance tag.

		// Check permissions.
		if ($ally['ally_owner'] != $user['id'] && !$user_admin) {
			message($lang['Denied_access'], $lang['Members_list']);
		}

		if ($_POST['newtag']) {
			// A new tag was submitted.
			$ally['ally_tag'] = strip_tags($_POST['newtag']);
			Database::query('UPDATE {{table}} SET `ally_tag` = ? WHERE `id` = ?;', 'alliance', [$ally['ally_tag'], $user['ally_id']]);
		}

		$parse['question']           = str_replace('%s', htmlspecialchars($ally['ally_tag']), $lang['How_you_will_call_the_alliance_in_the_future']);
		$parse['New_name']           = $lang['New_name'];
		$parse['Change']             = $lang['Change'];
		$parse['name']               = 'newtag';
		$parse['Return_to_overview'] = $lang['Return_to_overview'];
		$page .= $MustacheEngine->render(gettemplate('alliance_admin_rename'), $parse);
		display($page, $lang['Alliance_admin']);
	}

	if ($mode == 'admin' && $edit == 'exit') { // Disband the alliance.
		// Load the alliance ranks.
		// Check permissions.
		if ($ally['ally_owner'] != $user['id'] && !$user_can_exit_alliance) {
			message($lang['Denied_access'], $lang['Members_list']);
		}
		/*
	  Si bien, se tendria que confirmar, no tengo animos para hacerlo mas detallado...
	  sorry :(
	*/
		if (!isPostRequest()) {
			header('Location: alliance.php?mode=admin&edit=ally');
			exit;
		}
		Database::transaction(static function () use ($ally): void {
			Database::query('UPDATE {{table}} SET `ally_id` = 0, `ally_name` = \'\', `ally_rank_id` = 0 WHERE `ally_id` = ?', 'users', [$ally['id']]);
			Database::query('UPDATE {{table}} SET `ally_request` = 0, `ally_request_text` = \'\' WHERE `ally_request` = ?', 'users', [$ally['id']]);
			Database::query('DELETE FROM {{table}} WHERE `stat_type` = 2 AND `id_owner` = ?', 'statpoints', [$ally['id']]);
			Database::query('DELETE FROM {{table}} WHERE id = ?', 'alliance', [$ally['id']]);
		});
		header('Location: alliance.php');
		exit;
	}
	{
	 // Default view. TODO: Review this branch.
		// Alliance image.
		if ($ally['ally_ranks'] != '') {
			$allyImage = escapeAllianceUrl((string) $ally['ally_image']);
		$ally['ally_ranks'] = $allyImage === '' ? '' : "<tr><td colspan=2><img src=\"{$allyImage}\"></td></tr>";
		}
		// Temporary rank display.
		if ($ally['ally_owner'] == $user['id']) {
			$range = ($ally['ally_owner_range'] != '')?$lang['Founder']:$ally['ally_owner_range'];
		} elseif ($user['ally_rank_id'] != 0 && isset($ally_ranks[$user['ally_rank_id']-1]['name'])) {
			$range = $ally_ranks[$user['ally_rank_id']-1]['name'];
		} else {
			$range = $lang['member'];
		}
		// Member list link.
		if ($ally['ally_owner'] == $user['id'] || $ally_ranks[$user['ally_rank_id']-1]['memberlist'] != 0) {
			$lang['members_list'] = " (<a href=\"?mode=memberslist\">{$lang['Members_list']}</a>)";
		} else {
			$lang['members_list'] = '';
		}
		// Alliance administration link.
		if ($ally['ally_owner'] == $user['id'] || $ally_ranks[$user['ally_rank_id']-1]['administrieren'] != 0) {
			$lang['alliance_admin'] = " (<a href=\"?mode=admin&edit=ally\">{$lang['Alliance_admin']}</a>)";
		} else {
			$lang['alliance_admin'] = '';
		}
		// Circular message link.
		if ($ally['ally_owner'] == $user['id'] || $ally_ranks[$user['ally_rank_id']-1]['mails'] != 0) {
			$lang['send_circular_mail'] = "<tr><th>{$lang['Circular_message']}</th><th><a href=\"?mode=circular\">{$lang['Send_circular_mail']}</a></th></tr>";
		} else {
			$lang['send_circular_mail'] = '';
		}
		// Membership applications link.
		$lang['requests'] = '';
		$request = Database::query('SELECT id FROM {{table}} WHERE ally_request=?', 'users', [$ally['id']]);
		$request_count = $request->rowCount();
		if ($request_count != 0) {
			if ($ally['ally_owner'] == $user['id'] || $ally_ranks[$user['ally_rank_id']-1]['bewerbungen'] != 0)
				$lang['requests'] = "<tr><th>{$lang['Requests']}</th><th><a href=\"alliance.php?mode=admin&edit=requests\">{$request_count} {$lang['XRequests']}</a></th></tr>";
		}
		if ($ally['ally_owner'] != $user['id']) {
			$lang['ally_owner'] .= MessageForm($lang['Exit_of_this_alliance'], "", "?mode=exit", $lang['Continue']);
		} else {
			$lang['ally_owner'] .= '';
		}
		// Alliance logo.
		$imageUrl = escapeAllianceUrl($ally['ally_image'] ?? '');
        $lang['ally_image'] = $imageUrl === '' ? '' : '<tr><th colspan="2"><img src="' . $imageUrl . '"></th></tr>';
		// $ally_image =
		$lang['range'] = $range;
        $lang['ally_description'] = renderAllianceText($ally['ally_description'] ?? '');
        $lang['ally_text'] = renderAllianceText($ally['ally_text'] ?? '');
        $lang['ally_web'] = escapeAllianceUrl($ally['ally_web'] ?? '');
        $lang['ally_tag'] = htmlspecialchars($ally['ally_tag']);
		$lang['ally_members'] = $ally['ally_members'];
		$lang['ally_name'] = htmlspecialchars($ally['ally_name']);

		$page .= $MustacheEngine->render(gettemplate('alliance_frontpage'), $lang);
		display($page, $lang['your_alliance']);
	}
}
