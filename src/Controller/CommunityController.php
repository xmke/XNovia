<?php

// Pages about the other players. Values come from requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use PDO;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\BannerImage;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Buddies, rankings, records, forum banner, officers and merchant. */
final class CommunityController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        $this->stat();
    }

    /** Buddy list and buddy requests (a: 1 requests, 2 new request; e: 1 own requests). */
    public function buddy(): void
    {
        global $user, $lang;
        Language::load('buddy');
        $a = $_GET['a'] ?? '';
        $e = $_GET['e'] ?? '';
        $u = isset($_GET['u']) ? intval($_GET['u']) : 0;
        if (($_GET['s'] ?? '') == 1 && isset($_GET['bid'])) {
            // Remove an entry (a received request is accepted unless a is 1).
            Csrf::requireToken();
            $bid = $_GET['bid'];
            $buddy = Database::fetch('SELECT owner, sender, active FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
            $delete = static fn () => Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
            if (($buddy['owner'] ?? null) == $user['id']) {
                if ($buddy['active'] == 0 && $a != 1) {
                    Database::query('UPDATE {{table}} SET `active` = \'1\' WHERE universe_id = {{universe}} AND `id` = ?;', 'buddy', [$bid]);
                } elseif ($buddy['active'] == 0 || $buddy['active'] == 1) {
                    $delete();
                }
            } elseif (($buddy['sender'] ?? null) == $user['id']) {
                $delete();
            }
        } elseif (isset($_POST['s']) && $_POST['s'] == 3 && $_POST['a'] == 1 && $_POST['e'] == 1 && isset($_POST['u'])) {
            // New buddy request.
            $uid = $user['id'];
            $u = intval($_POST['u']);
            // Same checks as the request form: another player of the universe.
            if ($u == $uid) {
                Page::message($lang['You_cannot_ask_yourself_for_a_request'], $lang['Buddy_request']);
            }
            if (Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$u]) === null) {
                \Xmke\Xnova\Http\Request::abort(404);
            }
            if (Database::fetch('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND (sender=? AND owner=? OR sender=? AND owner=?)', 'buddy', [$uid, $u, $u, $uid])) {
                Page::message($lang['A_request_exists_already_for_this_user'], $lang['Buddy_request']);
            }
            $text = is_string($_POST['text'] ?? '') ? ($_POST['text'] ?? '') : '';
            if (mb_strlen($text, 'UTF-8') > 5000) {
                Page::message($lang['buddy_text_too_long'], $lang['sys_error_title']);
            }
            Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, sender=?, owner=?, active=0, text=?', 'buddy', [$uid, $u, strip_tags($text)]);
            Page::message($lang['Request_sent'], $lang['Buddy_request']);
        }
        if ($a == 2 && $u > 0) {
            // Message of the buddy request.
            $u = Database::fetch('SELECT id, username FROM {{table}} WHERE universe_id = {{universe}} AND id=?', 'users', [$u]);
            if ($u !== null && $u['id'] != $user['id']) {
                Page::display(Template::render('buddy_request', array_replace($lang, ['id' => (int) $u['id'], 'username' => $u['username']])), 'buddy');
            } elseif ($u !== null) {
                Page::message($lang['You_cannot_ask_yourself_for_a_request'], $lang['Buddy_request']);
            }
        }
        if ($a == 1) {
            $where = $e == 1 ? 'WHERE b.universe_id = {{universe}} AND active=0 AND sender=?' : 'WHERE b.universe_id = {{universe}} AND active=0 AND owner=?';
            $params = [$user['id']];
        } else {
            $where = 'WHERE b.universe_id = {{universe}} AND active=1 AND (sender=? OR owner=?)';
            $params = [$user['id'], $user['id']];
        }
        $presence = $a == 1 ? 'b.text' : 'u.onlinetime';
        $buddies = Database::fetchAll(
            "SELECT b.id AS buddy_id, {$presence}, u.id, u.username, u.galaxy, u.system, u.planet, u.ally_id, u.ally_name
     FROM {{table}}buddy AS b
     JOIN {{table}}users AS u ON u.id = CASE WHEN b.owner = ? THEN b.sender ELSE b.owner END AND u.universe_id = {{universe}}
     {$where}",
            '', [$user['id'], ...$params]
        );
        $rows = [];
        foreach ($buddies as $u) {
            $row = ['index' => count($rows) + 1, 'buddy_id' => (int) $u['buddy_id'], 'id' => (int) $u['id'], 'username' => $u['username'], 'ally_id' => (int) $u['ally_id'],
                'ally_name' => $u['ally_name'], 'galaxy' => (int) $u['galaxy'], 'system' => (int) $u['system'], 'planet' => (int) $u['planet']];
            if ($a == 1) {
                $row['text'] = nl2br(Html::escape($u['text']));
            } else {
                [$row['online_color'], $row['online_label']] = match (true) {
                    $u['onlinetime'] + 60 * 10 >= time() => ['lime', $lang['On']],
                    $u['onlinetime'] + 60 * 20 >= time() => ['yellow', $lang['15_min']],
                    default => ['red', $lang['Off']],
                };
            }
            $rows[] = $row;
        }
        Page::display(Template::render('buddy', array_replace($lang, [
            'title' => $a == 1 ? ($e == 1 ? $lang['My_requests'] : $lang['Anothers_requests']) : $lang['Buddy_list'], 'list' => $a === '',
            'requests' => $a == 1, 'own' => $a == 1 && $e == 1, 'received' => $a == 1 && $e != 1, 'friend' => $a != 1, 'rows' => $rows,
            'has_rows' => $rows !== [], 'csrf_query' => Csrf::query(),
        ])), $lang['Buddy_list'], false);
    }

    public function stat(): void
    {
        global $user, $lang, $game_config;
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

        	$options = static fn (array $labels, $current): array => array_map(
        		static fn ($value): array => ['value' => $value, 'label' => $labels[$value], 'selected' => $current == $value],
        		array_keys($labels)
        	);
        	$parse['who_options']  = $options([1 => $lang['stat_player'], 2 => $lang['stat_allys']], $who);
        	$parse['type_options'] = $options([1 => $lang['stat_main'], 2 => $lang['stat_fleet'], 3 => $lang['stat_research'], 4 => $lang['stat_building'], 5 => $lang['stat_defenses']], $type);

        	$column  = ['total', 'fleet', 'tech', 'build', 'defs'][$type - 1];
        	$Order   = $type == 3 ? 'tech_count' : $column . '_points';
        	$Rank    = $column . '_rank';
        	$OldRank = $column . '_old_rank';
        	// Pages of 100 players or alliances.
        	$total = $who == 2 ? Database::fetch("SELECT COUNT(*) AS `count` FROM {{table}} WHERE universe_id = {{universe}} AND 1;", 'alliance')['count'] : $game_config['users_amount'];
        	$ranges = [];
        	for ($Page = 0; $Page <= ($total > 100 ? floor($total / 100) : 0); $Page++) {
        		$ranges[$Page * 100 + 1] = ($Page * 100 + 1) . '-' . ($Page * 100 + 100);
        	}
        	$parse['range_options'] = $options($ranges, $range);

        	if ($who == 2) {
        		$parse['stat_header'] = Template::render('stat_alliancetable_header', $parse);

                $query = Database::query(
                    "SELECT s.id_owner, s.`{$Order}` AS points, s.`{$Rank}` AS current_rank, s.`{$OldRank}` AS old_rank,
                    a.ally_tag, a.ally_name, a.ally_members
             FROM {{table}}statpoints AS s
             LEFT JOIN {{table}}alliance AS a ON a.id = s.id_owner AND a.universe_id = s.universe_id
             WHERE s.universe_id = {{universe}} AND s.stat_type = 2 AND s.stat_code = 1
             ORDER BY s.`{$Order}` DESC, s.id_owner LIMIT ?, 100",
                    '', [$offset]
                );
        		$start = $offset + 1;
        		$parse['stat_date'] = $game_config['stats'] ?? '';
        		$parse['stat_values'] = "";
        		while ($StatRow = $query->fetch(PDO::FETCH_ASSOC)) {
        			$parse['ally_rank']           = $start;
        			$parse = self::FormatRankChange((int) $StatRow['old_rank'], (int) $StatRow['current_rank']) + $parse;
        			$parse['ally_tag']            = ($StatRow['ally_tag'] ?? '');
        			$parse['ally_name']           = ($StatRow['ally_name'] ?? '');
        			$parse['ally_mes']            = '';
        			$parse['ally_members']        = ($StatRow['ally_members'] ?? 0);
        			$parse['ally_points']         = Format::number( $StatRow['points'] );
        			$parse['ally_members_points'] = Format::number(floor($StatRow['points'] / max(1, (int) $StatRow['ally_members'])));

        			$parse['stat_values'] .= Template::render('stat_alliancetable', $parse);
        			$start++;
        		}
        	} else {
        		$parse['stat_header'] = Template::render('stat_playertable_header', $parse);

                $query = Database::query(
                    "SELECT s.`{$Order}` AS points, s.`{$Rank}` AS current_rank, s.`{$OldRank}` AS old_rank, s.stat_date,
                    u.username, u.id, u.ally_name
             FROM {{table}}statpoints AS s
             LEFT JOIN {{table}}users AS u ON s.id_owner = u.id AND s.universe_id = u.universe_id
             WHERE s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1
             ORDER BY s.`{$Order}` DESC, s.id_owner LIMIT ?, 100",
                    '', [$offset]
                );
                $start = $offset + 1;

        		$parse['stat_values'] = "";
        		$StatDate = "";
        		while ($StatRow = $query->fetch(PDO::FETCH_ASSOC)) {
        			$parse['stat_date']       = date("d M Y - H:i:s", $StatRow['stat_date']);
        			$parse['player_rank']     = $start;

        			$parse = self::FormatRankChange((int) $StatRow['old_rank'], (int) $StatRow['current_rank']) + $parse;
        			$parse['own']             = $StatRow['id'] == $user['id'];
        			$parse['player_name']     = $StatRow['username'] ?? '';
        			$parse['player_id']       = (int) $StatRow['id'];
        			$parse['same_ally']       = $StatRow['ally_name'] == $user['ally_name'];
        			$parse['player_alliance'] = $StatRow['ally_name'] ?? '';
        			$parse['player_points']   = Format::number( $StatRow['points'] );
        			$parse['stat_values']    .= Template::render('stat_playertable', $parse);
        			$StatDate = date("d/m/y H:i:s", $StatRow['stat_date']);
        			$start++;
        		}
        		$parse['stat_date']   = $StatDate;
        	}

        	$page = Template::render('stat_body', $parse );

        	Page::display($page, $lang['stat_title']);
        
    }

    /** Rank movement since the previous statistics update. */
    private static function FormatRankChange(int $oldRank, int $currentRank): array
    {
    	$change = ($oldRank > 0 && $currentRank > 0) ? $oldRank - $currentRank : 0;
    	return ['rank_up' => $change > 0 ? $change : false, 'rank_down' => $change < 0 ? $change : false, 'rank_same' => $change === 0];
    }

    /** Rendered records of one universe in one language (the page holds player names and translated text). */
    public static function cacheFile(int $universe, string $language): string
    {
        return ROOT_PATH . 'cache/records-' . $universe . '-' . $language . '.json';
    }

    /** Best level or number of each element in the universe and its holders, cached 6 hours. */
    public function records(): void
    {
        global $lang, $resource;
        $cacheFile = self::cacheFile(\Xmke\Xnova\Core\Universe::id(), Language::current());
        Language::load('records');
        $parse = [];
        if (is_file($cacheFile) && is_readable($cacheFile) && time() - filemtime($cacheFile) <= 21600) {
            $parse = \Xmke\Xnova\Common\JsonArray::decode((string) file_get_contents($cacheFile));
        }
        if ($parse === []) {
            $parse['rec_title'] = $lang['rec_title'];
            foreach (['building' => ['rec_build', 'rec_level'], 'buildspe' => ['rec_specb', 'rec_level'], 'research' => ['rec_techn', 'rec_level'], 'fleet' => ['rec_fleet', 'rec_quantity'], 'defenses' => ['rec_defes', 'rec_quantity']] as $key => [$section, $level]) {
                $parse[$key] = Template::render('records_section_header', ['section' => $lang[$section], 'player' => $lang['rec_playe'], 'level' => $lang[$level]]);
            }
            $players = 'IF(COUNT(DISTINCT u.username)<=10,GROUP_CONCAT(DISTINCT u.username ORDER BY u.username DESC SEPARATOR ", "),"Plus de 10 joueurs ont ce record") AS players';
            foreach ($lang['tech'] as $element => $elementName) {
                if (empty($elementName) || empty($resource[$element]) || ($element >= 600 || $element < 0)) {
                    continue;
                }
                $column = $resource[$element];
                if ($element >= 100 && $element < 200) {
                    $record = Database::fetch(sprintf('SELECT %2$s, t.%1$s AS level FROM {{table}}users AS u JOIN {{table}}users_tech AS t ON u.id = t.uid AND t.universe_id = u.universe_id
                        WHERE u.universe_id = {{universe}} AND t.%1$s = (SELECT MAX(t2.%1$s) FROM {{table}}users_tech AS t2 WHERE t2.universe_id = {{universe}}) AND t.%1$s > 0
                        GROUP BY t.%1$s ORDER BY players ASC', $column, $players), '');
                } else {
                    // Buildings are in planets, ships in planets_ships, defenses in planets_defense.
                    $units = match (true) {
                        in_array($column, PlanetUnits::SHIPS, true) => PlanetUnits::SHIPS_TABLE,
                        in_array($column, PlanetUnits::DEFENSES, true) => PlanetUnits::DEFENSE_TABLE,
                        default => null,
                    };
                    $join = $units === null ? '' : " JOIN {{table}}{$units} AS x ON x.planet_id = p.id";
                    $join2 = $units === null ? '' : " JOIN {{table}}{$units} AS x2 ON x2.planet_id = p2.id";
                    $record = Database::fetch(sprintf(
                        'SELECT ' . $players . ', %2$s.%1$s AS level FROM {{table}}users AS u JOIN {{table}}planets AS p ON (u.id=p.id_owner)' . $join . ' ' .
                        'WHERE u.universe_id = {{universe}} AND p.universe_id = {{universe}} AND %2$s.%1$s=(SELECT MAX(%3$s.%1$s) FROM {{table}}planets AS p2' . $join2 . ' WHERE p2.universe_id = {{universe}}) AND %2$s.%1$s>0 ' .
                        'GROUP BY %2$s.%1$s ORDER BY players ASC', $column, $units === null ? 'p' : 'x', $units === null ? 'p2' : 'x2'), '');
                }
                $data = ['element' => $elementName, 'winner' => !empty($record['players']) ? $record['players'] : '-', 'count' => isset($record['level']) ? intval($record['level']) : 0];
                $section = match (true) {
                    $element < 40 || $element == 44 => 'building',
                    $element < 100 => 'buildspe',
                    $element < 200 => 'research',
                    $element < 400 => 'fleet',
                    $element != 407 && $element != 408 => 'defenses',
                    default => null,
                };
                if ($section === 'fleet' || $section === 'defenses') {
                    $data['count'] = number_format(intval($data['count']), 0, ',', '.');
                }
                if ($section !== null) {
                    $parse[$section] .= Template::render('records_section_rows', $data);
                }
            }
            if (is_writable(dirname($cacheFile)) && (!is_file($cacheFile) || is_writable($cacheFile))) {
                file_put_contents($cacheFile, \Xmke\Xnova\Common\JsonArray::encode($parse), LOCK_EX);
            }
        }
        Page::display(Template::render('records_body', $parse), $lang['rec_title']);
    }

    /** Forum banner of a player (PNG image), from any page: the universe comes with the link. */
    public function banner(): void
    {
        define('FONT_FILE', ROOT_PATH . 'scripts/resources/fonts/visitor/visitor.ttf');
        define('BACKGROUND_FILE', ROOT_PATH . 'scripts/resources/backgrounds/default.png');
        define('TIMEZONE', 'Europe/Paris');
        date_default_timezone_set(TIMEZONE);
        if (!isset($_GET['id'])) {
            header('HTTP/1.1 412 Precondition Failed');
            die();
        }
        $id = (int) $_GET['id'];
        // Banners of older links (no universe) belong to the first universe.
        $universe = \Xmke\Xnova\Lobby\Universes::find(max(1, (int) ($_GET['universe'] ?? 1)));
        if ($universe === null) {
            \Xmke\Xnova\Http\Request::abort(404);
        }
        \Xmke\Xnova\Core\Universe::set((int) $universe['id']);
        $data = Database::fetch(
            'SELECT users.username AS username, stats.build_points AS build_points, stats.fleet_points AS fleet_points, stats.tech_points AS tech_points, stats.total_points AS total_points
             FROM {{table}}users AS users
             LEFT JOIN {{table}}statpoints AS stats ON stats.id_owner=users.id AND stats.universe_id = {{universe}} AND stats.stat_type = 1
             WHERE users.universe_id = {{universe}} AND users.id=?', '', [$id]);
        if ($data === null) {
            \Xmke\Xnova\Http\Request::abort(404);
        }
        if (!function_exists('imageftbbox') || !function_exists('imagettftext') || !is_readable(FONT_FILE)) {
            if (!is_readable(BACKGROUND_FILE)) {
                \Xmke\Xnova\Http\Request::abort(503);
            }
            header('Content-Type: image/png');
            readfile(BACKGROUND_FILE);
            exit;
        }
        $color = [BannerImage::COLOR_RED => 0xEF, BannerImage::COLOR_GREEN => 0xEF, BannerImage::COLOR_BLUE => 0xEF];
        $points = static fn ($number) => number_format($number ?? 0, 0, ',', '.');
        $image = (new BannerImage())
            ->setBackground(BACKGROUND_FILE)
            ->addText('XNova:Legacies', 24, FONT_FILE, 5, 37, 0, $color)
            ->addText($data['username'], 24, FONT_FILE, 250, 37, 0, $color);
        // Points: label and value, on two columns of two lines.
        foreach ([['Buildings:', 'build_points', 5, 100, 50], ['Fleets:', 'fleet_points', 5, 100, 70], ['Technologies:', 'tech_points', 205, 320, 50], ['Total:', 'total_points', 205, 320, 70]] as [$label, $column, $x, $valueX, $y]) {
            $image->addText($label, 14, FONT_FILE, $x, $y, 0, $color)->addText($points($data[$column]), 14, FONT_FILE, $valueX, $y, 0, $color);
        }
        header('Content-type: image/png');
        echo $image->render();
    }

    /** Officers: recruitment with officer points (one point by level). */
    public function officers(): void
    {
        global $user, $lang, $resource, $reslist, $game_config;
        if ((int) ($game_config['enable_officers'] ?? 1) !== 1) {
            \Xmke\Xnova\Http\Request::abort(403);
        }
        $user = Player::withTechnology($user);
        Language::load('officers');
        // A negative point balance goes back to 0.
        if ($user['rpg_points'] < 0) {
            Database::query('UPDATE {{table}} SET `rpg_points` = 0 WHERE `player_id` = ?', 'users_rpg', [$user['id']]);
        }
        if (($_GET['mode'] ?? null) == 2) {
            Csrf::requireToken();
            $Message = $lang['NoPoints'];
            if ($user['rpg_points'] > 0) {
                $Message = null;
                $Selected = (int) ($_GET['offi'] ?? 0);
                if (in_array($Selected, $reslist['officer'])) {
                    $Result = \Xmke\Xnova\Game\TechTree::officerStatus($user, $Selected);
                    if ($Result == 1) {
                        // One point buys one level, even with concurrent requests: the row must
                        // still hold the point and the level read above.
                        $officer = Database::identifier($resource[$Selected]);
                        $spyBonus = $Selected == 610 ? 5 : 0;
                        $computerBonus = $Selected == 611 ? 3 : 0;
                        $CurrentUser = $user;
                        $recruited = Database::transaction(static function () use ($officer, $CurrentUser, $Selected, $resource, $spyBonus, $computerBonus): bool {
                            $updated = Database::query(
                                "UPDATE {{table}} SET `rpg_points` = `rpg_points` - 1, {$officer} = {$officer} + 1
                                 WHERE `player_id` = ? AND `rpg_points` >= 1 AND {$officer} = ?",
                                'users_rpg', [$CurrentUser['id'], (int) $CurrentUser[$resource[$Selected]]]
                            );
                            if ($updated->rowCount() !== 1) {
                                return false;
                            }
                            if ($spyBonus + $computerBonus > 0) {
                                Database::query('UPDATE {{table}} SET `spy_tech` = `spy_tech` + ?, `computer_tech` = `computer_tech` + ? WHERE universe_id = {{universe}} AND `uid` = ?', 'users_tech', [$spyBonus, $computerBonus, $CurrentUser['id']]);
                            }
                            return true;
                        });
                        if ($recruited) {
                            // Geologist, engineer, storekeeper: production computed again by the background worker.
                            \Xmke\Xnova\Game\Planet\ResourceUpdate::invalidatePlayer((int) $user['id']);
                            $user[$resource[$Selected]] += 1;
                            $user['rpg_points'] -= 1;
                            $user['spy_tech'] += $spyBonus;
                            $user['computer_tech'] += $computerBonus;
                        }
                        $Message = $recruited ? $lang['OffiRecrute'] : $lang['Noob'];
                    } elseif ($Result == -1) {
                        $Message = $lang['Maxlvl'];
                    } elseif ($Result == 0) {
                        $Message = $lang['Noob'];
                    }
                }
            }
            Page::display(Template::render('message_body', ['title' => $lang['Officer'], 'mes' => $Message]), $lang['Officer']);
        }
        $rows = '';
        for ($Officer = 601; $Officer <= 615; $Officer++) {
            $Result = \Xmke\Xnova\Game\TechTree::officerStatus($user, $Officer);
            if ($Result != 0) {
                $rows .= Template::render('officers_rows', [
                    'off_id' => $Officer, 'off_tx_lvl' => $lang['off_tx_lvl'], 'off_lvl' => $user[$resource[$Officer]], 'off_desc' => $lang['Desc'][$Officer],
                    'off_buy' => $Result == 1, 'off_link' => $Result == 1 ? $lang['link'][$Officer] : $lang['Maxlvl'],
                ] + ($Result == 1 ? ['csrf_query' => Csrf::query()] : []));
            }
        }
        Page::display(Template::render('officers_body', ['off_points' => $lang['off_points'], 'alv_points' => $user['rpg_points'], 'disp_off_tbl' => $rows]), $lang['Officer']);
    }

    public function merchant(): void
    {
        global $planetrow, $lang;
        $Page = self::ModuleMerchant ( $planetrow );
        	Page::display($Page, $lang['mod_merchant']);
        
    }

    private static function ModuleMerchant(array $CurrentPlanet): string
    {
        global $lang, $game_config, $user;
        Language::load('merchant');
        if ((int) $game_config['enable_marchand'] !== 1) {
            \Xmke\Xnova\Http\Request::abort(403);
        }
        $parse = $lang + ['csrf_token' => Csrf::token(), 'merchant_picture' => \Xmke\Xnova\View\SaleRibbon::merchant()];
        if (isset($_POST['ress'])) {
            Csrf::requirePost();
            $payment = $_POST['ress'];
            $rates = ['metal' => ['crystal_amount' => 2, 'deut' => 4],
                'crystal_amount' => ['metal' => 0.5, 'deut' => 2],
                'deuterium' => ['metal' => 0.25, 'crystal_amount' => 0.5]];
            if (!is_string($payment) || !isset($rates[$payment])) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            $columns = ['metal' => 'metal', 'crystal_amount' => 'crystal', 'deut' => 'deuterium'];
            $assignments = [];
            $counts = [];
            $cost = 0;
            foreach ($rates[$payment] as $field => $rate) {
                $value = $_POST[$field] ?? '';
                $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 0, 'max_range' => intdiv(PHP_INT_MAX, 8)]]);
                if ($count === false) {
                    \Xmke\Xnova\Http\Request::abort(400);
                }
                $column = $columns[$field];
                $assignments[] = "`{$column}` = `{$column}` + ?";
                $counts[] = $count;
                $cost += $count * $rate;
            }
            // Sale of the universe on the merchant: the payment is discounted.
            $cost = \Xmke\Xnova\Game\Sales::apply((float) $cost, \Xmke\Xnova\Game\Sales::discount(\Xmke\Xnova\Game\Sales::MERCHANT));
            if ($cost <= 0) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            $debit = ['metal' => 'metal', 'crystal_amount' => 'crystal', 'deuterium' => 'deuterium'][$payment];
            $assignments[] = "`{$debit}` = `{$debit}` - ?";
            $trade = Database::query(
                'UPDATE {{table}} SET ' . implode(', ', $assignments)
                . " WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0 AND `{$debit}` >= ?",
                'planets', [...$counts, $cost, $CurrentPlanet['id'], $user['id'], $cost]
            );
            $success = $trade->rowCount() === 1;
            $parse['title'] = $lang[$success ? 'mod_ma_done_title' : 'mod_ma_error'];
            $parse['mes'] = $success ? $lang['mod_ma_done'] : $lang['mod_ma_not_enough'];
            $PageTPL = Template::get('message_body');
    	} else {
    		if (!isset($_POST['action'])) {
    			$PageTPL = Template::get('merchant_main');
    		} else {
    			$parse['mod_ma_res']   = "1";
    			// Template and rates of the resource chosen.
    			$choice = ['metal' => ['merchant_metal', '2', '4'], 'crystal_amount' => ['merchant_crystal', '0.5', '2'], 'deut' => ['merchant_deuterium', '0.25', '0.5']][is_string($_POST['choix'] ?? '') ? ($_POST['choix'] ?? '') : ''] ?? null;
    			if ($choice === null) {
    				\Xmke\Xnova\Http\Request::abort(400);
    			}
    			[$template, $parse['mod_ma_res_a'], $parse['mod_ma_res_b']] = $choice;
    			$PageTPL = Template::get($template);
    			// Rates shown and used by the page script include the sale.
    			$discount = \Xmke\Xnova\Game\Sales::discount(\Xmke\Xnova\Game\Sales::MERCHANT);
    			if ($discount > 0) {
    				foreach (['mod_ma_res', 'mod_ma_res_a', 'mod_ma_res_b'] as $rateKey) {
    					$parse[$rateKey] = (string) round((float) $parse[$rateKey] * (100 - $discount) / 100, 4);
    				}
    			}
    		}
    	}

    	$Page    = Template::renderString($PageTPL, $parse );
    	return  $Page;
    }
}
