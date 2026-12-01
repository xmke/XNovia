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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

		Language::load('admin/interface');

		$mode      = isset($_POST['mode']) ? $_POST['mode'] : '';

		$PageTpl   = Template::get("declare_shared_ip");
		$parse     = $lang;

		if ($mode == 'addit') {
			$declarator             = $user['id'];
			$declarator_name  		= $user['username'];
			$declared1        	   		= isset($_POST['dec1'])   ? $_POST['dec1']   : "";
			$declared2       		    = isset($_POST['dec2'])   ? $_POST['dec2']   : "";
			$declared3        		    = isset($_POST['dec3'])   ? $_POST['dec3'] 	 : "";
			$reason1        	  	= isset($_POST['reason']) ? $_POST['reason'] : "";

			if($declared1 != "" && $declared1 != "" && $declared1 != "" && $declared1 != ""){
				Database::query('INSERT INTO {{table}} SET declarator=?, declarator_name=?, declared_1=?, declared_2=?, declared_3=?, reason=?', 'declared', [$declarator, $declarator_name, $declared1, $declared2, $declared3, $reason1]);
				Database::query('UPDATE {{table}} SET multi_validated =\'1\' WHERE username=?', "users", [$user['username']]);
	
				//@todo : translate
				Page::message($lang['declare_ip_done'], $lang['declare_ip_title']);
			}else{
				Page::message($lang['declare_ip_invalid'], $lang['sys_error_title']);
			}
			
		}
		$Page = $MustacheEngine->render($PageTpl, $parse);

		Page::display($Page, $lang["Declaration"] ?? "Shared IP declaration", false, false);