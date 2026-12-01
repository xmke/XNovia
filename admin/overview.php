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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false); 
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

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

		$Last15Mins = Database::query("SELECT `id`, `user_lastip`, `username`, `galaxy`, `system`, `planet`, `user_agent`, `current_page`, `ally_name`,`email`, `xp_raid`, `xp_miner`, `vacation_mode`, `banned`, `onlinetime` FROM {{table}} WHERE `onlinetime` >= ? ORDER BY `". $TypeSort ."` ASC;", 'users', [time() - 15 * 60]);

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

			$UserPoints = Database::fetch('SELECT total_points FROM {{table}} WHERE `stat_type` = \'1\' AND `stat_code` = \'1\' AND `id_owner` = ?;', 'statpoints', [$TheUser['id']]);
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

?>
