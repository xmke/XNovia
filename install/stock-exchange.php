<?php

declare(strict_types=1);

/**
 * Stock exchange closes of every universe (Game\StockExchange): pays the dividends that are
 * due, draws the next rate and sends the statements, without waiting for a player to load a page.
 *
 *   php install/stock-exchange.php                  every universe that is not archived
 *   php install/stock-exchange.php --universe=2     one universe
 *   php install/stock-exchange.php --quiet          prints only the closes paid (cron)
 *
 * Only closes that are due are paid (one every 24 hours): running it more often, or while
 * players trigger the same closes from their pages, never pays a close twice.
 * Run it as the account of the web server (it writes the settings cache), e.g. every
 * 5 minutes from cron; the Docker images do (docker/crontab).
 * Exit code: 0 done, 1 error, 2 database migrations pending (nothing paid).
 */

use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\StockExchange;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Lobby\Universes;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/constants.php';
require ROOT_PATH . 'includes/vars.php'; // $messfields: message counters of the statements

$quiet = in_array('--quiet', $argv, true);
$only = null;
foreach ($argv as $argument) {
    if (preg_match('/^--universe=(\d+)$/D', $argument, $match)) {
        $only = (int) $match[1];
    }
}
$say = static function (string $message): void {
    fwrite(STDOUT, '[xnovia] ' . date('Y-m-d H:i:s') . ' ' . $message . PHP_EOL);
};

if (!Config::exists()) {
    fwrite(STDERR, "[xnovia] The game is not installed.\n");
    exit(1);
}
if (Migrator::isPending(Config::all())) {
    fwrite(STDERR, "[xnovia] Database migrations are pending: run php install/cli.php first.\n");
    exit(2);
}

$universes = $only === null ? Universes::all() : array_filter([Universes::find($only)]);
if ($universes === []) {
    fwrite(STDERR, "[xnovia] Universe {$only} not found.\n");
    exit(1);
}
foreach ($universes as $universe) {
    if (Universes::isArchived($universe) && $only === null) {
        continue;
    }
    $id = (int) $universe['id'];
    $label = "Universe {$id} ({$universe['name']})";
    Universe::set($id);
    $game_config = Config::all();
    if (!StockExchange::isEnabled()) {
        $quiet || $say("{$label}: stock exchange disabled.");
        continue;
    }
    $closes = StockExchange::tick(time());
    if ($closes === -1) {
        $say("{$label}: stock exchange opened, rate " . StockExchange::formatRate(StockExchange::rate()) . ' %.');
    } elseif ($closes > 0) {
        $say("{$label}: {$closes} close(s) paid, new rate " . StockExchange::formatRate(StockExchange::rate()) . ' %.');
    } elseif (!$quiet) {
        $say("{$label}: nothing due, next close " . date('Y-m-d H:i:s', StockExchange::nextCloseAt()) . '.');
    }
}
Universe::set(null);
