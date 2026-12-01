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
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

	if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
		Language::load('admin/interface');

		$mode      = isset($_POST['mode']) ? $_POST['mode'] : "";

		$PageTpl   = Template::get("admin/banned");

		$parse = $lang + ['csrf_token' => Csrf::token()];
		if ($mode == 'banit') {
            Csrf::requirePost();
			$name              = $_POST['name'];
			$banReason              = $_POST['why'];
			$days              = $_POST['days'];
			$hour              = $_POST['hour'];
			$mins              = $_POST['mins'];
			$secs              = $_POST['secs'];

			$admin             = $user['username'];
			$mail              = $user['email'];

			$Now               = time();
			$BanTime           = $days * 86400;
			$BanTime          += $hour * 3600;
			$BanTime          += $mins * 60;
			$BanTime          += $secs;
			$BannedUntil       = $Now + $BanTime;

			$QryInsertBan      = "INSERT INTO {{table}} SET ";
			$QryInsertBan     .= "`who` = ?, ";
			$QryInsertBan     .= "`theme` = ?, ";
			$QryInsertBan     .= "`who2` = ?, ";
			$QryInsertBan     .= "`time` = ?, ";
			$QryInsertBan     .= "`longer` = ?, ";
			$QryInsertBan     .= "`author` = ?, ";
			$QryInsertBan     .= "`email` = ?;";
			Database::query($QryInsertBan, 'banned', [$name, $banReason, $name, $Now, $BannedUntil, $admin, $mail]);

			$QryUpdateUser     = "UPDATE {{table}} SET ";
			$QryUpdateUser    .= "`banned` = '1', ";
			$QryUpdateUser    .= "`banned_until` = ? ";
			$QryUpdateUser    .= "WHERE ";
			$QryUpdateUser    .= "`username` = ?;";
			Database::query($QryUpdateUser, 'users', [$BannedUntil, $name]);

			$DoneMessage       = $lang['adm_bn_thpl'] ." ". $name ." ". $lang['adm_bn_isbn'];
			Page::adminMessage($DoneMessage, $lang['adm_bn_ttle']);
		}

		$Page = $MustacheEngine->render($PageTpl, $parse);
		Page::display( $Page, $lang['adm_bn_ttle'], false, true);
	} else {
		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

?>