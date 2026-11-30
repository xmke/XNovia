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

function ShowOfficerPage ( &$CurrentUser ) {
	global $lang, $resource, $reslist, $MustacheEngine;

	includeLang('officier');

	// Check that the player has a non-negative point balance.
	if ($CurrentUser['rpg_points'] < 0) {
		Database::query('UPDATE {{table}} SET `rpg_points` = \'0\' WHERE `id` = ?;', 'users', [$CurrentUser['id']]);
	}

	// Si recrutement d'un officier
	if (isset($_GET["mode"]) && $_GET["mode"] == 2) {
		requireCsrfToken();
		if ($CurrentUser['rpg_points'] > 0) {
			$Selected    = (int) ($_GET['offi'] ?? 0);
			if ( in_array($Selected, $reslist['officier']) ) {
				$Result = IsOfficerAvailable ( $CurrentUser, $Selected );
				if ( $Result == 1 ) {
					$CurrentUser[$resource[$Selected]] += 1;
					$CurrentUser['rpg_points']         -= 1;
					if       ($Selected == 610) {
						$CurrentUser['spy_tech']      += 5;
					} elseif ($Selected == 611) {
						$CurrentUser['computer_tech'] += 3;
					}

					$QryUpdateUser  = "UPDATE {{table}} SET ";
					$QryUpdateUser .= "`spy_tech` = ?, ";
					$QryUpdateUser .= "`computer_tech` = ? ";
					$QryUpdateUser .= "WHERE ";
					$QryUpdateUser .= "`uid` = ?;";
					Database::query($QryUpdateUser, 'users_tech', [$CurrentUser['spy_tech'], $CurrentUser['computer_tech'], $CurrentUser['id']]);

					$QryUpdateUser  = "UPDATE {{table}} SET ";
					$QryUpdateUser .= "`rpg_points` = ?, ";
					$QryUpdateUser .= Database::identifier($resource[$Selected]) . ' = ? ';
					$QryUpdateUser .= "WHERE ";
					$QryUpdateUser .= "`id` = ?;";
					Database::query($QryUpdateUser, 'users', [$CurrentUser['rpg_points'], $CurrentUser[$resource[$Selected]], $CurrentUser['id']]);
					$Message = $lang['OffiRecrute'];
				} elseif ( $Result == -1 ) {
					$Message = $lang['Maxlvl'];
				} elseif ( $Result == 0 ) {
					$Message = $lang['Noob'];
				}
			}
		} else {
			$Message = $lang['NoPoints'];
		}
		$MessTPL        = gettemplate('message_body');
		$parse['title'] = $lang['Officier'];
		$parse['mes']   = $Message;

		$page           = $MustacheEngine->render( $MessTPL, $parse);
	} else {
		// Pas de recrutement d'officier
		$PageTPL = gettemplate('officier_body');
		$RowsTPL = gettemplate('officier_rows');
		$parse['off_points']   = $lang['off_points'];
		$parse['alv_points']   = $CurrentUser['rpg_points'];
		$parse['disp_off_tbl'] = "";
		for ( $Officer = 601; $Officer <= 615; $Officer++ ) {
			$Result = IsOfficerAvailable ( $CurrentUser, $Officer );
			if ( $Result != 0 ) {
				$bloc['off_id']       = $Officer;
				$bloc['off_tx_lvl']   = $lang['off_tx_lvl'];
				$bloc['off_lvl']      = $CurrentUser[$resource[$Officer]];
				$bloc['off_desc']     = $lang['Desc'][$Officer];
				if ($Result == 1) {
					$bloc['off_link'] = "<a href=\"officier.php?mode=2&amp;offi=".(int) $Officer."&amp;".csrfQuery()."\"><font color=\"#00ff00\">". $lang['link'][$Officer]."</font>";
				} else {
					$bloc['off_link'] = $lang['Maxlvl'];
				}
				$parse['disp_off_tbl'] .= $MustacheEngine->render( $RowsTPL, $bloc );
			}
		}
		$page           = $MustacheEngine->render( $PageTPL, $parse);
	}

	return $page;
}

	$user = MergeUserTechnology($user);
	$page = ShowOfficerPage ( $user );
	display($page, $lang['Officier']);

// -----------------------------------------------------------------------------------------------------------
// History version
// 1.0 - Version originelle (Tom1991)
// 1.1 - Chlorel rewrote this for full XNova integration.