<?php

declare(strict_types=1);

/**
 * Background worker of the fleets (Game\Fleet\FleetWorker): runs every mission when its time
 * comes (attack, transport, deployment, hold, espionage, colonization, recycling, moon
 * destruction, expedition, market convoys and interceptions, returns) and the interplanetary
 * missiles at their impact. The pages only send, recall and order fleets.
 *
 *   php install/fleet-worker.php                    runs until stopped (Ctrl+C, SIGTERM)
 *   php install/fleet-worker.php --interval=0.5     Windows polling only
 *   php install/fleet-worker.php --universe=2       one universe only
 *   php install/fleet-worker.php --once             one tick, then exit
 *   php install/fleet-worker.php --quiet            errors and start/stop only
 *   php install/fleet-worker.php --max-runtime=3600 exits after one hour (a supervisor restarts it)
 *
 * One fleet worker works at a time per database (MySQL lock); it runs beside the resource and
 * queue workers. Run it as the account of the web server. The Docker images start it with the
 * container (docker/entrypoint.sh, XNOVIA_WORKER); see help/tech/maintenance.md.
 * Exit code: 0 stopped, 1 error, 2 database migrations pending (--once only; otherwise it waits).
 */

use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Game\Fleet\FleetWorker;
use Xmke\Xnova\Http\Kernel;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/error-reporting.php'; // xnovia_log(): failed statements are logged, then retried
require dirname(__DIR__) . '/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/constants.php';
require ROOT_PATH . 'includes/vars.php'; // $resource, $reslist, $pricelist, $CombatCaps, $messfields...
set_time_limit(0);

$loop = BackgroundWorker::fromOptions('fleet_worker', BackgroundWorker::options());
$worker = new FleetWorker();
exit($loop->run(static function (array $universes, float $now) use ($worker): array {
    $worker->tick($universes, $now);
    return ['fleet events' => $worker->stats['fleets'], 'missile impacts' => $worker->stats['missiles']];
}, recordLastRun: true, next: $worker->nextDeadline(...)));
