<?php

declare(strict_types=1);

/** Mean ms per phase, overall and per page, of an instrumented run: php bench/profile-report.php <log>. */

$byPage = [];
$all = [];
foreach (file($argv[1], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $f = explode("\t", $line);
    $row = ['total' => (float) $f[1], 'sql' => (float) $f[2], 'sql_count' => (float) $f[3]];
    foreach (array_slice($f, 4) as $pair) {
        [$k, $v] = explode('=', $pair, 2);
        $row[$k] = ($row[$k] ?? 0) + (float) $v;
    }
    $byPage[$f[0]][] = $row;
    $all[] = $row;
}
$mean = static function (array $rows): array {
    $sum = [];
    foreach ($rows as $r) {
        foreach ($r as $k => $v) {
            $sum[$k] = ($sum[$k] ?? 0) + $v;
        }
    }
    return array_map(static fn ($v) => $v / count($rows), $sum);
};
$show = static function (string $name, array $rows) use ($mean): void {
    $m = $mean($rows);
    $total = $m['total'];
    $parts = [];
    foreach ($m as $k => $v) {
        if (!in_array($k, ['total', 'sql', 'sql_count'], true) && $v >= 0.05) {
            $parts[] = sprintf('%s %.2f', $k, $v);
        }
    }
    printf("%-28s n=%-6d total %6.2f ms  sql %5.2f ms (%4.1f q, %2.0f %%)  php %5.2f ms | %s\n", $name, count($rows), $total, $m['sql'],
        $m['sql_count'], 100 * $m['sql'] / max(0.001, $total), $total - $m['sql'], implode(', ', $parts));
};
$show('ALL', $all);
uasort($byPage, static fn ($a, $b) => count($b) <=> count($a));
foreach ($byPage as $page => $rows) {
    if (count($rows) >= 20) {
        $show($page, $rows);
    }
}
