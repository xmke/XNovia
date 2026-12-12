<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\GmChart;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\RandomPlayerGenerator;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Monitoring: health of the server, statistics of the universe and journal of the staff actions. */
final class MonitoringController implements \Xmke\Xnova\Http\Controller
{
    /** A fleet still waiting this long after its arrival time is late. */
    private const LATE_AFTER = 300;

    public function handle(): void
    {
        $this->health();
    }

    /**
     * Health of the server: database size and largest tables, migrations, periodic tasks (run by
     * the requests of the players), fleets that should already have arrived, recent errors,
     * cache folders and PHP configuration.
     */
    public function health(): void
    {
        global $user, $lang, $game_config;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::loadAll('admin/gm', 'leftmenu');
        $now = time();
        // Database.
        $server = (string) Database::fetchColumn('SELECT VERSION()', '');
        $tables = Database::fetchAll(
            'SELECT TABLE_NAME AS name, TABLE_ROWS AS row_count, DATA_LENGTH + INDEX_LENGTH AS size, DATA_FREE AS free
             FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY size DESC', ''
        );
        $total = array_sum(array_map(static fn (array $t): float => (float) $t['size'], $tables));
        // Periodic tasks: run by a request once their interval has passed.
        $tasks = [];
        foreach ([
            ['stats_ranked_at', Scoreboard::RANK_INTERVAL, 'ranks'], ['stats_snapshot_at', Scoreboard::SNAPSHOT_INTERVAL, 'snapshot'],
            ['players_cleaned_at', 3600, 'cleanup'], ['stock_closed_at', 86400, 'stock'],
        ] as [$key, $interval, $label]) {
            $last = (int) ($game_config[$key] ?? 0);
            $late = $last > 0 && $now - $last > 3 * $interval;
            $tasks[] = [
                'name' => $lang['gm_health_task_' . $label], 'interval' => Format::duration($interval),
                'last' => $last > 0 ? GmView::date($last, true) : '-', 'ago' => $last > 0 ? Format::duration($now - $last) : '',
                'state' => $last === 0 ? $lang['gm_health_never'] : ($late ? $lang['gm_health_late'] : $lang['gm_health_ok']),
                'state_class' => $last === 0 ? 'adm-no' : ($late ? 'adm-warn' : 'adm-yes'),
            ];
        }
        // Background worker of the resources (install/resource-worker.php): holds a MySQL lock
        // while it runs; last credit of the planets of this universe.
        $workerRunning = BackgroundWorker::isRunning('resource_worker');
        $credited = (int) Database::fetchColumn('SELECT MAX(produced_at) FROM {{table}} WHERE universe_id = {{universe}} AND planet_type = 1', 'planets');
        $workerLate = !$workerRunning || ($credited > 0 && $now - $credited > 120);
        $tasks[] = [
            'name' => $lang['gm_health_task_worker'], 'interval' => Format::duration(1),
            'last' => $credited > 0 ? GmView::date($credited, true) : '-', 'ago' => $credited > 0 ? Format::duration(max(0, $now - $credited)) : '',
            'state' => !$workerRunning ? $lang['gm_health_stopped'] : ($workerLate ? $lang['gm_health_late'] : $lang['gm_health_ok']),
            'state_class' => !$workerRunning ? 'adm-no' : ($workerLate ? 'adm-warn' : 'adm-yes'),
        ];
        // Background worker of the queues (install/queue-worker.php): oldest construction or
        // research whose end time has passed and that it has not completed yet.
        $queueRunning = BackgroundWorker::isRunning('queue_worker');
        $queueLast = BackgroundWorker::lastRun('queue_worker', Universe::id());
        $overdue = (int) Database::fetchColumn(
            'SELECT LEAST(COALESCE(MIN(NULLIF(b_building, 0)), ?), COALESCE(MIN(NULLIF(b_tech, 0)), ?)) FROM {{table}}
             WHERE universe_id = {{universe}} AND ((b_building BETWEEN 1 AND ?) OR (b_tech BETWEEN 1 AND ?))',
            'planets', [$now, $now, $now, $now]
        );
        $queueLate = ($overdue > 0 && $now - $overdue > 120) || ($queueLast > 0 && $now - $queueLast > 120);
        $tasks[] = [
            'name' => $lang['gm_health_task_queue'], 'interval' => Format::duration(1),
            'last' => $queueLast > 0 ? GmView::date($queueLast, true) : '-',
            'ago' => $queueLast > 0 ? Format::duration(max(0, $now - $queueLast)) : '',
            'state' => !$queueRunning ? $lang['gm_health_stopped'] : ($queueLate ? $lang['gm_health_late'] : $lang['gm_health_ok']),
            'state_class' => !$queueRunning ? 'adm-no' : ($queueLate ? 'adm-warn' : 'adm-yes'),
        ];
        // Background worker of the fleets (install/fleet-worker.php): oldest fleet event due and not run yet.
        $fleetRunning = BackgroundWorker::isRunning('fleet_worker');
        $fleetLast = BackgroundWorker::lastRun('fleet_worker', Universe::id());
        $fleetDue = (int) Database::fetchColumn(
            'SELECT MIN(IF(fleet_mess = 0, IF(fleet_mission = 15, fleet_end_stay, fleet_start_time), fleet_end_time)) FROM {{table}}
             WHERE universe_id = {{universe}} AND ((fleet_mess = 0 AND fleet_mission <> 15 AND fleet_start_time <= ?)
                OR (fleet_mess = 0 AND fleet_mission = 15 AND fleet_end_stay <= ?) OR (fleet_mess <> 0 AND fleet_end_time <= ?))',
            'fleets', [$now, $now, $now]
        );
        $fleetLate = ($fleetDue > 0 && $now - $fleetDue > 120) || ($fleetLast > 0 && $now - $fleetLast > 120);
        $tasks[] = [
            'name' => $lang['gm_health_task_fleet'], 'interval' => Format::duration(1),
            'last' => $fleetLast > 0 ? GmView::date($fleetLast, true) : '-',
            'ago' => $fleetLast > 0 ? Format::duration(max(0, $now - $fleetLast)) : '',
            'state' => !$fleetRunning ? $lang['gm_health_stopped'] : ($fleetLate ? $lang['gm_health_late'] : $lang['gm_health_ok']),
            'state_class' => !$fleetRunning ? 'adm-no' : ($fleetLate ? 'adm-warn' : 'adm-yes'),
        ];
        // Fleets due for more than LATE_AFTER seconds (the fleet worker runs them every second).
        $lateFleets = Database::fetchAll(
            'SELECT f.fleet_id, f.fleet_owner, f.fleet_mission, f.fleet_mess, f.fleet_start_time, f.fleet_end_time, u.username
             FROM {{table}}fleets AS f LEFT JOIN {{table}}users AS u ON u.id = f.fleet_owner AND u.universe_id = f.universe_id
             WHERE f.universe_id = {{universe}} AND ((f.fleet_mess = 0 AND f.fleet_start_time < ?) OR f.fleet_end_time < ?)
             ORDER BY LEAST(f.fleet_start_time, f.fleet_end_time) LIMIT 20', '', [$now - self::LATE_AFTER, $now - self::LATE_AFTER]
        );
        $lateCount = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM {{table}} WHERE universe_id = {{universe}} AND ((fleet_mess = 0 AND fleet_start_time < ?) OR fleet_end_time < ?)',
            'fleets', [$now - self::LATE_AFTER, $now - self::LATE_AFTER]
        );

        $errorsDay = (int) Database::fetchColumn('SELECT COUNT(*) FROM {{table}} WHERE error_time >= ?', 'errors', [$now - 86400]);
        $errorsTotal = (int) Database::fetchColumn('SELECT COUNT(*) FROM {{table}}', 'errors');
        // Cache folders.
        $cacheDir = ROOT_PATH . 'cache';
        $cache = [];
        foreach (['' => 'cache/', '/templates' => 'cache/templates/', '/admin' => 'cache/admin/', '/language' => 'cache/language/', '/compiled' => 'cache/compiled/'] as $sub => $label) {
            [$files, $bytes] = self::folder($cacheDir . $sub, $sub === '/language');
            $cache[] = ['path' => $label, 'files' => Format::number($files), 'size' => self::bytes($bytes), 'writable' => is_dir($cacheDir . $sub) && is_writable($cacheDir . $sub)];
        }
        // PHP.
        $extensions = [];
        foreach (['bcmath', 'gd', 'intl', 'mbstring', 'pdo_mysql', 'Zend OPcache'] as $extension) {
            $extensions[] = ['name' => $extension, 'loaded' => extension_loaded($extension)];
        }
        $diskFree = @disk_free_space(ROOT_PATH);
        $diskTotal = @disk_total_space(ROOT_PATH);

        $pending = Migrator::isPending($game_config);
        Page::display(Template::render('admin/health', [
            'db_server' => $server,
            'db_size' => self::bytes($total),
            'db_tables' => count($tables),
            'tables' => array_map(static fn (array $t): array => [
                'name' => $t['name'], 'rows' => Format::number($t['row_count'] ?? 0), 'size' => self::bytes((float) $t['size']),
                'free' => (float) ($t['free'] ?? 0) > 0 ? self::bytes((float) $t['free']) : '',
            ], array_slice($tables, 0, 12)),
            'code_version' => VERSION,
            'migrations_pending' => $pending,
            'tasks' => $tasks,
            'late_count' => $lateCount,
            'late_fleets' => array_map(static fn (array $f): array => [
                'id' => (int) $f['fleet_id'], 'owner' => GmView::playerLink((int) $f['fleet_owner'], (string) ($f['username'] ?? '')),
                'mission' => Html::escape((string) ($GLOBALS['lang']['type_mission'][(int) $f['fleet_mission']] ?? $f['fleet_mission'])),
                'due' => GmView::date((int) ((int) $f['fleet_mess'] === 0 ? $f['fleet_start_time'] : $f['fleet_end_time'])),
                'late' => Format::duration($now - (int) ((int) $f['fleet_mess'] === 0 ? $f['fleet_start_time'] : $f['fleet_end_time'])),
            ], $lateFleets),
            'errors_day' => $errorsDay,
            'errors_total' => $errorsTotal,
            'cache' => $cache,
            'php_version' => PHP_VERSION,
            'php_sapi' => PHP_SAPI,
            'memory_limit' => (string) ini_get('memory_limit'),
            'max_execution' => (string) ini_get('max_execution_time'),
            'opcache' => function_exists('opcache_get_status') && is_array(@opcache_get_status(false)),
            'extensions' => $extensions,
            'disk_free' => $diskFree !== false ? self::bytes((float) $diskFree) : '-',
            'disk_total' => $diskTotal !== false ? self::bytes((float) $diskTotal) : '-',
            'disk_low' => $diskFree !== false && $diskTotal !== false && $diskTotal > 0 && $diskFree / $diskTotal < 0.1,
            'server_time' => date('d/m/Y H:i:s', $now) . ' (' . date_default_timezone_get() . ')',
        ] + $lang), $lang['adm_health'], false, true);
    }

    /** @return array{int, int} number of files and bytes in the folder (and its subfolders when recursive) */
    private static function folder(string $path, bool $recursive = false): array
    {
        $files = 0;
        $bytes = 0;
        $items = !is_dir($path) ? [] : ($recursive
            ? new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS))
            : new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS));
        foreach ($items as $file) {
            if ($file->isFile()) {
                $files++;
                $bytes += $file->getSize();
            }
        }
        return [$files, $bytes];
    }

    private static function bytes(float $bytes): string
    {
        $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return number_format($bytes, $i === 0 ? 0 : 1, ',', ' ') . ' ' . $units[$i];
    }

    /**
     * Statistics of the universe: registrations, activity, retention of the players registered
     * in the last weeks, and economy (resources in stock, points by category, top players).
     * Players made by the random player generator are left out unless asked.
     */
    public function statistics(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_OPERATOR, true);
        Language::loadAll('admin/gm', 'leftmenu', 'admin/interface');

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
                'week' => date('d/m', $start), 'registered' => $n, 'd1' => self::percent((int) $row['d1'], $n),
                'd7' => $start + 7 * 86400 <= $now ? self::percent((int) $row['d7'], $n) : '-', 'active' => self::percent((int) $row['active'], $n),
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
                $lang['Metal'] ?? 'Metal' => (float) ($stock['metal'] ?? 0), $lang['Crystal'] ?? 'Crystal' => (float) ($stock['crystal'] ?? 0),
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

    /** Journal of the staff actions, filtered by member of the staff, action or target. */
    public function staffLog(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_OPERATOR, true);
        Language::load('admin/gm');

        $staff = trim((string) ($_GET['staff'] ?? ''));
        $action = trim((string) ($_GET['action'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        $where = 'universe_id = {{universe}}';
        $params = [];
        if ($staff !== '') {
            $where .= ' AND staff_name = ?';
            $params[] = $staff;
        }
        if ($action !== '') {
            $where .= ' AND action = ?';
            $params[] = $action;
        }
        if ($search !== '') {
            $where .= ' AND (target_label LIKE ? OR details LIKE ?)';
            $pattern = Database::containsPattern($search);
            array_push($params, $pattern, $pattern);
        }
        $list = new AdminList('admin/staff_log', [
            'created_at' => ['created_at', 'id'], 'staff' => ['staff_name', 'created_at'], 'action' => ['action', 'created_at'],
        ], 'created_at', 'desc', array_filter(['staff' => $staff, 'action' => $action, 'q' => $search]));
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}} WHERE {$where}", 'staff_log', $params));

        $rows = '';
        foreach (Database::fetchAll("SELECT staff_id, staff_name, action, target_type, target_id, target_label, details, ip, created_at
             FROM {{table}} WHERE {$where}" . $list->orderBy() . $list->limit(), 'staff_log', $params) as $row) {
            $rows .= GmView::logRow($row);
        }

        $actions = [];
        foreach (Database::fetchAll('SELECT DISTINCT action FROM {{table}} WHERE universe_id = {{universe}} ORDER BY action', 'staff_log') as $row) {
            $actions[] = ['code' => $row['action'], 'label' => GmView::actionLabel($row['action']), 'selected' => $row['action'] === $action];
        }
        $staffNames = array_map(
            static fn (array $row): array => ['name' => $row['staff_name'], 'selected' => $row['staff_name'] === $staff],
            Database::fetchAll('SELECT DISTINCT staff_name FROM {{table}} WHERE universe_id = {{universe}} ORDER BY staff_name', 'staff_log')
        );

        Page::display(Template::render('admin/staff_log', $list->view() + [
            'rows' => $rows, 'actions' => $actions, 'staff_names' => $staffNames, 'search' => $search,
        ] + $lang), $lang['gm_log_title'], false, true);
    }
}
