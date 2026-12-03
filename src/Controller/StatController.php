<?php

// Page code moved from stat.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

final class StatController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $game_config, $MustacheEngine;

        Language::load('stat');

        	$parse = $lang;


        	$who   = (int) ($_POST['who'] ?? $_GET['who'] ?? 1);
        	if ($who !== 2) {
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
        		$MaxAllys = Database::fetch("SELECT COUNT(*) AS `count` FROM {{table}} WHERE universe_id = {{universe}} AND 1;", 'alliance');
        		if ($MaxAllys['count'] > 100) {
        			$LastPage = floor($MaxAllys['count'] / 100);
        		}
        		$parse['range'] = "";
        		for ($Page = 0; $Page <= $LastPage; $Page++) {
        			$PageValue      = ($Page * 100) + 1;
        			$PageRange      = $PageValue + 99;
        			$parse['range'] .= "<option value=\"". $PageValue ."\"". (($range == $PageValue) ? " SELECTED" : "") .">". $PageValue ."-". $PageRange ."</option>";
        		}

        		$parse['stat_header'] = $MustacheEngine->render(Template::get('stat_alliancetable_header'), $parse);

                $query = Database::query(
                    "SELECT s.id_owner, s.`{$Order}` AS points, s.`{$Rank}` AS current_rank, s.`{$OldRank}` AS old_rank,
                    a.ally_tag, a.ally_name, a.ally_members
             FROM {{table}}statpoints AS s
             LEFT JOIN {{table}}alliance AS a ON a.id = s.id_owner
             WHERE s.universe_id = {{universe}} AND s.stat_type = 2 AND s.stat_code = 1
             ORDER BY s.`{$Order}` DESC, s.id_owner LIMIT ?, 100",
                    '', [$offset]
                );
        		$start = $offset + 1;
        		$parse['stat_date'] = $game_config['stats'] ?? '';
        		$parse['stat_values'] = "";
        		while ($StatRow = $query->fetch(PDO::FETCH_ASSOC)) {
        			$parse['ally_rank']           = $start;
        			$parse['ally_rankplus']       = self::FormatRankChange((int) $StatRow['old_rank'], (int) $StatRow['current_rank']);
        			$parse['ally_tag']            = ($StatRow['ally_tag'] ?? '');
        			$parse['ally_name']           = ($StatRow['ally_name'] ?? '');
        			$parse['ally_mes']            = '';
        			$parse['ally_members']        = ($StatRow['ally_members'] ?? 0);
        			$parse['ally_points']         = Format::number( $StatRow['points'] );
        			$parse['ally_members_points'] = Format::number(floor($StatRow['points'] / max(1, (int) $StatRow['ally_members'])));

        			$parse['stat_values'] .= $MustacheEngine->render(Template::get('stat_alliancetable'), $parse);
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

        		$parse['stat_header'] = $MustacheEngine->render(Template::get('stat_playertable_header'), $parse);

                $query = Database::query(
                    "SELECT s.`{$Order}` AS points, s.`{$Rank}` AS current_rank, s.`{$OldRank}` AS old_rank, s.stat_date,
                    u.username, u.id, u.ally_name
             FROM {{table}}statpoints AS s
             LEFT JOIN {{table}}users AS u ON s.id_owner = u.id
             WHERE s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1
             ORDER BY s.`{$Order}` DESC, s.id_owner LIMIT ?, 100",
                    '', [$offset]
                );
                $start = $offset;
        		$start++;

        		$parse['stat_values'] = "";
        		$StatDate = "";
        		while ($StatRow = $query->fetch(PDO::FETCH_ASSOC)) {
        			$parse['stat_date']       = date("d M Y - H:i:s", $StatRow['stat_date']);
        			$parse['player_rank']     = $start;

        			$parse['player_rankplus'] = self::FormatRankChange((int) $StatRow['old_rank'], (int) $StatRow['current_rank']);
        			if ($StatRow['id'] == $user['id']) {
        				$parse['player_name']     = "<font color=\"lime\">".htmlspecialchars($StatRow['username'] ?? '')."</font>";
        			} else {
        				$parse['player_name']     = htmlspecialchars($StatRow['username'] ?? '');
        			}
        			$parse['player_mes']      = "<a href=\"index.php?page=messages&mode=write&id=" . (int) $StatRow['id'] . "\"><img src=\"" . DEFAULT_SKINPATH . "img/m.gif\" border=\"0\" alt=\"". $lang['Write_message'] ."\" /></a>";
        			if ($StatRow['ally_name'] == $user['ally_name']) {
        				$parse['player_alliance'] = "<font color=\"#33CCFF\">".htmlspecialchars($StatRow['ally_name'] ?? '')."</font>";
        			} else {
        				$parse['player_alliance'] = htmlspecialchars($StatRow['ally_name'] ?? '');
        			}
        			$parse['player_points']   = Format::number( $StatRow['points'] );
        			$parse['stat_values']    .= $MustacheEngine->render(Template::get('stat_playertable'), $parse);
        			$StatDate = date("d/m/y H:i:s", $StatRow['stat_date']);
        			$start++;
        		}
        		$parse['stat_date']   = $StatDate;
        	}

        	$page = $MustacheEngine->render( Template::get('stat_body'), $parse );

        	Page::display($page, $lang['stat_title']);
        
    }

    /**
 * Rank movement since the previous statistics update.
 */
    private static function FormatRankChange(int $oldRank, int $currentRank): string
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
}
