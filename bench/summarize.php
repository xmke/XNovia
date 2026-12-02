<?php

declare(strict_types=1);

/**
 * Adds the server side figures to a run: php bench/summarize.php bench/results/<label>/<name>
 * (reads <name>.json, .status.txt, .stats.txt; writes <name>.server.json and prints one line).
 */

$base = $argv[1];
$run = json_decode((string) file_get_contents("{$base}.json"), true);
$parse = static function (string $line): array {
    preg_match_all('/(\w+)=(\d+)/', $line, $m);
    return array_combine($m[1], array_map('intval', $m[2]));
};
[$before, $after] = array_map(
    static fn (string $line) => $parse(substr($line, 8)),
    array_slice(file("{$base}.status.txt", FILE_IGNORE_NEW_LINES), 0, 2)
);
$delta = [];
foreach ($after as $name => $value) {
    $delta[$name] = $value - ($before[$name] ?? 0);
}

// docker stats lines: "<name> <cpu>% <used> / <limit> <read> / <written>"
$cpu = ['app' => [], 'db' => []];
$mem = ['app' => 0.0, 'db' => 0.0];
foreach (file("{$base}.stats.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (!preg_match('/-(app|db)-1 ([\d.]+)% ([\d.]+)(\w+)/', $line, $m)) {
        continue;
    }
    $cpu[$m[1]][] = (float) $m[2];
    $mib = (float) $m[3] * match ($m[4]) { 'GiB' => 1024, 'KiB' => 1 / 1024, default => 1 };
    $mem[$m[1]] = max($mem[$m[1]], $mib);
}
$avg = static fn (array $v): float => $v === [] ? 0.0 : round(array_sum($v) / count($v), 1);
$requests = max(1, (int) $run['completed']);
$server = [
    'sql_per_request' => round($delta['Questions'] / $requests, 1),
    'rows_read_per_request' => round($delta['Innodb_rows_read'] / $requests, 1),
    'full_scan_rows_per_request' => round($delta['Handler_read_rnd_next'] / $requests, 1),
    'buffer_pool_hit' => $delta['Innodb_buffer_pool_read_requests'] > 0
        ? round(100 * (1 - $delta['Innodb_buffer_pool_reads'] / $delta['Innodb_buffer_pool_read_requests']), 3) : null,
    'tmp_disk_tables' => $delta['Created_tmp_disk_tables'],
    'row_lock_waits' => $delta['Innodb_row_lock_waits'],
    'row_lock_ms' => $delta['Innodb_row_lock_time'],
    'innodb_mb_written' => round($delta['Innodb_data_written'] / 1048576, 1),
    'cpu_app_pct' => $avg($cpu['app']), 'cpu_db_pct' => $avg($cpu['db']),
    'mem_app_mib' => round($mem['app']), 'mem_db_mib' => round($mem['db']),
    'status_delta' => $delta,
];
file_put_contents("{$base}.server.json", json_encode($server, JSON_PRETTY_PRINT));
printf("  server: %.1f SQL/req, %.0f rows read/req, %.0f scan rows/req, hit %s%%, CPU app %.0f%% db %.0f%%, mem app %d MiB db %d MiB, lock waits %d\n",
    $server['sql_per_request'], $server['rows_read_per_request'], $server['full_scan_rows_per_request'],
    $server['buffer_pool_hit'] ?? '-', $server['cpu_app_pct'], $server['cpu_db_pct'], $server['mem_app_mib'], $server['mem_db_mib'],
    $server['row_lock_waits']);
