<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GmChart;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\RandomPlayerGenerator;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Statistics of the universe: registrations, activity, retention of the players registered
 * in the last weeks, and economy (resources in stock, points by category, top players).
 * Players made by the random player generator are left out unless asked.
 */
final class StatisticsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_OPERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');
        Language::load('admin/interface');

        $withGenerated = ($_GET['generated'] ?? '') === '1';
        // Real players: an account whose address is not one of the generator.
        $real = $withGenerated ? '1 = 1' : "(a.email IS NOT NULL AND a.email NOT LIKE '%@" . RandomPlayerGenerator::EMAIL_DOMAIN . "')";
        $from = "FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE u.universe_id = {{universe}} AND {$real}";
        $now = time();
        $today = strtotime('today', $now);

        // Registrations and last connections per day over 30 days.
        $registrations = [];
        $lastSeen = [];
        for ($d = 29; $d >= 0; $d--) {
            $registrations[date('d/m', $today - $d * 86400)] = 0;
            $lastSeen[date('d/m', $today - $d * 86400)] = 0;
        }
        foreach (Database::fetchAll("SELECT FLOOR((u.register_time - ?) / 86400) AS d, COUNT(*) AS n {$from} AND u.register_time >= ? GROUP BY d", '', [$today, $today - 29 * 86400]) as $row) {
            $registrations[date('d/m', $today + (int) $row['d'] * 86400)] = (int) $row['n'];
        }
        foreach (Database::fetchAll("SELECT FLOOR((u.onlinetime - ?) / 86400) AS d, COUNT(*) AS n {$from} AND u.onlinetime >= ? GROUP BY d", '', [$today, $today - 29 * 86400]) as $row) {
            $lastSeen[date('d/m', $today + (int) $row['d'] * 86400)] = (int) $row['n'];
        }

        $activity = Database::fetch(
            "SELECT COUNT(*) AS total, SUM(u.onlinetime >= ?) AS day, SUM(u.onlinetime >= ?) AS week, SUM(u.onlinetime >= ?) AS month, SUM(u.vacation_mode = 1) AS vacation {$from}",
            '', [$now - 86400, $now - 7 * 86400, $now - 30 * 86400]
        );

        // Retention: players registered each of the last 8 weeks, back after one day, after one week, active this week.
        $cohorts = [];
        $monday = strtotime('monday this week', $now);
        for ($w = 7; $w >= 0; $w--) {
            $start = $monday - $w * 7 * 86400;
            $row = Database::fetch(
                "SELECT COUNT(*) AS n, SUM(u.onlinetime - u.register_time >= 86400) AS d1, SUM(u.onlinetime - u.register_time >= 604800) AS d7, SUM(u.onlinetime >= ?) AS active
                 {$from} AND u.register_time >= ? AND u.register_time < ?", '', [$now - 7 * 86400, $start, $start + 7 * 86400]
            );
            $n = (int) $row['n'];
            $cohorts[] = [
                'week' => date('d/m', $start),
                'registered' => $n,
                'd1' => self::percent((int) $row['d1'], $n),
                'd7' => $start + 7 * 86400 <= $now ? self::percent((int) $row['d7'], $n) : '-',
                'active' => self::percent((int) $row['active'], $n),
            ];
        }

        // Economy.
        $stock = Database::fetch(
            "SELECT SUM(p.metal) AS metal, SUM(p.crystal) AS crystal, SUM(p.deuterium) AS deuterium, COUNT(*) AS planets
             FROM {{table}}planets AS p JOIN {{table}}users AS u ON u.id = p.id_owner AND u.universe_id = p.universe_id
             LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE p.universe_id = {{universe}} AND {$real}", ''
        );
        $points = Database::fetch(
            "SELECT SUM(s.build_points) AS build, SUM(s.tech_points) AS tech, SUM(s.fleet_points) AS fleet, SUM(s.defs_points) AS defs
             FROM {{table}}statpoints AS s JOIN {{table}}users AS u ON u.id = s.id_owner AND u.universe_id = s.universe_id
             LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1 AND {$real}", ''
        );
        $top = [];
        foreach (Database::fetchAll(
            "SELECT u.id, u.username, s.total_points FROM {{table}}statpoints AS s JOIN {{table}}users AS u ON u.id = s.id_owner AND u.universe_id = s.universe_id
             LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1 AND {$real}
             ORDER BY s.total_points DESC LIMIT 10", ''
        ) as $row) {
            $top[GmView::playerLink((int) $row['id'], (string) $row['username'])] = (float) $row['total_points'];
        }

        Page::display(Template::render('admin/statistics', [
            'with_generated' => $withGenerated,
            'total' => Format::number($activity['total'] ?? 0),
            'day' => Format::number($activity['day'] ?? 0),
            'week' => Format::number($activity['week'] ?? 0),
            'month' => Format::number($activity['month'] ?? 0),
            'vacation' => Format::number($activity['vacation'] ?? 0),
            'registrations_chart' => GmChart::bars($registrations, '#ffd700'),
            'registrations_total' => Format::number(array_sum($registrations)),
            'activity_chart' => GmChart::bars($lastSeen, '#7cfc00'),
            'cohorts' => $cohorts,
            'stock_chart' => GmChart::hbars([
                $lang['Metal'] ?? 'Metal' => (float) ($stock['metal'] ?? 0),
                $lang['Crystal'] ?? 'Crystal' => (float) ($stock['crystal'] ?? 0),
                $lang['Deuterium'] ?? 'Deuterium' => (float) ($stock['deuterium'] ?? 0),
            ], '#6f86b8'),
            'planets' => Format::number($stock['planets'] ?? 0),
            'points_chart' => GmChart::hbars([
                $lang['gm_editor_section_build'] => (float) ($points['build'] ?? 0),
                $lang['gm_editor_section_tech'] => (float) ($points['tech'] ?? 0),
                $lang['gm_editor_section_fleet'] => (float) ($points['fleet'] ?? 0),
                $lang['gm_editor_section_defense'] => (float) ($points['defs'] ?? 0),
            ], '#ffd700'),
            'top_chart' => GmChart::hbars($top, '#7cfc00'),
        ] + $lang), $lang['adm_statistics'], false, true);
    }

    private static function percent(int $part, int $total): string
    {
        return $total > 0 ? round(100 * $part / $total) . ' %' : '-';
    }
}
