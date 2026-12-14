<?php

declare(strict_types=1);

/**
 * Background worker of the queues (Game\Queue\QueueWorker): completes the constructions and
 * demolitions of the buildings, starts the next ones, completes the research and delivers the
 * ships, defenses and missiles of the shipyards. The pages only change the queues.
 *
 *   php install/queue-worker.php                    runs until stopped (Ctrl+C, SIGTERM)
 *   php install/queue-worker.php --interval=0.5     Windows polling only
 *   php install/queue-worker.php --universe=2       one universe only
 *   php install/queue-worker.php --once             one tick, then exit
 *   php install/queue-worker.php --quiet            errors and start/stop only
 *   php install/queue-worker.php --max-runtime=3600 exits after one hour (a supervisor restarts it)
 *
 * One queue worker works at a time per database (MySQL lock); it runs beside the resource worker
 * (install/resource-worker.php). Run it as the account of the web server. The Docker images start
 * it with the container (docker/entrypoint.sh, XNOVIA_WORKER); see help/tech/maintenance.md.
 * Exit code: 0 stopped, 1 error, 2 database migrations pending (--once only; otherwise it waits).
 */

use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Game\Queue\QueueWorker;
use Xmke\Xnova\Http\Kernel;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/error-reporting.php'; // xnovia_log(): failed statements are logged, then retried
require dirname(__DIR__) . '/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/constants.php';
require ROOT_PATH . 'includes/vars.php'; // $resource, $reslist, $pricelist, $requirements, $ProdGrid
set_time_limit(0);

$loop = BackgroundWorker::fromOptions('queue_worker', BackgroundWorker::options());
$worker = new QueueWorker();
exit($loop->run(static function (array $universes, float $now) use ($worker): array {
    $worker->tick($universes, $now);
    return ['building steps' => $worker->stats['buildings'], 'research completed' => $worker->stats['research'], 'shipyard deliveries' => $worker->stats['shipyards']];
}, recordLastRun: true, next: $worker->nextDeadline(...)));
