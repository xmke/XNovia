<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\MultiAccounts;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Multiple account detection: addresses shared by several players (history), resources sent
 * mostly one way between two players, and fleets between players linked by an address.
 */
final class MultiDetectController implements \Xmke\Xnova\Http\Controller
{
    private const TABS = ['ip', 'transfers', 'fleets'];

    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_MODERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');

        $tab = in_array($_GET['tab'] ?? '', self::TABS, true) ? (string) $_GET['tab'] : 'ip';
        $days = in_array((int) ($_GET['days'] ?? 30), [7, 30, 90, 365], true) ? (int) ($_GET['days'] ?? 30) : 30;
        $since = time() - $days * 86400;
        [$headers, $rows] = match ($tab) {
            'ip' => $this->sharedAddresses($since),
            'transfers' => $this->transfers($since),
            'fleets' => $this->fleets(),
        };

        Page::display(Template::render('admin/multi_detect', [
            'page' => 'admin/multi_detect',
            'tabs' => array_map(static fn (string $code): array => ['code' => $code, 'label' => $lang['gm_multi_tab_' . $code], 'active' => $code === $tab], self::TABS),
            'tab' => $tab,
            'explain' => $lang['gm_multi_explain_' . $tab],
            'periods' => array_map(static fn (int $d): array => ['days' => $d, 'active' => $d === $days], [7, 30, 90, 365]),
            'has_period' => $tab !== 'fleets',
            'headers' => array_map(static fn (string $label): array => ['label' => $label], $headers),
            'rows' => array_map(static fn (array $cells): array => ['cells' => array_map(static fn (string $html): array => ['html' => $html], $cells)], $rows),
            'columns' => count($headers),
        ] + $lang), $lang['adm_multi_detect'], false, true);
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
                '<a href="index.php?page=admin/search&amp;all=1&amp;q=' . rawurlencode((string) $row['ip']) . '">' . Html::escape((string) $row['ip']) . '</a>',
                '<span class="adm-bad">' . (int) $row['players'] . '</span>',
                self::players((string) $row['who']),
                GmView::date((int) $row['last_seen']),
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
                GmView::playerLink((int) $row['to_user'], (string) ($row['to_name'] ?? '')),
                '<span class="adm-num">' . Format::number($sent) . '</span>',
                Format::number($returned),
                '<span class="' . ($oneWay >= 90 ? 'adm-bad' : ($oneWay >= 60 ? 'adm-warn' : 'adm-no')) . '">' . $oneWay . ' %</span>',
                (string) (int) $row['deliveries'],
                (int) $row['linked'] === 1 ? '<span class="adm-bad">' . Html::escape($lang['gm_multi_linked']) . '</span>' : '<span class="adm-no">-</span>',
                GmView::date((int) $row['last_at']),
            ];
        }
        return [[$lang['gm_from'], $lang['gm_to'], $lang['gm_multi_sent'], $lang['gm_multi_returned'], $lang['gm_multi_one_way'], $lang['gm_multi_deliveries'], $lang['gm_multi_same_ip'], $lang['gm_multi_last']], $rows];
    }

    /** Fleets flying now between two players seen on the same address. */
    private function fleets(): array
    {
        global $lang;

        $rows = [];
        foreach (Database::fetchAll(
            'SELECT f.*, o.username AS owner_name, t.username AS target_name FROM {{table}}fleets AS f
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
                GmView::playerLink((int) $fleet['fleet_target_owner'], (string) $fleet['target_name']),
                Format::number($fleet['fleet_amount']),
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
}
