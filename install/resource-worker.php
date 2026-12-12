<?php

declare(strict_types=1);

/**
 * Background worker of the resources (Game\Planet\ResourceWorker): adds the production of every
 * planet in real time. The pages only read the resources.
 *
 *   php install/resource-worker.php                    runs until stopped (Ctrl+C, SIGTERM)
 *   php install/resource-worker.php --interval=0.5     tick every half second (default 1)
 *   php install/resource-worker.php --idle-interval=30 planets of absent players every 30 s
 *   php install/resource-worker.php --sweep=300        every rate computed again every 300 s
 *   php install/resource-worker.php --universe=2       one universe only
 *   php install/resource-worker.php --once             one tick, then exit (tests, cron)
 *   php install/resource-worker.php --quiet            errors and start/stop only
 *   php install/resource-worker.php --max-runtime=3600 exits after one hour (a supervisor restarts it)
 *
 * One worker works at a time per database (MySQL lock): others started on other containers or
 * by mistake wait as standbys and take over when it stops. Run it as the account of the web
 * server (it reads and writes the settings cache). The Docker images start it with the
 * container (docker/entrypoint.sh, XNOVIA_WORKER); see help/tech/maintenance.md.
 * Exit code: 0 stopped, 1 error, 2 database migrations pending (--once only; otherwise it waits).
 */

use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Game\Planet\ResourceWorker;
use Xmke\Xnova\Http\Kernel;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/error-reporting.php'; // xnovia_log(): failed statements are logged, then retried
require dirname(__DIR__) . '/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/constants.php';
require ROOT_PATH . 'includes/vars.php'; // $resource, $reslist, $ProdGrid: production formulas
set_time_limit(0);

$options = BackgroundWorker::options(['idle-interval:', 'sweep:']);
$loop = BackgroundWorker::fromOptions('resource_worker', $options);
$worker = new ResourceWorker(
    idleInterval: max($loop->interval(), (float) ($options['idle-interval'] ?? 30)),
    sweepInterval: max(10.0, (float) ($options['sweep'] ?? 300)),
);
exit($loop->run(static function (array $universes, float $now) use ($worker): array {
    $worker->tick($universes, $now);
    return ['planet credits' => $worker->stats['credited'], 'rates computed' => $worker->stats['rates']];
}));
