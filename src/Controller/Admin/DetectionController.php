<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\MultiAccounts;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Detection: anomalies, multiple accounts and the search of the administration bar. */
final class DetectionController implements \Xmke\Xnova\Http\Controller
{
    private const ANOMALY_TABS = ['points', 'raids', 'fleets'];
    /** Attacks on the same planet by the same player within 24 hours flagged (OGame bash rule: 6). */
    private const RAIDS_LIMIT = 6;
    private const MULTI_TABS = ['ip', 'transfers', 'fleets'];
    private const LIMIT = 25;

    public function handle(): void
    {
        $this->search();
    }

    /**
     * Anomalies: points gained much faster than usual (daily points history), the same planet
     * attacked again and again by the same player (attack log), and fleets far bigger than the
     * others in flight.
     */
    public function anomalies(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::loadAll('admin/gm', 'leftmenu');

        $tab = in_array($_GET['tab'] ?? '', self::ANOMALY_TABS, true) ? (string) $_GET['tab'] : 'points';
        $days = in_array((int) ($_GET['days'] ?? 1), [1, 3, 7], true) ? (int) ($_GET['days'] ?? 1) : 1;
        [$headers, $rows, $note] = match ($tab) {
            'points' => $this->points($days),
            'raids' => $this->raids($days),
            'fleets' => $this->bigFleets(),
        };

        $this->tabbed('admin/anomalies', 'gm_anom_tab_', self::ANOMALY_TABS, $tab, Language::format($lang['gm_anom_explain_' . $tab], ['raidLimit' => self::RAIDS_LIMIT]) . ($note !== '' ? ' ' . $note : ''), [1, 3, 7], $days, $headers, $rows, $lang['adm_anomalies']);
    }

    /** Biggest gains of points since the snapshot taken $days days ago (or the oldest one after). */
    private function points(int $days): array
    {
        global $lang;
        $since = time() - $days * 86400;
        $reference = (int) Database::fetchColumn(
            'SELECT COALESCE(MAX(taken_at), 0) FROM {{table}} WHERE universe_id = {{universe}} AND taken_at <= ?', 'points_history', [$since]
        );
        $note = '';
        if ($reference === 0) {
            $reference = (int) Database::fetchColumn('SELECT COALESCE(MIN(taken_at), 0) FROM {{table}} WHERE universe_id = {{universe}}', 'points_history');
            $note = $reference > 0 ? Language::format($lang['gm_anom_points_since'], ['referenceDate' => GmView::date($reference)]) : $lang['gm_anom_points_none'];
        }
        // Median gain: a gain is flagged when it is far above the usual one.
        $rows = Database::fetchAll(
            'SELECT s.id_owner, u.username, s.total_points, h.total_points AS before_points, s.total_points - h.total_points AS gain
             FROM {{table}}statpoints AS s
             JOIN {{table}}points_history AS h ON h.universe_id = s.universe_id AND h.user_id = s.id_owner AND h.taken_at = ?
             JOIN {{table}}users AS u ON u.id = s.id_owner AND u.universe_id = s.universe_id
             WHERE s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1 AND s.total_points > h.total_points
             ORDER BY gain DESC LIMIT 50', '', [$reference]
        );
        $gains = array_map(static fn (array $row): float => (float) $row['gain'], $rows);
        sort($gains);
        $median = $gains === [] ? 0.0 : $gains[intdiv(count($gains), 2)];
        $cells = [];
        foreach ($rows as $row) {
            $gain = (float) $row['gain'];
            $growth = (float) $row['before_points'] > 0 ? 100 * $gain / (float) $row['before_points'] : 100.0;
            $flag = $median > 0 && $gain >= 5 * $median || $growth >= 100;
            $cells[] = [
                GmView::playerLink((int) $row['id_owner'], (string) $row['username']), Format::number($row['before_points']),
                Format::number($row['total_points']), GmView::span($flag ? 'adm-bad' : 'adm-gold', '+' . Format::number($gain)),
                GmView::span($growth >= 100 ? 'adm-bad' : ($growth >= 30 ? 'adm-warn' : 'adm-no'), '+' . number_format($growth, 0) . ' %'),
            ];
        }
        return [[$lang['gm_sanction_player'], $lang['gm_anom_before'], $lang['gm_anom_now'], $lang['gm_anom_gain'], $lang['gm_anom_growth']], $cells, $note];
    }

    /** Players who attacked the same planet many times within 24 hours during the period. */
    private function raids(int $days): array
    {
        global $lang;
        $cells = [];
        foreach (Database::fetchAll(
            'SELECT c.attacker_id, c.defender_id, c.planet_id, COUNT(*) AS attacks, MAX(c.fought_at) AS last_at,
                    SUM(c.loot_metal + c.loot_crystal + c.loot_deuterium) AS loot,
                    (SELECT COUNT(*) FROM {{table}}combat_log AS d WHERE d.universe_id = c.universe_id AND d.attacker_id = c.attacker_id
                       AND d.planet_id = c.planet_id AND d.fought_at > MAX(c.fought_at) - 86400) AS last_day,
                    a.username AS attacker_name, t.username AS defender_name, p.name AS planet_name, p.galaxy, p.system, p.planet
             FROM {{table}}combat_log AS c
             LEFT JOIN {{table}}users AS a ON a.id = c.attacker_id AND a.universe_id = c.universe_id
             LEFT JOIN {{table}}users AS t ON t.id = c.defender_id AND t.universe_id = c.universe_id
             LEFT JOIN {{table}}planets AS p ON p.id = c.planet_id AND p.universe_id = c.universe_id
             WHERE c.universe_id = {{universe}} AND c.fought_at >= ?
             GROUP BY c.attacker_id, c.defender_id, c.planet_id HAVING attacks >= 3
             ORDER BY last_day DESC, attacks DESC LIMIT 100', '', [time() - $days * 86400]
        ) as $row) {
            $lastDay = (int) $row['last_day'];
            $cells[] = [
                GmView::playerLink((int) $row['attacker_id'], (string) ($row['attacker_name'] ?? '')),
                GmView::playerLink((int) $row['defender_id'], (string) ($row['defender_name'] ?? '')),
                Html::escape((string) ($row['planet_name'] ?? '#' . $row['planet_id'])) . ($row['galaxy'] !== null ? sprintf(' [%d:%d:%d]', $row['galaxy'], $row['system'], $row['planet']) : ''),
                (string) (int) $row['attacks'], GmView::span($lastDay > self::RAIDS_LIMIT ? 'adm-bad' : 'adm-warn', $lastDay),
                Format::number($row['loot']), GmView::date((int) $row['last_at']),
            ];
        }
        return [[$lang['gm_anom_attacker'], $lang['gm_anom_defender'], $lang['gm_planet'], $lang['gm_anom_attacks'], $lang['gm_anom_last_day'], $lang['gm_anom_loot'], $lang['gm_multi_last']], $cells, ''];
    }

    /** Flying fleets by value (cost of their ships), compared with the median fleet. */
    private function bigFleets(): array
    {
        global $lang, $pricelist;
        $fleets = [];
        foreach (Database::fetchAll(
            'SELECT f.fleet_id, f.fleet_owner, f.fleet_mission, f.fleet_array, f.fleet_amount, f.fleet_start_time, f.fleet_target_owner,
                    o.username AS owner_name, t.username AS target_name
             FROM {{table}}fleets AS f
             LEFT JOIN {{table}}users AS o ON o.id = f.fleet_owner AND o.universe_id = f.universe_id
             LEFT JOIN {{table}}users AS t ON t.id = f.fleet_target_owner AND t.universe_id = f.universe_id
             WHERE f.universe_id = {{universe}}', ''
        ) as $fleet) {
            $value = 0.0;
            foreach (FleetArray::decode((string) $fleet['fleet_array'], GameData::elementsOfType(Element::TYPE_SHIP)) as $ship => $count) {
                $value += ((float) ($pricelist[$ship]['metal'] ?? 0) + (float) ($pricelist[$ship]['crystal'] ?? 0) + (float) ($pricelist[$ship]['deuterium'] ?? 0)) * $count;
            }
            $fleet['value'] = $value;
            $fleets[] = $fleet;
        }
        $values = array_column($fleets, 'value');
        sort($values);
        $median = $values === [] ? 0.0 : max(1.0, (float) $values[intdiv(count($values), 2)]);
        usort($fleets, static fn (array $a, array $b): int => $b['value'] <=> $a['value']);
        $cells = [];
        foreach (array_slice($fleets, 0, 30) as $fleet) {
            $ratio = $fleet['value'] / $median;
            $cells[] = [
                (string) (int) $fleet['fleet_id'], GmView::playerLink((int) $fleet['fleet_owner'], (string) ($fleet['owner_name'] ?? '')),
                Html::escape((string) ($lang['type_mission'][(int) $fleet['fleet_mission']] ?? $fleet['fleet_mission'])),
                (int) $fleet['fleet_target_owner'] > 0 ? GmView::playerLink((int) $fleet['fleet_target_owner'], (string) ($fleet['target_name'] ?? '')) : '-',
                Format::number($fleet['fleet_amount']), Format::number($fleet['value']),
                GmView::span($ratio >= 50 ? 'adm-bad' : ($ratio >= 10 ? 'adm-warn' : 'adm-no'), '× ' . number_format($ratio, $ratio < 10 ? 1 : 0)),
                GmView::date((int) $fleet['fleet_start_time']),
            ];
        }
        return [['ID', $lang['gm_sanction_player'], $lang['gm_mission'], $lang['gm_to'], $lang['gm_ships'], $lang['gm_anom_value'], $lang['gm_anom_vs_median'], $lang['gm_arrival']], $cells, $fleets === [] ? '' : Language::format($lang['gm_anom_fleets_median'], ['median' => Format::number($median)])];
    }

    /**
     * Multiple account detection: addresses shared by several players (history), resources sent
     * mostly one way between two players, and fleets between players linked by an address.
     */
    public function multiAccounts(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::loadAll('admin/gm', 'leftmenu');

        $tab = in_array($_GET['tab'] ?? '', self::MULTI_TABS, true) ? (string) $_GET['tab'] : 'ip';
        $days = in_array((int) ($_GET['days'] ?? 30), [7, 30, 90, 365], true) ? (int) ($_GET['days'] ?? 30) : 30;
        $since = time() - $days * 86400;
        [$headers, $rows] = match ($tab) {
            'ip' => $this->sharedAddresses($since),
            'transfers' => $this->transfers($since),
            'fleets' => $this->linkedFleets(),
        };

        $this->tabbed('admin/multi_detect', 'gm_multi_tab_', self::MULTI_TABS, $tab, $lang['gm_multi_explain_' . $tab], [7, 30, 90, 365], $days, $headers, $rows, $lang['adm_multi_detect']);
    }

    /** Addresses used by at least two players during the period. */
    private function sharedAddresses(int $since): array
    {
        global $lang;
        $ignored = implode(', ', array_map(static fn (string $ip): string => "'" . addslashes($ip) . "'", MultiAccounts::IGNORED_ADDRESSES));
        $rows = [];
        foreach (Database::fetchAll(
            "SELECT l.ip, COUNT(DISTINCT l.user_id) AS players, MAX(l.last_seen) AS last_seen,
                    GROUP_CONCAT(DISTINCT CONCAT(u.id, ':', u.username) ORDER BY u.username SEPARATOR '\\n') AS who
             FROM {{table}}ip_log AS l JOIN {{table}}users AS u ON u.id = l.user_id AND u.universe_id = l.universe_id
             WHERE l.universe_id = {{universe}} AND l.last_seen >= ? AND l.ip NOT IN ({$ignored})
             GROUP BY l.ip HAVING players >= 2 ORDER BY players DESC, last_seen DESC LIMIT 200",
            '', [$since]
        ) as $row) {
            $rows[] = [
                GmView::link('index.php?page=admin/search&all=1&q=' . rawurlencode((string) $row['ip']), (string) $row['ip']),
                GmView::span('adm-bad', (int) $row['players']), self::players((string) $row['who']), GmView::date((int) $row['last_seen']),
            ];
        }
        return [['IP', $lang['gm_multi_players'], $lang['gm_search_players'], $lang['gm_player_last_online']], $rows];
    }

    /** Pairs of players by resources sent, with what came back and whether they share an address. */
    private function transfers(int $since): array
    {
        global $lang;
        $rows = [];
        foreach (Database::fetchAll(
            'SELECT t.from_user, t.to_user, SUM(t.metal + t.crystal + t.deuterium) AS sent, COUNT(*) AS deliveries, MAX(t.delivered_at) AS last_at,
                    (SELECT COALESCE(SUM(r.metal + r.crystal + r.deuterium), 0) FROM {{table}}resource_transfers AS r
                     WHERE r.universe_id = t.universe_id AND r.from_user = t.to_user AND r.to_user = t.from_user AND r.delivered_at >= ?) AS returned,
                    fu.username AS from_name, tu.username AS to_name, ' . MultiAccounts::linkedCondition('t.from_user', 't.to_user') . ' AS linked
             FROM {{table}}resource_transfers AS t
             LEFT JOIN {{table}}users AS fu ON fu.id = t.from_user AND fu.universe_id = t.universe_id
             LEFT JOIN {{table}}users AS tu ON tu.id = t.to_user AND tu.universe_id = t.universe_id
             WHERE t.universe_id = {{universe}} AND t.delivered_at >= ?
             GROUP BY t.from_user, t.to_user ORDER BY sent DESC LIMIT 200',
            '', [$since, $since]
        ) as $row) {
            $sent = (float) $row['sent'];
            $returned = (float) $row['returned'];
            $oneWay = $sent > 0 ? (int) round(100 * ($sent - min($sent, $returned)) / $sent) : 0;
            $rows[] = [
                GmView::playerLink((int) $row['from_user'], (string) ($row['from_name'] ?? '')),
                GmView::playerLink((int) $row['to_user'], (string) ($row['to_name'] ?? '')), GmView::span('adm-num', Format::number($sent)),
                Format::number($returned), GmView::span($oneWay >= 90 ? 'adm-bad' : ($oneWay >= 60 ? 'adm-warn' : 'adm-no'), $oneWay . ' %'),
                (string) (int) $row['deliveries'],
                (int) $row['linked'] === 1 ? GmView::span('adm-bad', $lang['gm_multi_linked']) : GmView::span('adm-no', '-'),
                GmView::date((int) $row['last_at']),
            ];
        }
        return [[$lang['gm_from'], $lang['gm_to'], $lang['gm_multi_sent'], $lang['gm_multi_returned'], $lang['gm_multi_one_way'], $lang['gm_multi_deliveries'], $lang['gm_multi_same_ip'], $lang['gm_multi_last']], $rows];
    }

    /** Fleets flying now between two players seen on the same address. */
    private function linkedFleets(): array
    {
        global $lang;
        $rows = [];
        foreach (Database::fetchAll(
            'SELECT f.fleet_id, f.fleet_owner, f.fleet_target_owner, f.fleet_mission, f.fleet_start_time,
                 f.fleet_resource_metal, f.fleet_resource_crystal, f.fleet_resource_deuterium, f.fleet_amount,
                 o.username AS owner_name, t.username AS target_name
                 FROM {{table}}fleets AS f
             JOIN {{table}}users AS o ON o.id = f.fleet_owner AND o.universe_id = f.universe_id
             JOIN {{table}}users AS t ON t.id = f.fleet_target_owner AND t.universe_id = f.universe_id
             WHERE f.universe_id = {{universe}} AND f.fleet_target_owner > 0 AND f.fleet_target_owner <> f.fleet_owner
               AND ' . MultiAccounts::linkedCondition('f.fleet_owner', 'f.fleet_target_owner') . '
             ORDER BY f.fleet_start_time LIMIT 200', ''
        ) as $fleet) {
            $rows[] = [
                (string) (int) $fleet['fleet_id'],
                Html::escape((string) ($lang['type_mission'][(int) $fleet['fleet_mission']] ?? $fleet['fleet_mission'])),
                GmView::playerLink((int) $fleet['fleet_owner'], (string) $fleet['owner_name']),
                GmView::playerLink((int) $fleet['fleet_target_owner'], (string) $fleet['target_name']), Format::number($fleet['fleet_amount']),
                Format::number((float) $fleet['fleet_resource_metal'] + (float) $fleet['fleet_resource_crystal'] + (float) $fleet['fleet_resource_deuterium']),
                GmView::date((int) $fleet['fleet_start_time']),
            ];
        }
        return [['ID', $lang['gm_mission'], $lang['gm_from'], $lang['gm_to'], $lang['gm_ships'], $lang['gm_cargo'], $lang['gm_arrival']], $rows];
    }

    /** "12:Name\n15:Other" from GROUP_CONCAT to player links. */
    private static function players(string $list): string
    {
        $links = [];
        foreach (array_filter(explode("\n", $list)) as $entry) {
            [$id, $name] = array_pad(explode(':', $entry, 2), 2, '');
            $links[] = GmView::playerLink((int) $id, $name);
        }
        return implode(', ', $links);
    }

    /**
     * Search of the administration bar: players (name, e-mail), planets (name or "g:s:p"),
     * alliances (name or tag) and IP addresses. A single player found by name opens the sheet.
     */
    public function search(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::loadAll('admin/gm', 'leftmenu', 'admin/interface');
        $query = trim((string) ($_GET['q'] ?? ''));
        $sections = [];

        if (mb_strlen($query) >= 2 || preg_match('~^\d+$~', $query)) {
            $pattern = Database::containsPattern($query);
            // Exact player name or id: straight to the sheet.
            $exact = Database::fetchColumn(
                'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND (username = ? OR id = ?) LIMIT 1',
                'users', [$query, ctype_digit($query) ? (int) $query : 0]
            );
            if ($exact !== null && !isset($_GET['all'])) {
                header('Location: index.php?page=admin/player&id=' . (int) $exact, true, 303);
                exit;
            }

            $sections[] = $this->section($lang['gm_search_players'], array_map(static fn (array $row): array => [
                GmView::playerLink((int) $row['id'], (string) $row['username']), Html::escape((string) ($row['email'] ?? '')),
                Html::escape((string) $row['user_lastip']), GmView::date((int) $row['onlinetime']),
            ], Database::fetchAll(
                'SELECT u.id, u.username, a.email, u.user_lastip, u.onlinetime FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
                 WHERE u.universe_id = {{universe}} AND (u.username LIKE ? OR a.email LIKE ?) ORDER BY u.username LIMIT ' . self::LIMIT,
                '', [$pattern, $pattern]
            )), [$lang['adm_ul_name'] ?? 'Name', $lang['gm_player_email'], 'IP', $lang['gm_player_last_online']]);

            if (preg_match('~^(\d+):(\d+)(?::(\d+))?$~', $query, $coords)) {
                $where = 'p.galaxy = ? AND p.system = ?' . (isset($coords[3]) ? ' AND p.planet = ?' : '');
                $params = array_map('intval', array_slice($coords, 1));
            } else {
                $where = 'p.name LIKE ?';
                $params = [$pattern];
            }
            $sections[] = $this->section($lang['gm_search_planets'], array_map(static fn (array $row): array => [
                Html::escape((string) $row['name']) . ((int) $row['planet_type'] === 3 ? ' ☾' : ''),
                sprintf('[%d:%d:%d]', $row['galaxy'], $row['system'], $row['planet']),
                GmView::playerLink((int) $row['id_owner'], (string) ($row['username'] ?? '')),
                GmView::link('index.php?page=admin/editor&planet=' . (int) $row['id'], $lang['gm_edit']),
            ], Database::fetchAll(
                "SELECT p.id, p.name, p.galaxy, p.system, p.planet, p.planet_type, p.id_owner, u.username FROM {{table}}planets AS p
                 LEFT JOIN {{table}}users AS u ON u.id = p.id_owner AND u.universe_id = p.universe_id
                 WHERE p.universe_id = {{universe}} AND {$where} ORDER BY p.galaxy, p.system, p.planet LIMIT " . self::LIMIT,
                '', $params
            )), [$lang['gm_planet'], $lang['adm_pg_position'], $lang['adm_pg_owner'], '']);

            $sections[] = $this->section($lang['gm_search_alliances'], array_map(static fn (array $row): array => [
                GmView::link('index.php?page=admin/alliances&id=' . (int) $row['id'], (string) $row['ally_name']),
                Html::escape((string) $row['ally_tag']), Format::number($row['members']),
            ], Database::fetchAll(
                'SELECT a.id, a.ally_name, a.ally_tag, (SELECT COUNT(*) FROM {{table}}users AS u WHERE u.universe_id = a.universe_id AND u.ally_id = a.id) AS members
                 FROM {{table}}alliance AS a WHERE a.universe_id = {{universe}} AND (a.ally_name LIKE ? OR a.ally_tag LIKE ?) ORDER BY a.ally_name LIMIT ' . self::LIMIT,
                '', [$pattern, $pattern]
            )), [$lang['gm_player_alliance'], 'Tag', $lang['gm_members']]);

            if (preg_match('~^[0-9a-f.:]+$~i', $query)) {
                $sections[] = $this->section($lang['gm_search_ip'], array_map(static fn (array $row): array => [
                    Html::escape((string) $row['user_lastip']), GmView::playerLink((int) $row['id'], (string) $row['username']),
                    GmView::date((int) $row['onlinetime']),
                ], Database::fetchAll(
                    'SELECT id, username, user_lastip, onlinetime FROM {{table}} WHERE universe_id = {{universe}} AND user_lastip LIKE ? ORDER BY user_lastip, username LIMIT ' . self::LIMIT,
                    'users', [addcslashes($query, '\\%_') . '%']
                )), ['IP', $lang['adm_ul_name'] ?? 'Name', $lang['gm_player_last_online']]);
            }
        }

        Page::display(Template::render('admin/search', [
            'query' => $query, 'searched' => $query !== '', 'sections' => $sections,
        ] + $lang), $lang['gm_search_title'], false, true);
    }

    /**
     * @param list<list<string>> $rows HTML cells
     * @param list<string>       $headers
     * @return array<string, mixed>
     */
    private function section(string $title, array $rows, array $headers): array
    {
        return ['title' => $title, 'count' => count($rows) . (count($rows) === self::LIMIT ? '+' : ''), 'empty' => $rows === []] + self::table($headers, $rows);
    }

    /**
     * Page of tabs shown as a table (anomalies, multiple accounts).
     * @param list<string>       $tabs
     * @param list<int>          $periods days
     * @param list<string>       $headers
     * @param list<list<string>> $rows HTML cells
     */
    private function tabbed(string $page, string $tabLabel, array $tabs, string $tab, string $explain, array $periods, int $days, array $headers, array $rows, string $title): never
    {
        global $lang;
        Page::display(Template::render('admin/multi_detect', [
            'page' => $page,
            'tabs' => array_map(static fn (string $code): array => ['code' => $code, 'label' => $lang[$tabLabel . $code], 'active' => $code === $tab], $tabs),
            'tab' => $tab, 'explain' => $explain,
            'periods' => array_map(static fn (int $d): array => ['days' => $d, 'active' => $d === $days], $periods),
            'has_period' => $tab !== 'fleets',
        ] + self::table($headers, $rows) + $lang), $title, false, true);
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows HTML cells
     * @return array<string, mixed>
     */
    private static function table(array $headers, array $rows): array
    {
        return [
            'headers' => array_map(static fn (string $label): array => ['label' => $label], $headers),
            'rows' => array_map(static fn (array $cells): array => ['cells' => array_map(static fn (string $html): array => ['html' => $html], $cells)], $rows),
            'columns' => count($headers),
        ];
    }
}
