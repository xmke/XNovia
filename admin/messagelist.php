<?php
/**
 * Tis file is part of XNova:Legacies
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
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

	if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
		includeLang('admin/messagelist');

		$BodyTpl    = gettemplate('admin/messagelist_body');
		$RowsTpl    = gettemplate('admin/messagelist_table_rows');

        $Prev       = ( !empty($_POST['prev'])   ) ? true : false;
        $Next       = ( !empty($_POST['next'])   ) ? true : false;
        $DelSel     = ( !empty($_POST['delsel']) ) ? true : false;
        $DelDat     = ( !empty($_POST['deldat']) ) ? true : false;
        $CurrPage   = ( !empty($_POST['curr'])   ) ? max(1, (int) $_POST['curr']) : 1;
        $Selected   = (int) ($_POST['selected_type'] ?? 0);
        if ($DelSel || $DelDat || isset($_POST['delit'])) {
            requireCsrfPost();
        }
        $SelType    = (int) ($_POST['type'] ?? $Selected);
        $SelPage    = max(1, (int) ($_POST['page'] ?? 1));

        $ViewPage = 1;
        if ( $Selected != $SelType ) {
            $Selected = $SelType;
            $ViewPage = 1;
        } elseif ( $CurrPage != $SelPage ) {
            $ViewPage = ( !empty($SelPage) ) ? $SelPage : 1;
        }

        if       ($Prev   == true) {
            $CurrPage -= 1;
            if ($CurrPage >= 1) {
                $ViewPage = $CurrPage;
            } else {
                $ViewPage = 1;
            }
        } elseif ($Next   == true) {
            $Mess      = Database::fetch('SELECT COUNT(*) AS `max` FROM {{table}} WHERE `message_type` = ?;', 'messages', [$Selected]);
            $MaxPage   = ceil ( ($Mess['max'] / 25) );
            $CurrPage += 1;
            if ($CurrPage <= $MaxPage) {
                $ViewPage = $CurrPage;
            } else {
                $ViewPage = $MaxPage;
            }
        } elseif ($DelSel == true) {
            foreach ((array) ($_POST['sele'] ?? []) as $MessId => $Value) {
                if ($Value === "on" && filter_var($MessId, FILTER_VALIDATE_INT)) {
                    Database::query('DELETE FROM {{table}} WHERE `message_id` = ?;', 'messages', [$MessId]);
                }
            }
        } elseif ($DelDat == true) {
            $SelDay    = $_POST['selday'];
            $SelMonth  = $_POST['selmonth'];
            $SelYear   = $_POST['selyear'];
            $LimitDate = mktime (0,0,0, $SelMonth, $SelDay, $SelYear );
            if ($LimitDate != false) {
                Database::query('DELETE FROM {{table}} WHERE `message_time` <= ?;', 'messages', [$LimitDate]);
                Database::query('DELETE FROM {{table}} WHERE `time` <= ?;', 'combat_reports', [$LimitDate]);
            }
        }

        $Mess     = Database::fetch('SELECT COUNT(*) AS `max` FROM {{table}} WHERE `message_type` = ?;', 'messages', [$Selected]);
        $MaxPage  = ceil ( ($Mess['max'] / 25) );

		$parse = $lang + ['csrf_token' => csrfToken()];
		$parse['mlst_data_page']    = $ViewPage;
		$parse['mlst_data_pagemax'] = $MaxPage;
		$parse['mlst_data_sele']    = $Selected;

		$parse['mlst_data_types']  = "<option value=\"0\"".  (($Selected == "0")  ? " SELECTED" : "") .">". $lang['mlst_mess_typ__0'] ."</option>";
		$parse['mlst_data_types'] .= "<option value=\"1\"".  (($Selected == "1")  ? " SELECTED" : "") .">". $lang['mlst_mess_typ__1'] ."</option>";
		$parse['mlst_data_types'] .= "<option value=\"2\"".  (($Selected == "2")  ? " SELECTED" : "") .">". $lang['mlst_mess_typ__2'] ."</option>";
		$parse['mlst_data_types'] .= "<option value=\"3\"".  (($Selected == "3")  ? " SELECTED" : "") .">". $lang['mlst_mess_typ__3'] ."</option>";
		$parse['mlst_data_types'] .= "<option value=\"4\"".  (($Selected == "4")  ? " SELECTED" : "") .">". $lang['mlst_mess_typ__4'] ."</option>";
		$parse['mlst_data_types'] .= "<option value=\"5\"".  (($Selected == "5")  ? " SELECTED" : "") .">". $lang['mlst_mess_typ__5'] ."</option>";
		$parse['mlst_data_types'] .= "<option value=\"15\"". (($Selected == "15") ? " SELECTED" : "") .">". $lang['mlst_mess_typ_15'] ."</option>";
		$parse['mlst_data_types'] .= "<option value=\"99\"". (($Selected == "99") ? " SELECTED" : "") .">". $lang['mlst_mess_typ_99'] ."</option>";

		$parse['mlst_data_pages']  = "";
		for ( $cPage = 1; $cPage <= $MaxPage; $cPage++ ) {
			$parse['mlst_data_pages'] .= "<option value=\"".$cPage."\"".  (($ViewPage == $cPage)  ? " SELECTED" : "") .">". $cPage ."/". $MaxPage ."</option>";
		}

		$parse['mlst_scpt']  = "<script language=\"JavaScript\">\n";
		$parse['mlst_scpt'] .= "function f(target_url, win_name) {\n";
		$parse['mlst_scpt'] .= "var new_win = window.open(target_url,win_name,'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0');\n";
		$parse['mlst_scpt'] .= "new_win.focus();\n";
		$parse['mlst_scpt'] .= "}\n";
		$parse['mlst_scpt'] .= "</script>\n";

		$parse['mlst_data_rows'] = "";
		$parse['mlst_title'] = $lang['mlst_title'];

		$StartRec           = max(0, ($ViewPage - 1) * 25);
		$Messages           = Database::query('SELECT `message_id`, `message_from`, `message_owner`, `message_text`, `message_time` FROM {{table}} WHERE `message_type` = ? ORDER BY `message_time` DESC LIMIT ?,25;', 'messages', [$Selected, $StartRec]);
		while ($row = $Messages->fetch(PDO::FETCH_ASSOC)) {
			$OwnerData = Database::fetch('SELECT `username` FROM {{table}} WHERE `id` = ?;', 'users', [$row['message_owner']]);
			$bloc['mlst_id']      = $row['message_id'];
			$bloc['mlst_from']    = $row['message_from'];
			$bloc['mlst_to']      = ($OwnerData['username'] ?? '') ." ID:". $row['message_owner'];
			$bloc['mlst_text']    = $row['message_text'];
			$bloc['mlst_time']    = gmdate ( "d. M Y H:i:s", $row['message_time'] );

			$parse['mlst_data_rows'] .= $MustacheEngine->render($RowsTpl , $bloc);
		}

		$display            = $MustacheEngine->render($BodyTpl , $parse);

		if (isset($_POST['delit'])) {
			Database::query('DELETE FROM {{table}} WHERE `message_id` = ?;', 'messages', [$_POST['delit']]);
			AdminMessage ( $lang['mlst_mess_del'] ." ( ". (int) $_POST['delit'] ." )", $lang['mlst_title'], "./messagelist.php", 3);
		}
		display ($display, $lang['mlst_title'], false, true);
	} else {
		message($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

?>
