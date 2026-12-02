<?php

declare(strict_types=1);

/**
 * Puts a restored snapshot at "now" before a run (app container):
 *   php /bench/prepare.php            ranks, player cleanup and stock closes not due during the run
 *   php /bench/prepare.php --ranks    ranks due in every universe at the start of the run
 *
 * Fleets keep their delay relative to the seed time, so the same share of them arrives during
 * every run, whatever the day the snapshot is restored.
 */

use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Kernel;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
chdir('/var/www/html');
require '/var/www/html/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/error-reporting.php';

$now = time();
$epoch = (int) (Config::forUniverse(0)['bench_epoch'] ?? $now);
$shift = $now - $epoch;
Database::query(
    'UPDATE {{table}} SET fleet_start_time = fleet_start_time + ?, fleet_end_time = fleet_end_time + ?,
     start_time = start_time + ?, fleet_end_stay = IF(fleet_end_stay > 0, fleet_end_stay + ?, 0) WHERE universe_id > 0',
    'fleets', [$shift, $shift, $shift, $shift]
);
// Players seen recently stay "recent" (online counters, inactive markers in the galaxy).
Database::query('UPDATE {{table}} SET onlinetime = onlinetime + ? WHERE universe_id > 0', 'users', [$shift]);
$ranked = in_array('--ranks', $argv, true) ? 0 : $now;
foreach (['stats_ranked_at' => $ranked, 'stats_snapshot_at' => $now, 'players_cleaned_at' => $now] as $name => $value) {
    Database::query('UPDATE {{table}} SET config_value = ? WHERE universe_id > 0 AND config_name = ?', 'config', [(string) $value, $name]);
}
Database::query("UPDATE {{table}} SET config_value = ? WHERE universe_id = 0 AND config_name = 'bench_epoch'", 'config', [(string) $now]);
Config::forgetCache();
echo "[prepare] shifted by {$shift}s, ranks " . ($ranked === 0 ? 'due' : 'not due') . "\n";
