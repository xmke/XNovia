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
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Admin\UserDeletion;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

    if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
		Language::load('admin/interface');
        UserDeletion::handleRequest($user);
		if (isset($_GET['cmd']) && $_GET['cmd'] == 'sort') {
			$requestedSort = $_GET['type'] ?? '';
			$TypeSort = in_array($requestedSort, ['id', 'username', 'email', 'user_lastip', 'register_time', 'onlinetime', 'banned_until', 'banned'], true) ? $requestedSort : 'id';
		} else {
			$TypeSort = "id";
		}

		$PageTPL = Template::get('admin/userlist_body');
		$RowsTPL = Template::get('admin/userlist_rows');

		$query   = Database::query("SELECT `id`, `username`, `email`, `user_lastip`, `register_time`, `onlinetime`, `banned_until`, `banned`, authlevel FROM {{table}} ORDER BY `". $TypeSort ."` ASC", 'users');

		$parse                 = $lang;
		$parse['adm_ul_table'] = "";
		$i                     = 0;
		$Color                 = "lime";
		$PrevIP = "";
		while ($u = $query->fetch(PDO::FETCH_ASSOC) ) {
			if ($PrevIP != "") {
				if ($PrevIP == $u['user_lastip']) {
					$Color = "red";
				} else {
					$Color = "lime";
				}
			}

			$Bloc['adm_ul_data_id']     = $u['id'];
			$Bloc['adm_ul_data_name']   = $u['username'];
			$Bloc['adm_ul_data_mail']   = $u['email'];
			$Bloc['adm_ul_data_adip']   = "<font color=\"".$Color."\">". Html::escape($u["user_lastip"]) ."</font>";
			$Bloc['adm_ul_data_regd']   = gmdate ( "d/m/Y G:i:s", $u['register_time'] );
			$Bloc['adm_ul_data_lconn']  = gmdate ( "d/m/Y G:i:s", $u['onlinetime'] );
			$Bloc['adm_ul_data_banna']  = ( $u['banned'] == 1 ) ? "<a href # title=\"". gmdate ( "d/m/Y G:i:s", $u['banned_until']) ."\">". $lang['adm_ul_yes'] ."</a>" : $lang['adm_ul_no'];
			$Bloc['adm_ul_data_detai']  = ""; // @todo Link to a detail page similar to the empire view
            $Bloc['adm_ul_data_actio'] = (int) $u['authlevel'] < (int) $user['authlevel']
                ? '<form action="userlist.php" method="post">'
                    . '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">'
                    . '<button type="submit" name="delete_user" value="' . (int) $u['id'] . '">' . $lang['sys_delete'] . '</button></form>'
                : '';


			$PrevIP                     = $u['user_lastip'];
			$parse['adm_ul_table']     .= $MustacheEngine->render( $RowsTPL, $Bloc );
			$i++;
		}
		$parse['adm_ul_count'] = $i;

		$page = $MustacheEngine->render( $PageTPL, $parse );
		Page::display( $page, $lang['adm_ul_title'], false, true);
	} else {
		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

?>