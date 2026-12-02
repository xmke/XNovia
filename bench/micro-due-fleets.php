<?php

declare(strict_types=1);

/**
 * Micro-benchmark of Game\DueEvents::find() with many fleets in flight (app container):
 *   php /bench/micro-due-fleets.php [fleets per state=2000] [runs=2000]
 * Inserts fleets in universe 1 in the three states the lookup distinguishes (outbound, returning,
 * staying), none of them due, times the lookup, then deletes them. Prints rows examined
 * (Handler_read_*) and the mean time per call. Run it on a restored snapshot only.
 */

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\DueEvents;
use Xmke\Xnova\Http\Kernel;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
chdir('/var/www/html');
require '/var/www/html/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/error-reporting.php';

$perState = (int) ($argv[1] ?? 2000);
$runs = (int) ($argv[2] ?? 2000);
Universe::set(1);
$now = time();
$insert = 'INSERT INTO {{table}} (universe_id, fleet_owner, fleet_mission, fleet_amount, fleet_array, fleet_start_galaxy, fleet_start_system,
    fleet_start_planet, fleet_start_type, fleet_end_galaxy, fleet_end_system, fleet_end_planet, fleet_end_type, fleet_start_time,
    fleet_end_time, fleet_end_stay, start_time, fleet_mess, fleet_target_owner, fleet_resource_metal, fleet_resource_crystal, fleet_resource_deuterium)
    VALUES ({{universe}}, 999999, ?, 1, \'202,1;\', 1, 1, 1, 1, 1, 2, 1, 1, ?, ?, ?, ?, ?, 0, 0, 0, 0)';
Database::transaction(static function () use ($perState, $now, $insert): void {
    for ($i = 0; $i < $perState; $i++) {
        Database::query($insert, 'fleets', [3, $now + 3600, $now + 7200, 0, $now, 0]);              // outbound
        Database::query($insert, 'fleets', [3, $now - 3600, $now + 3600, 0, $now - 7200, 1]);       // returning
        Database::query($insert, 'fleets', [5, $now - 3600, $now + 7200, $now + 3600, $now - 7200, 0]); // staying
    }
});
$counters = static fn (): array => array_column(
    Database::fetchAll("SHOW SESSION STATUS WHERE Variable_name IN ('Handler_read_next', 'Handler_read_key', 'Handler_read_rnd_next', 'Handler_read_prev')", ''),
    'Value', 'Variable_name'
);
DueEvents::find($now);
$before = $counters();
$start = hrtime(true);
for ($i = 0; $i < $runs; $i++) {
    DueEvents::find($now);
}
$ms = (hrtime(true) - $start) / 1e6 / $runs;
$after = $counters();
$rows = 0;
foreach ($after as $name => $value) {
    $rows += (int) $value - (int) $before[$name];
}
Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = 999999', 'fleets');
printf("DueEvents::find with %d fleets in flight: %.3f ms per call, %.0f index rows read per call\n", 3 * $perState, $ms, $rows / $runs);
