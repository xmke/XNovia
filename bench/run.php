<?php

declare(strict_types=1);

/**
 * Load generator (closed loop, no think time) run in the loader container of bench/compose.yaml.
 *
 *   php run.php --url=http://app --concurrency=64 --warmup=15 --duration=60 --universes=10 --out=results/x.json
 *
 * Each virtual user signs in with a remember-me token of bench/data/tokens.csv (seed.php), enters
 * its universe through the lobby like a browser, then requests pages drawn from MIX until the end.
 * Virtual users are spread evenly over the first --universes universes that have tokens.
 * Latency = curl total time of the request (server time + loopback network).
 */

const MIX = [
    // page => [weight, method]: what a signed-in player mostly loads.
    'overview' => 24,
    'buildings' => 12,
    'research' => 6,
    'shipyard' => 5,
    'resources' => 5,
    'galaxy' => 16,
    'fleet' => 8,
    'messages' => 8,
    'stat' => 6,
    'empire' => 3,
    'alliance' => 3,
    'lobby' => 4,
];

$o = getopt('', ['url:', 'concurrency:', 'warmup:', 'duration:', 'universes:', 'out:', 'seed:', 'tokens:']);
$base = rtrim($o['url'] ?? 'http://app', '/') . '/index.php';
$concurrency = (int) ($o['concurrency'] ?? 32);
$warmup = (float) ($o['warmup'] ?? 10);
$duration = (float) ($o['duration'] ?? 60);
$universeLimit = (int) ($o['universes'] ?? 1000);
$out = $o['out'] ?? null;
mt_srand((int) ($o['seed'] ?? 1));

// Tokens by universe.
$byUniverse = [];
foreach (file($o['tokens'] ?? __DIR__ . '/data/tokens.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    [$universe, , $token] = explode(',', $line);
    $byUniverse[(int) $universe][] = $token;
}
ksort($byUniverse);
$byUniverse = array_slice($byUniverse, 0, $universeLimit, true);
$universes = array_keys($byUniverse);

$weights = [];
foreach (MIX as $page => $weight) {
    $weights = [...$weights, ...array_fill(0, $weight, $page)];
}

/** One virtual user: its curl handle keeps the cookies and the keep-alive connection. */
final class Vu
{
    public CurlHandle $curl;
    public string $csrf = '';
    public string $page = '';
    public float $sent = 0.0;

    public function __construct(public int $universe, public string $token)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_COOKIE => 'xnovia_remember=' . $token,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_ENCODING => '',
        ]);
    }
}

function request(Vu $vu, string $url, ?array $post = null): void
{
    curl_setopt($vu->curl, CURLOPT_URL, $url);
    if ($post === null) {
        curl_setopt($vu->curl, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($vu->curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
}

function exec1(Vu $vu): array
{
    $body = (string) curl_exec($vu->curl);
    return [curl_getinfo($vu->curl, CURLINFO_RESPONSE_CODE), $body];
}

function token(string $body): string
{
    // Hidden field of a POST form, token of a state-changing link or data-token of the galaxy script.
    return preg_match('/name="csrf_token" value="([^"]+)"|csrf_token=([0-9a-f]+)|data-token="([^"]+)"/', $body, $m) ? html_entity_decode(end($m)) : '';
}

// Sign in and enter the universe (sequential, outside the measurement).
$vus = [];
for ($i = 0; $i < $concurrency; $i++) {
    $universe = $universes[$i % count($universes)];
    $pool = $byUniverse[$universe];
    $vu = new Vu($universe, $pool[intdiv($i, count($universes)) % count($pool)]);
    request($vu, "{$base}?page=lobby");
    [$code, $body] = exec1($vu);
    $csrf = token($body);
    request($vu, "{$base}?page=lobby&mode=enter", ['universe' => $universe, 'csrf_token' => $csrf]);
    [$code2] = exec1($vu);
    request($vu, "{$base}?page=galaxy&mode=0");
    [$code3, $body3] = exec1($vu);
    if ($code !== 200 || $code2 !== 303 || $code3 !== 200 || ($vu->csrf = token($body3)) === '') {
        fwrite(STDERR, "sign-in failed for universe {$universe} ({$code}/{$code2}/{$code3})\n");
        exit(1);
    }
    $vus[] = $vu;
}

function nextRequest(Vu $vu, string $base, array $weights): void
{
    $vu->page = $weights[mt_rand(0, count($weights) - 1)];
    match ($vu->page) {
        'research' => request($vu, "{$base}?page=buildings&mode=research"),
        'shipyard' => request($vu, "{$base}?page=buildings&mode=fleet"),
        'galaxy' => request($vu, "{$base}?page=galaxy&mode=1", [
            'galaxy' => mt_rand(1, 9), 'system' => mt_rand(1, 499), 'csrf_token' => $vu->csrf,
        ]),
        'messages' => request($vu, "{$base}?page=messages&mode=show&messcat=100"),
        'stat' => request($vu, "{$base}?page=stat&who=1&type=1&range=" . (mt_rand(0, 9) * 100 + 1)),
        default => request($vu, "{$base}?page={$vu->page}"),
    };
}

$multi = curl_multi_init();
$start = microtime(true);
$measureFrom = $start + $warmup;
$end = $measureFrom + $duration;
$samples = [];
$errors = [];
$completed = 0; // every request after sign-in, warm-up included (SQL per request)
foreach ($vus as $vu) {
    nextRequest($vu, $base, $weights);
    $vu->sent = microtime(true);
    curl_multi_add_handle($multi, $vu->curl);
}
$byHandle = [];
foreach ($vus as $vu) {
    $byHandle[spl_object_id($vu->curl)] = $vu;
}
$active = count($vus);
while ($active > 0) {
    curl_multi_exec($multi, $running);
    while ($info = curl_multi_info_read($multi)) {
        $handle = $info['handle'];
        $vu = $byHandle[spl_object_id($handle)];
        $done = microtime(true);
        $code = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $body = (string) curl_multi_getcontent($handle);
        $ms = curl_getinfo($handle, CURLINFO_TOTAL_TIME_T) / 1000;
        curl_multi_remove_handle($multi, $handle);
        $completed++;
        if ($vu->sent >= $measureFrom && $done <= $end) {
            $failed = $code !== 200 || str_contains($body, 'name="password"');
            if ($failed) {
                $errors[$vu->page] = ($errors[$vu->page] ?? 0) + 1;
                // The first failed answers are kept for diagnosis (results/<label>/<name>.errors/).
                if ($out !== null && array_sum($errors) <= 20) {
                    @mkdir(substr($out, 0, -5) . '.errors', 0777, true);
                    file_put_contents(sprintf('%s.errors/%02d-u%d-%s-%d.html', substr($out, 0, -5), array_sum($errors), $vu->universe, $vu->page, $code), $body);
                }
            } else {
                $samples[$vu->page][] = $ms;
            }
        }
        if ($vu->page === 'galaxy' && ($t = token($body)) !== '') {
            $vu->csrf = $t;
        }
        if ($done < $end) {
            nextRequest($vu, $base, $weights);
            $vu->sent = microtime(true);
            curl_multi_add_handle($multi, $handle);
        } else {
            $active--;
        }
    }
    if ($running > 0) {
        curl_multi_select($multi, 0.05);
    }
}

function stats(array $values, float $seconds): array
{
    sort($values);
    $n = count($values);
    $at = static fn (float $q): float => $n === 0 ? 0.0 : round($values[min($n - 1, (int) ceil($q * $n) - 1)], 1);
    return [
        'requests' => $n,
        'rps' => round($n / $seconds, 1),
        'mean' => $n === 0 ? 0 : round(array_sum($values) / $n, 1),
        'p50' => $at(0.50), 'p95' => $at(0.95), 'p99' => $at(0.99), 'max' => $n === 0 ? 0 : round($values[$n - 1], 1),
    ];
}

$all = array_merge(...array_values($samples));
$report = [
    'concurrency' => $concurrency, 'universes' => count($universes), 'duration' => $duration,
    'total' => stats($all, $duration),
    'errors' => $errors,
    'completed' => $completed + 3 * $concurrency, // + sign-in requests
    'elapsed' => round(microtime(true) - $start, 1),
    'pages' => [],
];
ksort($samples);
foreach ($samples as $page => $values) {
    $report['pages'][$page] = stats($values, $duration);
}
$json = json_encode($report, JSON_PRETTY_PRINT);
if ($out !== null) {
    file_put_contents($out, $json);
}
$t = $report['total'];
printf("c=%d u=%d  %.1f req/s  p50 %.1f  p95 %.1f  p99 %.1f ms  errors %d\n",
    $concurrency, count($universes), $t['rps'], $t['p50'], $t['p95'], $t['p99'], array_sum($errors));
foreach ($report['pages'] as $page => $s) {
    printf("  %-10s %6d  p50 %7.1f  p95 %7.1f  p99 %7.1f\n", $page, $s['requests'], $s['p50'], $s['p95'], $s['p99']);
}
