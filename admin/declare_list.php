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
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Admin\UserDeletion;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

    if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
		Language::load('admin/interface');
        UserDeletion::handleRequest($user);
		if (isset($_GET['cmd']) && $_GET['cmd'] == 'sort' && isset($_GET['type'])) {
			$TypeSort = $_GET['type'];
		} else {
			$TypeSort = "id";
		}

		$PageTPL = Template::get('admin/declarelist_body');
		$RowsTPL = Template::get('admin/declarelist_rows');

		$query   = Database::query("SELECT declarator_name, declarator, declared_1, declared_2, declared_3, reason FROM {{table}} ORDER BY `declarator` DESC", 'declared');

		$parse                 = $lang;
		$parse['adm_ul_table'] = "";
		$i                     = 0;
		$Color                 = "lime";
		$PrevIP = "";
		while ($u = $query->fetch(PDO::FETCH_ASSOC) ) {
			if ($PrevIP != "") {
				if ($PrevIP == $u['declarator']) {
					$Color = "red";
				} else {
					$Color = "lime";
				}
			}
			$Bloc['adm_ul_data_id']     = stripslashes($u['declarator_name']);
			$Bloc['adm_ul_data_name']   = stripslashes($u['declarator']);
			$Bloc['adm_ul_data_mail']   = stripslashes($u['declared_1']);
			$Bloc['adm_ul_data_adip']   = stripslashes($u['declared_2']);
			$Bloc['adm_ul_data_detai']  = stripslashes($u['declared_3']);
			$Bloc['adm_ul_data_regd']   = stripslashes($u['reason']);


			$parse['adm_ul_table']     .= $MustacheEngine->render( $RowsTPL, $Bloc );
			$i++;
		}
		$parse['adm_ul_count'] = $i;

		$page = $MustacheEngine->render( $PageTPL, $parse );
		Page::display($page, $lang['adm_declare_list_title'], false, true);
	} else {
		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

// Created by e-Zobar. All rights reversed (C) XNova Team 2008
?>