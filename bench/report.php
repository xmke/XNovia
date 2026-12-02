<?php

declare(strict_types=1);

/**
 * Markdown tables of the campaign (php bench/report.php [results dir] > bench/RESULTS.md):
 * baseline vs final for every scenario both labels have, then each optimization step.
 */

$dir = rtrim($argv[1] ?? __DIR__ . '/results', '/');
$load = static function (string $label, string $name) use ($dir): ?array {
    $file = "{$dir}/{$label}/{$name}.json";
    if (!is_file($file) || !is_file("{$dir}/{$label}/{$name}.server.json")) {
        return null;
    }
    return ['run' => json_decode((string) file_get_contents($file), true),
        'server' => json_decode((string) file_get_contents("{$dir}/{$label}/{$name}.server.json"), true)];
};
$pct = static fn (float $before, float $after): string => $before == 0.0 ? '–' : sprintf('%+.0f %%', 100 * ($after - $before) / $before);
$row = static function (string $scenario, array $b, array $f) use ($pct): string {
    [$tb, $tf] = [$b['run']['total'], $f['run']['total']];
    return sprintf(
        "| %s | %.0f → %.0f (%s, ×%.2f) | %.0f → %.0f (%s) | %.0f → %.0f (%s) | %.0f → %.0f (%s) | %.1f → %.1f | %.0f → %.0f | %d/%d → %d/%d | %d → %d |\n",
        $scenario,
        $tb['rps'], $tf['rps'], $pct($tb['rps'], $tf['rps']), $tf['rps'] / max(0.1, $tb['rps']),
        $tb['p50'], $tf['p50'], $pct($tb['p50'], $tf['p50']),
        $tb['p95'], $tf['p95'], $pct($tb['p95'], $tf['p95']),
        $tb['p99'], $tf['p99'], $pct($tb['p99'], $tf['p99']),
        $b['server']['sql_per_request'], $f['server']['sql_per_request'],
        $b['server']['rows_read_per_request'], $f['server']['rows_read_per_request'],
        $b['server']['cpu_app_pct'], $b['server']['cpu_db_pct'], $f['server']['cpu_app_pct'], $f['server']['cpu_db_pct'],
        array_sum($b['run']['errors']), array_sum($f['run']['errors']),
    );
};
$header = "| Scenario | req/s | p50 ms | p95 ms | p99 ms | SQL/req | rows read/req | CPU % app/db | errors |\n|---|---|---|---|---|---|---|---|---|\n";

echo "## Baseline (`main`) vs optimized (`performances`)\n\n";
echo "Scenario = universes x players per universe, virtual users (c), variant. Latency over the whole mix.\n\n" . $header;
$names = array_map(static fn ($f) => basename($f, '.json'), glob("{$dir}/baseline/*.json"));
$names = array_values(array_filter($names, static fn ($n) => !str_ends_with($n, '.server')));
usort($names, static function ($a, $b) {
    $key = static function ($n) {
        preg_match('/^(\d+)x(\d+)-c(\d+)(.*)$/', $n, $m);
        return [(int) $m[1] * (int) $m[2], (int) $m[1], (int) $m[3], $m[4]];
    };
    return $key($a) <=> $key($b);
});
foreach ($names as $name) {
    $b = $load('baseline', $name);
    $f = $load('final', $name);
    if ($b !== null && $f !== null) {
        echo $row($name, $b, $f);
    }
}

echo "\n## Repeatability (10x5000-c64, three runs each)\n\n| Build | req/s | p95 ms | p99 ms |\n|---|---|---|---|\n";
foreach (['baseline', 'final'] as $build) {
    $values = [];
    foreach (['', '-r2', '-r3'] as $suffix) {
        $r = $load($build . $suffix, '10x5000-c64');
        if ($r !== null) {
            $values[] = $r['run']['total'];
        }
    }
    if ($values !== []) {
        $fmt = static fn (string $k): string => implode(' / ', array_map(static fn ($v) => (string) round($v[$k]), $values))
            . sprintf(' (spread %.1f %%)', 100 * (max(array_column($values, $k)) - min(array_column($values, $k))) / max(1, min(array_column($values, $k))));
        printf("| %s | %s | %s | %s |\n", $build, $fmt('rps'), $fmt('p95'), $fmt('p99'));
    }
}

echo "\n## Each optimization (cumulative builds, 10x5000-c64)\n\n| Build | req/s | p95 ms | p99 ms | SQL/req | rows read/req | CPU % app/db | lobby p50 | stat p50 | overview p50 |\n|---|---|---|---|---|---|---|---|---|---|\n";
foreach (['baseline' => 'main', 'o1' => 'O1', 'o2' => 'O2', 'o3' => 'O3', 'o4' => 'O4', 'o5' => 'O5', 'final' => 'O6 (final)'] as $label => $title) {
    $r = $load($label, '10x5000-c64');
    if ($r === null) {
        continue;
    }
    $t = $r['run']['total'];
    $p = $r['run']['pages'];
    printf("| %s | %.0f | %.0f | %.0f | %.1f | %.0f | %d/%d | %.0f | %.0f | %.0f |\n", $title, $t['rps'], $t['p95'], $t['p99'],
        $r['server']['sql_per_request'], $r['server']['rows_read_per_request'], $r['server']['cpu_app_pct'], $r['server']['cpu_db_pct'],
        $p['lobby']['p50'] ?? 0, $p['stat']['p50'] ?? 0, $p['overview']['p50'] ?? 0);
}
