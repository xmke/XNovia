<?php

declare(strict_types=1);

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;

if (PHP_SAPI !== 'cli' || getenv('XNOVIA_DB_NAME') !== 'realtime' || getenv('XNOVIA_DB_HOST') !== 'db') {
    exit(1);
}
require 'vendor/autoload.php';
Universe::set(1);
if (Database::fetchColumn('SELECT DATABASE()', '') !== 'realtime') {
    exit(1);
}

// Roll back one schedule, then cancel a committed one before it can finish.
try {
    Database::transaction(static function (): void {
        Database::query('UPDATE {{table}} SET b_tech = ?, b_tech_id = 113
            WHERE universe_id = {{universe}} AND id = 1 AND b_tech = 0', 'planets', [time() + 10]);
        throw new LogicException('rollback');
    });
} catch (LogicException $e) {
    if ($e->getMessage() !== 'rollback') {
        throw $e;
    }
}
$later = time() + 20;
if (Database::query('UPDATE {{table}} SET b_tech = ?, b_tech_id = 113
    WHERE universe_id = {{universe}} AND id = 1 AND b_tech = 0', 'planets', [$later])->rowCount() !== 1) {
    throw new RuntimeException('Expected an idle planet after rollback');
}
usleep(150000);
Database::query('UPDATE {{table}} SET b_tech = 0, b_tech_id = 0
    WHERE universe_id = {{universe}} AND id = 1 AND b_tech = ?', 'planets', [$later]);

// Replace the old timer with an earlier research and an empty game event.
$due = time() + 3;
$id = Database::transaction(static function () use ($due): int {
    if (Database::query('UPDATE {{table}} SET b_tech = ?, b_tech_id = 113
        WHERE universe_id = {{universe}} AND id = 1 AND b_tech = 0', 'planets', [$due])->rowCount() !== 1) {
        throw new RuntimeException('Expected an idle first planet');
    }
    Database::query('INSERT INTO {{table}} (universe_id, impact_time, galaxy, `system`, planet,
        attacker_galaxy, attacker_system, attacker_planet, owner, target_id, missile_count, primary_target)
        VALUES ({{universe}}, ?, 1, 1, 1, 1, 1, 1, 1, 1, 0, 0)', 'missile_attacks', [$due]);
    return (int) Database::lastInsertId();
});
do {
    $left = (int) Database::fetchColumn('SELECT (SELECT COUNT(*) FROM {{table}}missile_attacks
        WHERE universe_id = {{universe}} AND id = ?) + (SELECT COUNT(*) FROM {{table}}planets
        WHERE universe_id = {{universe}} AND id = 1 AND b_tech > 0)', '', [$id]);
    $delta = microtime(true) - $due;
    if ($delta < -0.05 && $left !== 2) {
        throw new RuntimeException('Event ran early');
    }
    if ($left === 0) {
        printf("Both workers completed within %.1f ms of deadline.\n", $delta * 1000);
        exit(0);
    }
    usleep(10000);
} while ($delta < 2);
throw new RuntimeException("$left events still pending");
