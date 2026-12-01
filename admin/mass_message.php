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

use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Mailbox;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
	if ($_POST){
		if(isset($_GET['mode']) && $_GET['mode'] == "change") {
			if (isset($_POST["message_text"]) && $_POST["message_text"] != '') {
				$game_config['message_text'] = $_POST['message_text'];
			}
			if (isset($_POST["message_subject"]) && $_POST["message_subject"] != '') {
				$game_config['message_subject'] = $_POST['message_subject'];
			}
			if ($user['authlevel'] == LEVEL_ADMIN) {
				$senderColor = 'red';
				$rankLabel = 'Administrator';
			} elseif ($user['authlevel'] == LEVEL_OPERATOR) {
				$senderColor = 'skyblue';
				$rankLabel = 'Operator';
			} elseif ($user['authlevel'] == LEVEL_MODERATOR) {
				$senderColor = 'yellow';
				$rankLabel = 'Moderator';
			}
			if ($game_config['message_text'] != '' and $game_config['message_subject']) {
				$sq      = Database::query("SELECT `id` FROM {{table}}", "users");
				$Time    = time();
				$From    = "<font color=\"". $senderColor ."\">". $rankLabel ." ".Html::escape($user['username'])."</font>";
				$Subject = "<font color=\"". $senderColor ."\">". $game_config['message_subject'] ."</font>";
				$Message = "<font color=\"". $senderColor ."\"><b>". $game_config['message_text'] ."</b></font>";
				while ($u = $sq->fetch(PDO::FETCH_BOTH)) {
					Mailbox::send( $u['id'], $user['id'], $Time, 97, $From, $Subject, $Message);
				}
				Page::message("OK !", "Complete");
			}
		}
	} else {
			$parse = $lang + $game_config;
			$parse['debug'] = ($game_config['debug'] == 1) ? " checked='checked'/":'';
			$page = $MustacheEngine->render(Template::get('admin/mass_message_body'), $parse);
			Page::display($page, '', false, true);
		}
	} else {
		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}