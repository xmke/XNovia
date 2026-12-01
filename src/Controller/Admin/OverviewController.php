<?php

// Page code moved from admin/overview.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

final class OverviewController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
        		Language::load('admin/interface');

        		if (isset($_GET['cmd']) && $_GET['cmd'] == 'sort') {
        			$requestedSort = $_GET['type'] ?? '';
        			$TypeSort = in_array($requestedSort, ['id', 'user_lastip', 'username', 'galaxy', 'system', 'planet', 'user_agent', 'current_page', 'ally_name', 'email', 'xp_raid', 'xp_miner', 'vacation_mode', 'banned', 'onlinetime'], true) ? $requestedSort : 'id';
        		} else {
        			$TypeSort = "id";
        		}

        		$PageTPL  = Template::get('admin/overview_body');
        		$RowsTPL  = Template::get('admin/overview_rows');

        		$parse                      = $lang;
        		//@Todo Investigate the source of this value.
        		$parse['mf']                = "Mainframe";
        		$parse['adm_ov_data_yourv'] = VERSION;

        		$Last15Mins = Database::query("SELECT u.`id`, u.`user_lastip`, u.`username`, u.`galaxy`, u.`system`, u.`planet`, u.`user_agent`, u.`current_page`, u.`ally_name`, a.`email`, u.`xp_raid`, u.`xp_miner`, u.`vacation_mode`, u.`banned`, u.`onlinetime` FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE u.universe_id = {{universe}} AND u.`onlinetime` >= ? ORDER BY " . ($TypeSort === 'email' ? 'a' : 'u') . ".`". $TypeSort ."` ASC;", '', [time() - 15 * 60]);

        		$Count      = 0;
        		$Color      = "lime";
        		$PrevIP = "";
        		$parse['adm_ov_data_table'] = "";
        		while ( $TheUser = $Last15Mins->fetch(PDO::FETCH_BOTH) ) {
        			if ($PrevIP != "") {
        				if ($PrevIP == $TheUser['user_lastip']) {
        					$Color = "red";
        				} else {
        					$Color = "lime";
        				}
        			}

        			$UserPoints = Database::fetch('SELECT total_points FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = \'1\' AND `stat_code` = \'1\' AND `id_owner` = ?;', 'statpoints', [$TheUser['id']]);
        			$Bloc['adm_ov_altpm']        = $lang['adm_ov_altpm'];
        			$Bloc['adm_ov_wrtpm']        = $lang['adm_ov_wrtpm'];
        			$Bloc['adm_ov_data_id']      = $TheUser['id'];
        			$Bloc['adm_ov_data_name']    = $TheUser['username'];
        			$Bloc['adm_ov_data_agen']    = $TheUser['user_agent'];
        			$Bloc['current_page']    = $TheUser['current_page'];
        			$Bloc['usr_s_id']    = $TheUser['id'];

        			$Bloc['adm_ov_data_clip']    = $Color;
        			$Bloc['adm_ov_data_adip']    = $TheUser['user_lastip'];
        			$Bloc['adm_ov_data_ally']    = $TheUser['ally_name'];
        			$Bloc['adm_ov_data_point']   = isset($UserPoints) ? Format::number( $UserPoints['total_points'] ) :"0" ;
        			$Bloc['adm_ov_data_activ']   = Format::duration( time() - $TheUser['onlinetime'] );
        			$Bloc['adm_ov_data_pict']    = "m.gif";
        			$PrevIP                      = $TheUser['user_lastip'];

        			// Overview tweaks
        			$Bloc['usr_email']    = $TheUser['email'];
        			$Bloc['usr_xp_raid']    = $TheUser['xp_raid'];
        			$Bloc['usr_xp_min']    = $TheUser['xp_miner'];
        			$Bloc['state_vacancy']     = $TheUser['vacation_mode'] == 1 ? $lang['adm_ul_yes'] : $lang['adm_ul_no'];
        			$Bloc['is_banned']         = $TheUser['banned'] == 1 ? $lang['adm_ul_yes'] : $lang['adm_ul_no'];
        			$Bloc['usr_planet_gal']    = $TheUser['galaxy'];
        			$Bloc['usr_planet_sys']    = $TheUser['system'];
        			$Bloc['usr_planet_pos']    = $TheUser['planet'];

        			$parse['adm_ov_data_table'] .= $MustacheEngine->render( $RowsTPL, $Bloc );
        			$Count++;
        		}

        		$parse['adm_ov_data_count']  = $Count;
        		$Page = $MustacheEngine->render($PageTPL, $parse);

        		Page::display( $Page, $lang['sys_overview'], false, true);
        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
