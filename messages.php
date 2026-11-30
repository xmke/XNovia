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

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';
include(ROOT_PATH . 'includes/functions/BBcodeFunction.php');

if(!isset($user['authlevel'])) {
    header("Location: login.php");
}

includeLang('messages');


$OwnerID       = isset($_GET['id'])            ? $_GET['id']              : '';
$MessCategory  = isset($_GET['messcat'])       ? $_GET['messcat']         : '';
$MessPageMode  = isset($_GET['mode'])          ?  (string)$_GET['mode']   : '';
$DeleteWhat  = isset($_GET['deletemessages'])  ?  $_GET['deletemessages'] : '';
if ($DeleteWhat != '') {
	$MessPageMode = "delete";
}

$MessageType   = array (100, 0, 1, 2, 3, 4, 5, 15, 99, 97 );
$TitleColor    = array (0 => '#FFFF00', 1 => '#FF6699', 2 => '#FF3300', 3 => '#FF9900', 4 => '#773399', 5 => '#009933', 15 => '#030070', 99 => '#007070', 100 => '#ABABAB', 97 => '#666666');
$BackGndColor  = array (0 => '#663366', 1 => '#336666', 2 => '#000099', 3 => '#666666', 4 => '#999999', 5 => '#999999', 15 => '#999999', 99 => '#999999', 100 => '#999999', 97 => '#999999');

foreach($MessageType as $MessType){
	$WaitingMess[$MessType] = $user[$messfields[$MessType]];
	$TotalMess[$MessType] = 0;
}


if ($MessPageMode !== 'write') {
    $counts = Database::query(
        'SELECT message_type, COUNT(*) AS total FROM {{table}} WHERE message_owner = ? GROUP BY message_type',
        'messages', [$user['id']]
    );
    while ($row = $counts->fetch(PDO::FETCH_ASSOC)) {
        $type = $row['message_type'];
        $TotalMess[$type] = ($TotalMess[$type] ?? 0) + (int) $row['total'];
        $TotalMess[100] += (int) $row['total'];
    }
}

	switch ($MessPageMode) {
		case 'write':
			// -------------------------------------------------------------------------------------------------------
			// Envoi d'un messages
			if ( !is_numeric( $OwnerID ) ) {
				message ($lang['mess_no_ownerid'], $lang['mess_error']);
			}

            $OwnerRecord = Database::fetch(
                'SELECT u.username, g.id_planet, g.galaxy, g.system, g.planet
                 FROM {{table}}users AS u
                 LEFT JOIN {{table}}galaxy AS g ON g.id_planet = u.id_planet
                 WHERE u.id = ? LIMIT 1',
                '', [(int) $OwnerID]
            );
            if ($OwnerRecord === null) {
                message($lang['mess_no_owner'], $lang['mess_error']);
            }
            if ($OwnerRecord['id_planet'] === null) {
                message($lang['mess_no_ownerpl'], $lang['mess_error']);
            }

			$parse["error_label"] = "";
			$messageSent = false;
			$error = 0;
			if ($_POST) {
				if (!$_POST["subject"]) {
					$error++;
					$parse["error_label"] = $lang['mess_no_subject'];
				}
				if (!$_POST["text"]) {
					$error++;
					$parse["error_label"] = $lang['mess_no_text'];
				}
				if ($error == 0) {
					$_POST['text'] = str_replace("'", '&#39;', $_POST['text']);
//					$_POST['text'] = str_replace('\r\n', '<br />', $_POST['text']);

					$Owner   = $OwnerID;
					$Sender  = $user['id'];
					$From    = $user['username'] ." [".$user['galaxy'].":".$user['system'].":".$user['planet']."]";
					$Subject = $_POST['subject'];
					
					$Message = trim ( nl2br ( strip_tags ( $_POST['text'], '<br>' ) ) ); 
					
					SendSimpleMessage ( $Owner, $Sender, '', 1, $From, $Subject, $Message);
					$messageSent = true;
						
				}
			}
			$parse["message_sent"] = $messageSent;
			$parse['message_sent_label']  = $lang['mess_sended'];
			$parse['error_occured'] = $error > 0;
			$parse['Send_message']  = $lang['mess_pagetitle'];
			$parse['Recipient']     = $lang['mess_recipient'];
			$parse['Subject']       = $lang['mess_subject'];
			$parse['Message']       = $lang['mess_message'];
			$parse['characters']    = $lang['mess_characters'];
			$parse['Envoyer']       = $lang['mess_envoyer'];
			$parse['id']            = $OwnerID;
			$parse['to']            = $OwnerRecord['username'] ." [".$OwnerRecord['galaxy'].":".$OwnerRecord['system'].":".$OwnerRecord['planet']."]";
			$parse['subject']       = (!isset($Subject)) ? $lang['mess_no_subject'] : $Subject ;
			
			$page                 = $MustacheEngine->render(gettemplate('messages_pm_form'), $parse);

			break;

		case 'delete':
			// -------------------------------------------------------------------------------------------------------
			// Delete selected messages.
            $DeleteWhat = $_POST['deletemessages'] ?? $DeleteWhat;
            if ($DeleteWhat === 'deleteall') {
                Database::query('DELETE FROM {{table}} WHERE message_owner = ?', 'messages', [$user['id']]);
            } elseif ($DeleteWhat === 'deletemarked' || $DeleteWhat === 'deleteunmarked') {
                $ids = [];
                foreach ($_POST as $field => $answer) {
                    if ($DeleteWhat === 'deletemarked' && $answer === 'on'
                        && preg_match('/^delmes([0-9]+)$/D', $field, $match)) {
                        $ids[] = (int) $match[1];
                    } elseif ($DeleteWhat === 'deleteunmarked' && preg_match('/^showmes([0-9]+)$/D', $field, $match)
                        && !isset($_POST['delmes' . $match[1]])) {
                        $ids[] = (int) $match[1];
                    }
                }
                if ($ids !== []) {
                    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
                    Database::query(
                        "DELETE FROM {{table}} WHERE message_owner = ? AND message_id IN ({$placeholders})",
                        'messages', [$user['id'], ...$ids]
                    );
                }
            }
            $MessCategory = $_POST['category'] ?? '';

		case 'show':
			// -------------------------------------------------------------------------------------------------------
			// Render the messages page.
			$page  = "<script language=\"JavaScript\">\n";
			$page .= "function f(target_url, win_name) {\n";
			$page .= "var new_win = window.open(target_url,win_name,'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0');\n";
			$page .= "new_win.focus();\n";
			$page .= "}\n";
			$page .= "</script>\n";
			$page .= "<center>";
			$page .= "<table>";
			$page .= "<tr>";
			$page .= "<td></td>";
			$page .= "<td>\n";
			$page .= "<table width=\"519\">";
			$page .= "<form action=\"messages.php\" method=\"post\"><table>";
			$page .= "<tr>";
			$page .= "<td></td>";
			$page .= "<td>\n<input name=\"messages\" value=\"1\" type=\"hidden\">";
			$page .= "<table width=\"519\">";
			$page .= "<tr>";
			$page .= "<th colspan=\"4\">";
			$page .= "<select onchange=\"document.getElementById('deletemessages').options[this.selectedIndex].selected='true'\" id=\"deletemessages2\" name=\"deletemessages2\">";
			$page .= "<option value=\"deletemarked\">".$lang['mess_deletemarked']."</option>";
			$page .= "<option value=\"deleteunmarked\">".$lang['mess_deleteunmarked']."</option>";
			$page .= "<option value=\"deleteall\">".$lang['mess_deleteall']."</option>";
			$page .= "</select>";
			$page .= "<input value=\"".$lang['mess_its_ok']."\" type=\"submit\">";
			$page .= "</th>";
			$page .= "</tr><tr>";
			$page .= "<th style=\"color: rgb(242, 204, 74);\" colspan=\"4\">";
			$page .= "<input name=\"category\" value=\"".$MessCategory."\" type=\"hidden\">";
			$page .= "<input onchange=\"document.getElementById('fullreports').checked=this.checked\" id=\"fullreports2\" name=\"fullreports2\" type=\"checkbox\">".$lang['mess_partialreport']."</th>";
			$page .= "</tr><tr>";
			$page .= "<th>".$lang['mess_action']."</th>";
			$page .= "<th>".$lang['mess_date']."</th>";
			$page .= "<th>".$lang['mess_from']."</th>";
			$page .= "<th>".$lang['mess_subject']."</th>";
			$page .= "</tr>";

			if ($MessCategory == 100) {
				$UsrMess       = Database::query('SELECT message_id, message_time, message_from, message_subject, message_type, message_sender, message_text FROM {{table}} WHERE `message_owner` = ? ORDER BY `message_time` DESC;', 'messages', [$user['id']]);
				$SubUpdateQry  = "";
				for ($MessType = 0; $MessType < 101; $MessType++) {
					if ( in_array($MessType, $MessageType) ) {
						$SubUpdateQry .= "`". $messfields[$MessType] ."` = '0', ";
					}
				}
				$QryUpdateUser  = "UPDATE {{table}} SET ";
				$QryUpdateUser .= $SubUpdateQry;
				$QryUpdateUser .= "`id` = ? ";
				$QryUpdateUser .= "WHERE ";
				$QryUpdateUser .= "`id` = ?;";
				Database::query($QryUpdateUser, 'users', [$user['id'], $user['id']]);

				while ($CurMess = $UsrMess->fetch(PDO::FETCH_BOTH)) {
					$page .= "\n<tr>";
					$page .= "<input name=\"showmes". $CurMess['message_id'] . "\" type=\"hidden\" value=\"1\">";
					$page .= "<th><input name=\"delmes". $CurMess['message_id'] . "\" type=\"checkbox\"></th>";
					$page .= "<th>". date("m-d H:i:s O", $CurMess['message_time']) ."</th>";
					$page .= "<th>". htmlspecialchars(stripslashes($CurMess['message_from'] ?? '')) ."</th>";
					$page .= "<th>". htmlspecialchars(stripslashes($CurMess['message_subject'] ?? '')) ." ";
					if ($CurMess['message_type'] == 1) {
						$page .= "<a href=\"messages.php?mode=write&amp;id=". $CurMess['message_sender'] ."&amp;subject=".$lang['mess_answer_prefix'] . htmlspecialchars( $CurMess['message_subject']) ."\">";
						$page .= "<img src=\"skins/epicblue/img/m.gif\" alt=\"".$lang['mess_answer']."\" border=\"0\"></a></th>";
					} else {
						$page .= "</th>";
					}
					$page .= "</tr><tr>";
					$page .= "<td style=\"background-color: ".$BackGndColor[$CurMess['message_type']]."; background-image: none;\"; class=\"b\"> </td>";
					$page .= "<td style=\"background-color: ".$BackGndColor[$CurMess['message_type']]."; background-image: none;\"; colspan=\"3\" class=\"b\">". renderMessageBody($CurMess) ."</td>";
					$page .= "</tr>";
				}
			} else {
				$UsrMess       = Database::query('SELECT message_id, message_time, message_from, message_subject, message_type, message_sender, message_text FROM {{table}} WHERE `message_owner` = ? AND `message_type` = ? ORDER BY `message_time` DESC;', 'messages', [$user['id'], $MessCategory]);
				if ($WaitingMess[$MessCategory] <> '') {
					$QryUpdateUser  = "UPDATE {{table}} SET ";
					$QryUpdateUser .= "`".$messfields[$MessCategory]."` = '0', ";
					$QryUpdateUser .= "`".$messfields[100]."` = `".$messfields[100]."` - ? ";
					$QryUpdateUser .= "WHERE ";
					$QryUpdateUser .= "`id` = ?;";
					Database::query($QryUpdateUser, 'users', [$WaitingMess[$MessCategory], $user['id']]);
				}
				while ($CurMess = $UsrMess->fetch(PDO::FETCH_BOTH)) {
					if ($CurMess['message_type'] == $MessCategory) {
						$page .= "\n<tr>";
						$page .= "<input name=\"showmes". $CurMess['message_id'] . "\" type=\"hidden\" value=\"1\">";
						$page .= "<th><input name=\"delmes". $CurMess['message_id'] ."\" type=\"checkbox\"></th>";
						$page .= "<th>". date("m-d H:i:s O", $CurMess['message_time']) ."</th>";
						$page .= "<th>". htmlspecialchars(stripslashes($CurMess['message_from'] ?? '')) ."</th>";
						$page .= "<th>". htmlspecialchars(stripslashes($CurMess['message_subject'] ?? '')) ." ";
						if ($CurMess['message_type'] == 1) {
							$page .= "<a href=\"messages.php?mode=write&amp;id=". $CurMess['message_sender'] ."&amp;subject=".$lang['mess_answer_prefix'] . htmlspecialchars( $CurMess['message_subject']) ."\">";
							$page .= "<img src=\"skins/epicblue/img/m.gif\" alt=\"".$lang['mess_answer']."\" border=\"0\"></a></th>";
						} else {
							$page .= "</th>";
						}
						$page .= "</tr><tr>";
						$page .= "<td class=\"b\"> </td>";
						$page .= "<td colspan=\"3\" class=\"b\">". renderMessageBody($CurMess) ."</td>";
						$page .= "</tr>";
					}
				}
			}


			$page .= "<tr>";
			$page .= "<th style=\"color: rgb(242, 204, 74);\" colspan=\"4\">";
			$page .= "<input onchange=\"document.getElementById('fullreports2').checked=this.checked\" id=\"fullreports\" name=\"fullreports\" type=\"checkbox\">".$lang['mess_partialreport']."</th>";
			$page .= "</tr><tr>";
			$page .= "<th colspan=\"4\">";
			$page .= "<select onchange=\"document.getElementById('deletemessages2').options[this.selectedIndex].selected='true'\" id=\"deletemessages\" name=\"deletemessages\">";
			$page .= "<option value=\"deletemarked\">".$lang['mess_deletemarked']."</option>";
			$page .= "<option value=\"deleteunmarked\">".$lang['mess_deleteunmarked']."</option>";
			$page .= "<option value=\"deleteall\">".$lang['mess_deleteall']."</option>";
			$page .= "</select>";
			$page .= "<input value=\"".$lang['mess_its_ok']."\" type=\"submit\">";
			$page .= "</th>";
			$page .= "</tr><tr>";
			$page .= "<td colspan=\"4\"></td>";
			$page .= "</tr>";
			$page .= "</table>\n";
			$page .= "</td>";
			$page .= "</tr>";
			$page .= "</table>\n";
			$page .= "</form>";
			$page .= "</td>";
			$page .= "</table>\n";
			$page .= "</center>";
			break;

		default:
			$page  = "<script language=\"JavaScript\">\n";
			$page .= "function f(target_url, win_name) {\n";
			$page .= "var new_win = window.open(target_url, win_name, 'resizable=yes, scrollbars=yes, menubar=no, toolbar=no, width=550, height=280, top=0, left=0');\n";
			$page .= "new_win.focus();\n";
			$page .= "}\n";
			$page .= "</script>\n";
			$page .= "<center>";
			$page .= "<br>";
			$page .= "<table width=\"569\">";
			$page .= "<tr>";
			$page .= "	<td class=\"c\" colspan=\"5\">". $lang['title'] ."</td>";
			$page .= "</tr><tr>";
			$page .= "	<th colspan=\"3\">". $lang['head_type'] ."</th>";
			$page .= "	<th>". $lang['head_count'] ."</th>";
			$page .= "	<th>". $lang['head_total'] ."</th>";
			$page .= "</tr>";
			foreach($MessageType as $MessType){
					$page .= "<tr>";
					$page .= "	<th colspan=\"3\"><a href=\"messages.php?mode=show&amp;messcat=". $MessType ." \"><font color=\"#FFFFFF\">". $lang['type'][$MessType] ."</a></th>";
					$page .= "	<th><font color=\"#FFFFFF\">". $WaitingMess[$MessType] ."</font></th>";
					$page .= "	<th><font color=\"#FFFFFF\">". $TotalMess[$MessType] ."</font></th>";
					$page .= "</tr>";
			}
			$page .= "</table>";
			$page .= "</center>";
			break;
	}

	display($page, $lang['mess_pagetitle']);

// -----------------------------------------------------------------------------------------------------------
// History version
// 1.0 - Version originelle (Tom1991)
// 1.1 - Chlorel simplified the flow and removed duplicate code.
// 1.2 - Combine two files to simplify maintenance.