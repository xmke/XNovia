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

function GalaxyRowUser($GalaxyRowPlanet, $GalaxyRowUser, $CurrentPoints, $User2Points) {
	global $lang, $user, $game_config;

	// Player
	$Result  = "<th width=150>";
	if(isset($GalaxyRowPlanet)){
		if ($GalaxyRowUser && isset($GalaxyRowPlanet["destroyed"]) && $GalaxyRowPlanet["destroyed"] == 0) {
            $NoobProt = $game_config['noobprotection'] ?? 0;
            $NoobTime = $game_config['noobprotectiontime'] ?? 0;
            $NoobMulti = $game_config['noobprotectionmulti'] ?? 0;
            $RowUserPoints = $User2Points['total_points'] ?? 0;
            $CurrentLevel = $CurrentPoints * $NoobMulti;
            $RowUserLevel = $RowUserPoints * $NoobMulti;
			if       ($GalaxyRowUser['banned'] == 1 AND
					  $GalaxyRowUser['vacation_mode'] == 1) {
				$StatusLabel = $lang['vacation_shortcut']." <a href=\"banned.php\"><span class=\"banned\">".$lang['banned_shortcut']."</span></a>";
				$StatusOpen  = "<span class=\"vacation\">";
			} elseif ($GalaxyRowUser['banned'] == 1) {
				$StatusLabel = "<a href=\"banned.php\"><span class=\"banned\">".$lang['banned_shortcut']."</span></a>";
				$StatusOpen  = "";
			} elseif ($GalaxyRowUser['vacation_mode'] == 1) {
				$StatusLabel = "<span class=\"vacation\">".$lang['vacation_shortcut']."</span>";
				$StatusOpen  = "<span class=\"vacation\">";
			} elseif ($GalaxyRowUser['onlinetime'] < (time()-60 * 60 * 24 * 7) AND
					  $GalaxyRowUser['onlinetime'] > (time()-60 * 60 * 24 * 28)) {
				$StatusLabel = "<span class=\"inactive\">".$lang['inactif_7_shortcut']."</span>";
				$StatusOpen  = "<span class=\"inactive\">";
			} elseif ($GalaxyRowUser['onlinetime'] < (time()-60 * 60 * 24 * 28)) {
				$StatusLabel = "<span class=\"inactive\">".$lang['inactif_7_shortcut']."</span><span class=\"longinactive\"> ".$lang['inactif_28_shortcut']."</span>";
				$StatusOpen  = "<span class=\"longinactive\">";
			} elseif ($RowUserLevel < $CurrentPoints AND
					  $NoobProt == 1 AND
					  $NoobTime * 1000 > $RowUserPoints) {
				$StatusLabel = "<span class=\"noob\">".$lang['weak_player_shortcut']."</span>";
				$StatusOpen  = "<span class=\"noob\">";
			} elseif ($RowUserPoints > $CurrentLevel AND
					  $NoobProt == 1 AND
					  $NoobTime * 1000 > $CurrentPoints) {
				$StatusLabel = $lang['strong_player_shortcut'];
				$StatusOpen  = "<span class=\"strong\">";
			} else {
				$StatusLabel = "";
				$StatusOpen  = "";
			}
			$PlayerRank = isset($User2Points['total_rank']) ? $User2Points['total_rank'] : '';
			if ($StatusLabel != '') {
				$StatusPrefix = "<font color=\"white\">(</font>";
				$StatusSuffix = "<font color=\"white\">)</font>";
			}
			if ($StatusLabel == '') {
				$StatusPrefix = "";
				$StatusSuffix = "";
			}
			$admin = "";
			if ($GalaxyRowUser['authlevel'] == LEVEL_ADMIN) {
				$admin = "<font color=\"red\"><blink>A</blink></font>";
			} else if ($GalaxyRowUser['authlevel'] == LEVEL_OPERATOR) {
				$admin = "<font color=\"lime\"><blink>O</blink></font>";
			} else if ($GalaxyRowUser['authlevel'] == LEVEL_MODERATOR) {
				$admin = "<font color=\"skyblue\"><blink>M</blink></font>";
			}
			$StatsStart = isset($User2Points['total_rank']) ? $User2Points['total_rank'] : 1;
			if (strlen($StatsStart) < 3) {
				$StatsStart = 1;
			} else {
				$StatsStart = (floor( $User2Points['total_rank'] / 100 ) * 100) + 1;
			}
			$Result .= "<a style=\"cursor: pointer;\"";
			$Result .= " onmouseover='return overlib(\"";
			$Result .= "<table width=190>";
			$Result .= "<tr>";
			$Result .= "<td class=c colspan=2>".$lang['Player']." ".e($GalaxyRowUser['username'])." ".$lang['Place']." ".$PlayerRank."</td>";
			$Result .= "</tr><tr>";
			if ($GalaxyRowUser['id'] != $user['id']) {
				$Result .= "<td><a href=messages.php?mode=write&id=".$GalaxyRowUser['id'].">".$lang['gl_sendmess']."</a></td>";
				$Result .= "</tr><tr>";
				$Result .= "<td><a href=buddy.php?a=2&u=".$GalaxyRowUser['id'].">".$lang['gl_buddyreq']."</a></td>";
				$Result .= "</tr><tr>";
			}
			$Result .= "<td><a href=stat.php?who=player&start=".$StatsStart.">".$lang['gl_stats']."</a></td>";
			$Result .= "</tr>";
			$Result .= "</table>\"";
			$Result .= ", STICKY, MOUSEOFF, DELAY, 750, CENTER, OFFSETX, -40, OFFSETY, -40 );'";
			$Result .= " onmouseout='return nd();'>";
			$Result .= $StatusOpen;
			$Result .= $GalaxyRowUser["username"]."</span>";
			$Result .= $StatusPrefix;
			$Result .= $StatusOpen;
			$Result .= $StatusLabel;
			$Result .= $StatusSuffix." ".$admin;
			$Result .= "</span></a>";
		}
	}
	
	$Result .= "</th>";

	return $Result;
}

?>