<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Health of the server: database size and largest tables, migrations, periodic tasks (run by
 * the requests of the players), fleets that should already have arrived, recent errors,
 * cache folders and PHP configuration.
 */
final class HealthController implements \Xmke\Xnova\Http\Controller
{
    /** A fleet still waiting this long after its arrival time is late. */
    private const LATE_AFTER = 300;

    public function handle(): void
    {
        global $user, $lang, $game_config;

        if ((int) $user['authlevel'] < LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');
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
            ['stats_ranked_at', Scoreboard::RANK_INTERVAL, 'ranks'],
            ['stats_snapshot_at', Scoreboard::SNAPSHOT_INTERVAL, 'snapshot'],
            ['players_cleaned_at', 3600, 'cleanup'],
            ['stock_closed_at', 86400, 'stock'],
        ] as [$key, $interval, $label]) {
            $last = (int) ($game_config[$key] ?? 0);
            $late = $last > 0 && $now - $last > 3 * $interval;
            $tasks[] = [
                'name' => $lang['gm_health_task_' . $label],
                'interval' => Format::duration($interval),
                'last' => $last > 0 ? GmView::date($last) : '-',
                'ago' => $last > 0 ? Format::duration($now - $last) : '',
                'state' => $last === 0 ? $lang['gm_health_never'] : ($late ? $lang['gm_health_late'] : $lang['gm_health_ok']),
                'state_class' => $last === 0 ? 'adm-no' : ($late ? 'adm-warn' : 'adm-yes'),
            ];
        }

        // Fleets due for more than LATE_AFTER seconds (processed when an owner or a target loads a page).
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
        foreach (['' => 'cache/', '/templates' => 'cache/templates/', '/admin' => 'cache/admin/'] as $sub => $label) {
            [$files, $bytes] = self::folder($cacheDir . $sub);
            $cache[] = ['path' => $label, 'files' => Format::number($files), 'size' => self::bytes($bytes), 'writable' => is_dir($cacheDir . $sub) && is_writable($cacheDir . $sub)];
        }

        // PHP.
        $extensions = [];
        foreach (['bcmath', 'gd', 'mbstring', 'pdo_mysql', 'Zend OPcache'] as $extension) {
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
                'name' => $t['name'],
                'rows' => Format::number($t['row_count'] ?? 0),
                'size' => self::bytes((float) $t['size']),
                'free' => (float) ($t['free'] ?? 0) > 0 ? self::bytes((float) $t['free']) : '',
            ], array_slice($tables, 0, 12)),
            'code_version' => VERSION,
            'migrations_pending' => $pending,
            'tasks' => $tasks,
            'late_count' => $lateCount,
            'late_fleets' => array_map(static fn (array $f): array => [
                'id' => (int) $f['fleet_id'],
                'owner' => GmView::playerLink((int) $f['fleet_owner'], (string) ($f['username'] ?? '')),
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

    /** @return array{int, int} number of files and bytes directly in the folder */
    private static function folder(string $path): array
    {
        $files = 0;
        $bytes = 0;
        foreach (is_dir($path) ? (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS)) : [] as $file) {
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
}
