<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Anomalies: points gained much faster than usual (daily points history), the same planet
 * attacked again and again by the same player (attack log), and fleets far bigger than the
 * others in flight.
 */
final class AnomaliesController implements \Xmke\Xnova\Http\Controller
{
    private const TABS = ['points', 'raids', 'fleets'];

    /** Attacks on the same planet by the same player within 24 hours flagged (OGame bash rule: 6). */
    private const RAIDS_LIMIT = 6;

    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_MODERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');

        $tab = in_array($_GET['tab'] ?? '', self::TABS, true) ? (string) $_GET['tab'] : 'points';
        $days = in_array((int) ($_GET['days'] ?? 1), [1, 3, 7], true) ? (int) ($_GET['days'] ?? 1) : 1;
        [$headers, $rows, $note] = match ($tab) {
            'points' => $this->points($days),
            'raids' => $this->raids($days),
            'fleets' => $this->fleets(),
        };

        Page::display(Template::render('admin/multi_detect', [
            'page' => 'admin/anomalies',
            'tabs' => array_map(static fn (string $code): array => ['code' => $code, 'label' => $lang['gm_anom_tab_' . $code], 'active' => $code === $tab], self::TABS),
            'tab' => $tab,
            'explain' => sprintf($lang['gm_anom_explain_' . $tab], self::RAIDS_LIMIT) . ($note !== '' ? ' ' . $note : ''),
            'periods' => array_map(static fn (int $d): array => ['days' => $d, 'active' => $d === $days], [1, 3, 7]),
            'has_period' => $tab !== 'fleets',
            'headers' => array_map(static fn (string $label): array => ['label' => $label], $headers),
            'rows' => array_map(static fn (array $cells): array => ['cells' => array_map(static fn (string $html): array => ['html' => $html], $cells)], $rows),
            'columns' => count($headers),
        ] + $lang), $lang['adm_anomalies'], false, true);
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
            $note = $reference > 0 ? sprintf($lang['gm_anom_points_since'], GmView::date($reference)) : $lang['gm_anom_points_none'];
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
                GmView::playerLink((int) $row['id_owner'], (string) $row['username']),
                Format::number($row['before_points']),
                Format::number($row['total_points']),
                '<span class="' . ($flag ? 'adm-bad' : 'adm-gold') . '">+' . Format::number($gain) . '</span>',
                '<span class="' . ($growth >= 100 ? 'adm-bad' : ($growth >= 30 ? 'adm-warn' : 'adm-no')) . '">+' . number_format($growth, 0) . ' %</span>',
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
                (string) (int) $row['attacks'],
                '<span class="' . ($lastDay > self::RAIDS_LIMIT ? 'adm-bad' : 'adm-warn') . '">' . $lastDay . '</span>',
                Format::number($row['loot']),
                GmView::date((int) $row['last_at']),
            ];
        }
        return [[$lang['gm_anom_attacker'], $lang['gm_anom_defender'], $lang['gm_planet'], $lang['gm_anom_attacks'], $lang['gm_anom_last_day'], $lang['gm_anom_loot'], $lang['gm_multi_last']], $cells, ''];
    }

    /** Flying fleets by value (cost of their ships), compared with the median fleet. */
    private function fleets(): array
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
                (string) (int) $fleet['fleet_id'],
                GmView::playerLink((int) $fleet['fleet_owner'], (string) ($fleet['owner_name'] ?? '')),
                Html::escape((string) ($lang['type_mission'][(int) $fleet['fleet_mission']] ?? $fleet['fleet_mission'])),
                (int) $fleet['fleet_target_owner'] > 0 ? GmView::playerLink((int) $fleet['fleet_target_owner'], (string) ($fleet['target_name'] ?? '')) : '-',
                Format::number($fleet['fleet_amount']),
                Format::number($fleet['value']),
                '<span class="' . ($ratio >= 50 ? 'adm-bad' : ($ratio >= 10 ? 'adm-warn' : 'adm-no')) . '">× ' . number_format($ratio, $ratio < 10 ? 1 : 0) . '</span>',
                GmView::date((int) $fleet['fleet_start_time']),
            ];
        }
        return [['ID', $lang['gm_sanction_player'], $lang['gm_mission'], $lang['gm_to'], $lang['gm_ships'], $lang['gm_anom_value'], $lang['gm_anom_vs_median'], $lang['gm_arrival']], $cells, $fleets === [] ? '' : sprintf($lang['gm_anom_fleets_median'], Format::number($median))];
    }
}
