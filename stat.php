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

	includeLang('stat');

	$parse = $lang;

/**
 * Rank movement since the previous statistics update.
 */
function FormatRankChange(int $oldRank, int $currentRank): string
{
	$change = ($oldRank > 0 && $currentRank > 0) ? $oldRank - $currentRank : 0;
	if ($change > 0) {
		return "<font color=\"green\">+" . $change . "</font>";
	}
	if ($change < 0) {
		return "<font color=\"red\">" . $change . "</font>";
	}
	return "<font color=\"#87CEEB\">*</font>";
}
	$who   = (isset($_POST['who']))   ? $_POST['who']   : (isset($_GET['who']) ? $_GET['who'] : '');
	if (!isset($who)) {
		$who   = 1;
	}
	$type   = (isset($_POST['type']))   ? $_POST['type']   : (isset($_GET['type']) ? $_GET['type'] : 1);
	$range = max(1, (int) ($_POST['range'] ?? $_GET['range'] ?? 1));
	$type = is_scalar($type) && in_array((string) $type, ['1', '2', '3', '4', '5'], true) ? (int) $type : 1;
	$offset = intdiv($range - 1, 100) * 100;

	$parse['who']    = "<option value=\"1\"". (($who == "1") ? " SELECTED" : "") .">". $lang['stat_player'] ."</option>";
	$parse['who']   .= "<option value=\"2\"". (($who == "2") ? " SELECTED" : "") .">". $lang['stat_allys']  ."</option>";

	$parse['type']   = "<option value=\"1\"". (($type == "1") ? " SELECTED" : "") .">". $lang['stat_main']     ."</option>";
	$parse['type']  .= "<option value=\"2\"". (($type == "2") ? " SELECTED" : "") .">". $lang['stat_fleet']    ."</option>";
	$parse['type']  .= "<option value=\"3\"". (($type == "3") ? " SELECTED" : "") .">". $lang['stat_research'] ."</option>";
	$parse['type']  .= "<option value=\"4\"". (($type == "4") ? " SELECTED" : "") .">". $lang['stat_building'] ."</option>";
	$parse['type']  .= "<option value=\"5\"". (($type == "5") ? " SELECTED" : "") .">". $lang['stat_defenses'] ."</option>";

	if       ($type == 1) {
		$Order   = "total_points";
		$Points  = "total_points";
		$Counts  = "total_count";
		$Rank    = "total_rank";
		$OldRank = "total_old_rank";
	} elseif ($type == 2) {
		$Order   = "fleet_points";
		$Points  = "fleet_points";
		$Counts  = "fleet_count";
		$Rank    = "fleet_rank";
		$OldRank = "fleet_old_rank";
	} elseif ($type == 3) {
		$Order   = "tech_count";
		$Points  = "tech_points";
		$Counts  = "tech_count";
		$Rank    = "tech_rank";
		$OldRank = "tech_old_rank";
	} elseif ($type == 4) {
		$Order   = "build_points";
		$Points  = "build_points";
		$Counts  = "build_count";
		$Rank    = "build_rank";
		$OldRank = "build_old_rank";
	} elseif ($type == 5) {
		$Order   = "defs_points";
		$Points  = "defs_points";
		$Counts  = "defs_count";
		$Rank    = "defs_rank";
		$OldRank = "defs_old_rank";
	}

	$LastPage = 0;
	if ($who == 2) {
		$MaxAllys = Database::fetch("SELECT COUNT(*) AS `count` FROM {{table}} WHERE 1;", 'alliance');
		if ($MaxAllys['count'] > 100) {
			$LastPage = floor($MaxAllys['count'] / 100);
		}
		$parse['range'] = "";
		for ($Page = 0; $Page <= $LastPage; $Page++) {
			$PageValue      = ($Page * 100) + 1;
			$PageRange      = $PageValue + 99;
			$parse['range'] .= "<option value=\"". $PageValue ."\"". (($range == $PageValue) ? " SELECTED" : "") .">". $PageValue ."-". $PageRange ."</option>";
		}

		$parse['stat_header'] = $MustacheEngine->render(gettemplate('stat_alliancetable_header'), $parse);

        $query = Database::query(
            "SELECT s.id_owner, s.`{$Order}` AS points, s.`{$Rank}` AS current_rank, s.`{$OldRank}` AS old_rank,
                    a.ally_tag, a.ally_name, a.ally_members
             FROM {{table}}statpoints AS s
             LEFT JOIN {{table}}alliance AS a ON a.id = s.id_owner
             WHERE s.stat_type = 2 AND s.stat_code = 1
             ORDER BY s.`{$Order}` DESC LIMIT ?, 100",
            '', [$offset]
        );
		$start = $offset + 1;
		$parse['stat_date'] = $game_config['stats'] ?? '';
		$parse['stat_values'] = "";
		while ($StatRow = $query->fetch(PDO::FETCH_ASSOC)) {
			$parse['ally_rank']           = $start;
			$parse['ally_rankplus']       = FormatRankChange((int) $StatRow['old_rank'], (int) $StatRow['current_rank']);
			$parse['ally_tag']            = ($StatRow['ally_tag'] ?? '');
			$parse['ally_name']           = ($StatRow['ally_name'] ?? '');
			$parse['ally_mes']            = '';
			$parse['ally_members']        = ($StatRow['ally_members'] ?? 0);
			$parse['ally_points']         = pretty_number( $StatRow['points'] );
			$parse['ally_members_points'] = pretty_number(floor($StatRow['points'] / max(1, (int) $StatRow['ally_members'])));

			$parse['stat_values'] .= $MustacheEngine->render(gettemplate('stat_alliancetable'), $parse);
			$start++;
		}
	} else {
		$start = 1;
		if ($game_config['users_amount'] > 100) {
			$LastPage = floor($game_config['users_amount']  / 100);
		}
		$parse['range'] = "";
		for ($Page = 0; $Page <= $LastPage; $Page++) {
			$PageValue      = ($Page * 100) + 1;
			$PageRange      = $PageValue + 99;
			$parse['range'] .= "<option value=\"". $PageValue ."\"". (($range == $PageValue) ? " SELECTED" : "") .">". $PageValue ."-". $PageRange ."</option>";
		}

		$parse['stat_header'] = $MustacheEngine->render(gettemplate('stat_playertable_header'), $parse);

        $query = Database::query(
            "SELECT s.`{$Order}` AS points, s.`{$Rank}` AS current_rank, s.`{$OldRank}` AS old_rank, s.stat_date,
                    u.username, u.id, u.ally_name
             FROM {{table}}statpoints AS s
             LEFT JOIN {{table}}users AS u ON s.id_owner = u.id
             WHERE s.stat_type = 1 AND s.stat_code = 1
             ORDER BY s.`{$Order}` DESC LIMIT ?, 100",
            '', [$offset]
        );
        $start = $offset;
		$start++;
		
		$parse['stat_values'] = "";
		$StatDate = "";
		while ($StatRow = $query->fetch(PDO::FETCH_ASSOC)) {
			$parse['stat_date']       = date("d M Y - H:i:s", $StatRow['stat_date']);
			$parse['player_rank']     = $start;

			$parse['player_rankplus'] = FormatRankChange((int) $StatRow['old_rank'], (int) $StatRow['current_rank']);
			if ($StatRow['id'] == $user['id']) {
				$parse['player_name']     = "<font color=\"lime\">".htmlspecialchars($StatRow['username'] ?? '')."</font>";
			} else {
				$parse['player_name']     = htmlspecialchars($StatRow['username'] ?? '');
			}
			$parse['player_mes']      = "<a href=\"messages.php?mode=write&id=" . (int) $StatRow['id'] . "\"><img src=\"skins/epicblue/img/m.gif\" border=\"0\" alt=\"". $lang['Ecrire'] ."\" /></a>";
			if ($StatRow['ally_name'] == $user['ally_name']) {
				$parse['player_alliance'] = "<font color=\"#33CCFF\">".htmlspecialchars($StatRow['ally_name'] ?? '')."</font>";
			} else {
				$parse['player_alliance'] = htmlspecialchars($StatRow['ally_name'] ?? '');
			}
			$parse['player_points']   = pretty_number( $StatRow['points'] );
			$parse['stat_values']    .= $MustacheEngine->render(gettemplate('stat_playertable'), $parse);
			$StatDate = date("d/m/y H:i:s", $StatRow['stat_date']);
			$start++;
		}
		$parse['stat_date']   = $StatDate;
	}

	$page = $MustacheEngine->render( gettemplate('stat_body'), $parse );

	display($page, $lang['stat_title']);

// -----------------------------------------------------------------------------------------------------------
// History version
// 1.0 - Réécriture module
