<?php

// Page code moved from admin/messagelist.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;

final class MessagelistController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/messagelist');

        		$BodyTpl    = Template::get('admin/messagelist_body');
        		$RowsTpl    = Template::get('admin/messagelist_table_rows');

                $Prev       = ( !empty($_POST['prev'])   ) ? true : false;
                $Next       = ( !empty($_POST['next'])   ) ? true : false;
                $DelSel     = ( !empty($_POST['delsel']) ) ? true : false;
                $DelDat     = ( !empty($_POST['deldat']) ) ? true : false;
                $CurrPage   = ( !empty($_POST['curr'])   ) ? max(1, (int) $_POST['curr']) : 1;
                $Selected   = (int) ($_POST['selected_type'] ?? 0);
                if ($DelSel || $DelDat || isset($_POST['delit'])) {
                    Csrf::requirePost();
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
                    $Mess      = Database::fetch('SELECT COUNT(*) AS `max` FROM {{table}} WHERE universe_id = {{universe}} AND `message_type` = ?;', 'messages', [$Selected]);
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
                            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `message_id` = ?;', 'messages', [$MessId]);
                        }
                    }
                } elseif ($DelDat == true) {
                    $SelDay    = $_POST['selday'];
                    $SelMonth  = $_POST['selmonth'];
                    $SelYear   = $_POST['selyear'];
                    $LimitDate = mktime (0,0,0, $SelMonth, $SelDay, $SelYear );
                    if ($LimitDate != false) {
                        Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `message_time` <= ?;', 'messages', [$LimitDate]);
                        Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `time` <= ?;', 'combat_reports', [$LimitDate]);
                    }
                }

                $Mess     = Database::fetch('SELECT COUNT(*) AS `max` FROM {{table}} WHERE universe_id = {{universe}} AND `message_type` = ?;', 'messages', [$Selected]);
                $MaxPage  = ceil ( ($Mess['max'] / 25) );

        		$parse = $lang + ['csrf_token' => Csrf::token()];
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

        		$parse['mlst_scpt']  = "<script nonce=\"" . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . "\">\n";
        		$parse['mlst_scpt'] .= "function f(target_url, win_name) {\n";
        		$parse['mlst_scpt'] .= "var new_win = window.open(target_url,win_name,'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0');\n";
        		$parse['mlst_scpt'] .= "new_win.focus();\n";
        		$parse['mlst_scpt'] .= "}\n";
        		$parse['mlst_scpt'] .= "</script>\n";

        		$parse['mlst_data_rows'] = "";
        		$parse['mlst_title'] = $lang['mlst_title'];

        		$StartRec           = max(0, ($ViewPage - 1) * 25);
        		$Messages           = Database::query('SELECT m.`message_id`, m.`message_from`, m.`message_owner`, m.`message_type`, m.`message_text`, m.`message_time`, u.`username` AS owner_name FROM {{table}}messages AS m LEFT JOIN {{table}}users AS u ON u.`id` = m.`message_owner` WHERE m.universe_id = {{universe}} AND m.`message_type` = ? ORDER BY m.`message_time` DESC LIMIT ?,25;', '', [$Selected, $StartRec]);
        		while ($row = $Messages->fetch(PDO::FETCH_ASSOC)) {
        			$bloc['mlst_id']      = $row['message_id'];
        			$bloc['mlst_from']    = $row['message_from'];
        			$bloc['mlst_to']      = ($row['owner_name'] ?? '') ." ID:". $row['message_owner'];
        			// Same rendering as the mailbox: player text escaped, game messages formatted.
        			$bloc['mlst_text']    = \Xmke\Xnova\View\UserText::message($row);
        			$bloc['mlst_time']    = gmdate ( "d. M Y H:i:s", $row['message_time'] );

        			$parse['mlst_data_rows'] .= $MustacheEngine->render($RowsTpl , $bloc);
        		}

        		$display            = $MustacheEngine->render($BodyTpl , $parse);

        		if (isset($_POST['delit'])) {
        			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `message_id` = ?;', 'messages', [$_POST['delit']]);
        			Page::adminMessage($lang['mlst_mess_del'] ." ( ". (int) $_POST['delit'] ." )", $lang['mlst_title'], 'lime');
        		}
        		Page::display($display, $lang['mlst_title'], false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
