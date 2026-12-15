<?php

declare(strict_types=1);

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Planet\PlanetUnits;

if (PHP_SAPI !== 'cli' || getenv('XNOVIA_DB_NAME') !== 'realtime' || getenv('XNOVIA_DB_HOST') !== 'db') {
    exit(1);
}
require 'vendor/autoload.php';
\Xmke\Xnova\Http\Kernel::defineConstants();
require_once ROOT_PATH . 'includes/constants.php';
require ROOT_PATH . 'includes/vars.php';
Universe::set(1);
if (Database::fetchColumn('SELECT DATABASE()', '') !== 'realtime') {
    exit(1);
}

function checkBalance(bool $ok, string $reason): void
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

try {
    Database::transaction(static function (): void {
        $read = static fn () => Database::fetch(
            'SELECT metal, crystal, deuterium, CAST(produced_at AS DECIMAL(20,6)) AS produced_at, UNIX_TIMESTAMP(NOW(6)) AS t
             FROM {{table}} WHERE universe_id = {{universe}} AND id = 1', 'planets'
        );
        // Explicit checkpoint sets the fixture, independent of any previous production.
        Database::query('UPDATE {{table}} SET metal = 10, metal_rate = 2, metal_max = 1000,
            crystal = 95, crystal_rate = 2, crystal_max = 100,
            deuterium = 1, deuterium_rate = -1, deuterium_max = 500,
            produced_at = UNIX_TIMESTAMP(NOW(6)) - 10 WHERE universe_id = {{universe}} AND id = 1', 'planets');
        $a = $read();
        usleep(250000);
        $b = $read();
        checkBalance($a['produced_at'] === $b['produced_at'] && $b['metal'] > $a['metal'], 'Idle production');
        checkBalance(abs($b['metal'] - 10 - 2 * ($b['t'] - $b['produced_at'])) < 0.00001, 'Fractional production');
        checkBalance($b['crystal'] == 100 && $b['deuterium'] == 0, 'Storage and floor');
        $debit = static fn () => Database::query('UPDATE {{table}} SET `metal` = GREATEST(`metal` - ?, 0)
            WHERE universe_id = {{universe}} AND id = 1 AND `metal` >= ?', 'planets', [25, 25])->rowCount();
        checkBalance($debit() === 1 && $debit() === 0, 'Spend produced metal exactly once');
        $c = $read();
        checkBalance(abs($c['metal'] + 15 - 2 * ($c['t'] - $a['produced_at'])) < 0.00001, 'Checkpoint drift');
        checkBalance($c['crystal'] == 100 && $c['deuterium'] == 0, 'Partial debit');
        Database::query('UPDATE {{table}} SET crystal = crystal + 50
            WHERE universe_id = {{universe}} AND id = 1', 'planets');
        checkBalance($read()['crystal'] == 150, 'Above capacity delivery');
        Database::query('UPDATE {{table}} SET crystal = crystal - 80
            WHERE universe_id = {{universe}} AND id = 1', 'planets');
        $d = $read();
        checkBalance(abs($d['crystal'] - 70 - 2 * ($d['t'] - $d['produced_at'])) < 0.00001, 'No banked production');
        Database::query('UPDATE ' . PlanetUnits::JOIN_SHIPS . ' SET `metal` = `metal` + ?,
            small_ship_cargo = small_ship_cargo + 1 WHERE p.universe_id = {{universe}} AND p.id = 1', '', [20]);
        $joined = Database::fetch('SELECT p.metal, ps.small_ship_cargo FROM ' . PlanetUnits::JOIN_SHIPS
            . ' WHERE p.universe_id = {{universe}} AND p.id = 1 FOR UPDATE', '');
        checkBalance($joined['metal'] >= 25 && $joined['small_ship_cargo'] >= 1, 'Joined fleet delivery');
        Database::query('UPDATE {{table}} SET metal = ?, production_dirty = production_dirty + 1
            WHERE universe_id = {{universe}} AND id = 1', 'planets', [222]);
        $e = $read();
        checkBalance(abs($e['metal'] - 222 - 2 * ($e['t'] - $e['produced_at'])) < 0.00001, 'Admin overwrite');
        Database::query('UPDATE {{table}} SET metal_mine = 5, solar_plant = 10, metal = 10, metal_rate = 2,
            produced_at = UNIX_TIMESTAMP(NOW(6)) - 10 WHERE universe_id = {{universe}} AND id = 1', 'planets');
        $settings = static fn (int $mine, int $energy) => \Xmke\Xnova\Game\Planet\ResourceWorker::changeSettings(
            1, 1, ['metal_mine_percent' => $mine, 'solar_plant_percent' => $energy, 'fusion_plant_percent' => 0,
            'solar_satellite_percent' => 0], ['resource_multiplier' => 1]);
        Database::query('UPDATE {{table}} SET rate_until = produced_at + 6 WHERE universe_id = {{universe}} AND id = 1', 'planets');
        checkBalance(abs($read()['metal'] - 22) < 0.00001, 'Expired bonus stopped during worker downtime');
        \Xmke\Xnova\Game\Planet\ResourceUpdate::invalidatePlanet(1);
        checkBalance(abs($read()['metal'] - 22) < 0.00001, 'Late invalidation preserves scheduled cutoff');
        $full = $settings(10, 10);
        checkBalance($full['metal'] >= 22 && $full['metal_rate'] > 0, 'Previous rate settled');
        $half = $settings(5, 10);
        checkBalance($half['metal_rate'] > 0 && $half['metal_rate'] < $full['metal_rate'], 'Mine at 50%');
        $off = $settings(5, 0);
        checkBalance($off['metal_rate'] == 0 && $off['metal'] >= $half['metal'], 'Energy at 0%');
        throw new LogicException('rollback fixtures');
    });
} catch (LogicException $e) {
    if ($e->getMessage() !== 'rollback fixtures') {
        throw $e;
    }
}
echo "Live resource checks passed. Fixtures rolled back.\n";
