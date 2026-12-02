<?php

declare(strict_types=1);

/**
 * Golden master: plays the same script against two servers (A = reference, B = candidate) restored
 * from the same snapshot, sending each request to both at the same time, and compares the answers
 * (status, redirect, normalized body). Run by bench/golden.sh in a container that reaches both.
 *
 *   php golden.php --a=http://xnovia-gold-a-app-1 --b=http://xnovia-gold-b-app-1 --players=40 --out=results/golden/x.json
 *
 * A pair whose two answers were produced in different seconds (Date header) is retried when it is a
 * read; a write is reported as "skew" instead of "diff" (time-dependent values may legitimately differ).
 */

$o = getopt('', ['a:', 'b:', 'players:', 'out:', 'tokens:', 'admin:']);
$servers = ['a' => rtrim($o['a'], '/') . '/index.php', 'b' => rtrim($o['b'], '/') . '/index.php'];
$players = (int) ($o['players'] ?? 40);
mt_srand(7);

$tokens = [];
foreach (file($o['tokens'] ?? __DIR__ . '/data/tokens.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    [$universe, $id, $token] = explode(',', $line);
    $tokens[] = ['universe' => (int) $universe, 'id' => (int) $id, 'token' => $token];
}
usort($tokens, static fn ($x, $y) => [$x['universe'], $x['id']] <=> [$y['universe'], $y['id']]);
// Every n-th token, so that both universes and all kinds of players are covered.
$step = max(1, intdiv(count($tokens), $players));
$selected = [];
for ($i = 0; $i < count($tokens) && count($selected) < $players; $i += $step) {
    $selected[] = $tokens[$i];
}
$adminToken = isset($o['admin']) ? trim((string) @file_get_contents($o['admin'])) : '';

final class Client
{
    /** @var array<string, CurlHandle> */
    public array $curl = [];
    /** @var array<string, string> */
    public array $csrf = ['a' => '', 'b' => ''];

    public function __construct(public string $token)
    {
        foreach (['a', 'b'] as $side) {
            $this->curl[$side] = curl_init();
            curl_setopt_array($this->curl[$side], [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => '',
                CURLOPT_COOKIE => 'xnovia_remember=' . $token, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 120,
            ]);
        }
    }
}

$results = ['pairs' => 0, 'same' => 0, 'diff' => [], 'skew' => [], 'retried' => 0, 'footer_queries' => []];

/** Same request to A and B at the same time; returns [side => [status, location, date, body]]. */
function both(Client $c, array $servers, string $query, ?array $post): array
{
    $multi = curl_multi_init();
    foreach (['a', 'b'] as $side) {
        $h = $c->curl[$side];
        curl_setopt($h, CURLOPT_URL, $servers[$side] . '?' . $query);
        if ($post === null) {
            curl_setopt($h, CURLOPT_HTTPGET, true);
        } else {
            $fields = $post;
            if (array_key_exists('csrf_token', $fields)) {
                $fields['csrf_token'] = $c->csrf[$side];
            }
            curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($fields));
        }
        curl_multi_add_handle($multi, $h);
    }
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.05);
    } while ($running > 0);
    $out = [];
    foreach (['a', 'b'] as $side) {
        $h = $c->curl[$side];
        $raw = (string) curl_multi_getcontent($h);
        $size = curl_getinfo($h, CURLINFO_HEADER_SIZE);
        $headers = substr($raw, 0, $size);
        $body = substr($raw, $size);
        preg_match('/^Location:\s*(\S+)/mi', $headers, $l);
        preg_match('/^Date:\s*(.+?)\r?$/mi', $headers, $d);
        $out[$side] = [curl_getinfo($h, CURLINFO_RESPONSE_CODE), $l[1] ?? '', $d[1] ?? '', $body];
        curl_multi_remove_handle($multi, $h);
        if (preg_match('/name="csrf_token" value="([^"]+)"|csrf_token=([0-9a-f]+)|data-token="([^"]+)"/', $body, $m)) {
            $c->csrf[$side] = html_entity_decode(end($m));
        }
    }
    return $out;
}

/** SQL count of the page footer ("... with N queries"): reported apart, not as a difference. */
function footerQueries(string $body): ?int
{
    return preg_match('/with (\d+) quer/', $body, $m) ? (int) $m[1] : null;
}

function normalize(string $body): string
{
    return preg_replace([
        '/Page generated in [\d.]+ seconds with \d+ quer/',
        '/(name="csrf_token" value=")[^"]+/', '/csrf_token=[0-9a-f]+/', '/(data-token=")[^"]+/',
        '/nonce="[^"]+"/', '/\?v=[0-9a-z]+/', '/172\.\d+\.\d+\.\d+/',
    ], ['Page generated in · seconds with · quer', '$1·', 'csrf_token=·', '$1·', 'nonce="·"', '?v=·', '<ip>'], $body);
}

/**
 * True when two answers differ only by clock values one second apart (same text once digits are
 * removed, every differing number off by one, or a 59 -> 0 roll-over of seconds/minutes).
 */
function oneSecondApart(string $a, string $b): bool
{
    if (preg_replace('/\d+/', '#', $a) !== preg_replace('/\d+/', '#', $b)) {
        return false;
    }
    preg_match_all('/\d+/', $a, $na);
    preg_match_all('/\d+/', $b, $nb);
    foreach ($na[0] as $i => $x) {
        $y = $nb[0][$i];
        if ($x !== $y && abs((int) $x - (int) $y) > 1 && !in_array([(int) $x, (int) $y], [[59, 0], [0, 59]], true)) {
            return false;
        }
    }
    return true;
}

function check(Client $c, array $servers, string $label, string $query, ?array $post = null, bool $write = false): array
{
    global $results;
    for ($try = 0; $try < 3; $try++) {
        $r = both($c, $servers, $query, $post);
        $sameSecond = $r['a'][2] === $r['b'][2];
        $same = $r['a'][0] === $r['b'][0] && $r['a'][1] === $r['b'][1] && normalize($r['a'][3]) === normalize($r['b'][3]);
        if ($same || $write || $sameSecond) {
            break;
        }
        $results['retried']++;
    }
    $results['pairs']++;
    [$qa, $qb] = [footerQueries($r['a'][3]), footerQueries($r['b'][3])];
    if ($qa !== $qb) {
        $results['footer_queries'][$label] = [$qa, $qb];
    }
    if ($same) {
        $results['same']++;
    } else {
        $entry = ['label' => $label, 'query' => $query, 'status' => [$r['a'][0], $r['b'][0]], 'first_difference' => firstDifference(normalize($r['a'][3]), normalize($r['b'][3]))];
        $results[$sameSecond && !oneSecondApart(normalize($r['a'][3]), normalize($r['b'][3])) ? 'diff' : 'skew'][] = $entry;
    }
    return $r;
}

function firstDifference(string $a, string $b): string
{
    $n = min(strlen($a), strlen($b));
    for ($i = 0; $i < $n && $a[$i] === $b[$i]; $i++) {
    }
    return 'at ' . $i . ': A «' . substr($a, max(0, $i - 80), 200) . '» B «' . substr($b, max(0, $i - 80), 200) . '»';
}

/** Sign in, enter the universe, then the pages and actions of a player. */
function playerScript(Client $c, array $servers, array $player, array $others): void
{
    check($c, $servers, 'lobby', 'page=lobby');
    check($c, $servers, 'enter', 'page=lobby&mode=enter', ['universe' => $player['universe'], 'csrf_token' => ''], true);
    $pages = [
        'overview' => 'page=overview', 'buildings' => 'page=buildings', 'research' => 'page=buildings&mode=research',
        'shipyard' => 'page=buildings&mode=fleet', 'defense' => 'page=buildings&mode=defense', 'resources' => 'page=resources',
        'empire' => 'page=empire', 'techtree' => 'page=techtree', 'galaxy0' => 'page=galaxy&mode=0', 'fleet' => 'page=fleet',
        'msg100' => 'page=messages&mode=show&messcat=100', 'msg0' => 'page=messages&mode=show&messcat=0',
        'msg3' => 'page=messages&mode=show&messcat=3', 'messages' => 'page=messages',
        'stat11' => 'page=stat&who=1&type=1&range=1', 'stat12' => 'page=stat&who=1&type=2&range=101',
        'stat13' => 'page=stat&who=1&type=3&range=1', 'stat14' => 'page=stat&who=1&type=4&range=1', 'stat15' => 'page=stat&who=1&type=5&range=51',
        'stat21' => 'page=stat&who=2&type=1&range=1', 'stat22' => 'page=stat&who=2&type=2&range=1',
        'alliance' => 'page=alliance', 'records' => 'page=records', 'options' => 'page=options', 'buddy' => 'page=buddy',
        'notes' => 'page=notes', 'officers' => 'page=officers', 'merchant' => 'page=merchant', 'infos' => 'page=infos&gid=1',
        'banned' => 'page=banned', 'announcements' => 'page=announcements', 'contact' => 'page=contact',
        'stock' => 'page=stock_exchange', 'ranking' => 'page=lobby&mode=ranking&universe=' . $player['universe'],
        'lobby2' => 'page=lobby', 'account' => 'page=lobby/account',
    ];
    foreach ($pages as $label => $query) {
        check($c, $servers, $label, $query);
    }
    for ($i = 0; $i < 4; $i++) {
        check($c, $servers, 'galaxy', 'page=galaxy&mode=1', ['galaxy' => mt_rand(1, 9), 'system' => mt_rand(1, 499), 'csrf_token' => '']);
    }
    check($c, $servers, 'search-player', 'page=search', ['type' => 'playername', 'searchtext' => 'a', 'csrf_token' => '']);
    check($c, $servers, 'search-planet', 'page=search', ['type' => 'planetname', 'searchtext' => 'e', 'csrf_token' => '']);
    check($c, $servers, 'search-ally', 'page=search', ['type' => 'allytag', 'searchtext' => 'B', 'csrf_token' => '']);
    // Actions (writes).
    check($c, $servers, 'build', 'page=buildings', ['cmd' => 'insert', 'building' => 1, 'csrf_token' => ''], true);
    check($c, $servers, 'research-start', 'page=buildings&mode=research', ['cmd' => 'search', 'tech' => 113, 'csrf_token' => ''], true);
    check($c, $servers, 'shipyard-order', 'page=buildings&mode=fleet', ['fmenge' => [202 => 1, 210 => 2], 'csrf_token' => ''], true);
    check($c, $servers, 'defense-order', 'page=buildings&mode=defense', ['fmenge' => [401 => 3], 'csrf_token' => ''], true);
    $target = $others[mt_rand(0, count($others) - 1)];
    check($c, $servers, 'message-write', 'page=messages&mode=write&id=' . $target['id'], ['subject' => 'Bench', 'text' => 'Hello from the golden master', 'csrf_token' => ''], true);
    check($c, $servers, 'msg-delete-read', 'page=messages&mode=delete', ['deletemessages' => 'deleteunmarked', 'category' => 0, 'csrf_token' => ''], true);
    check($c, $servers, 'overview-after', 'page=overview');
    check($c, $servers, 'buildings-after', 'page=buildings');
    check($c, $servers, 'galaxy-after', 'page=galaxy&mode=0');
}

$started = microtime(true);
foreach ($selected as $index => $player) {
    $others = array_values(array_filter($selected, static fn ($p) => $p['universe'] === $player['universe'] && $p['id'] !== $player['id']));
    playerScript(new Client($player['token']), $servers, $player, $others ?: [$player]);
    fwrite(STDERR, sprintf("\r%d/%d players, %d pairs, %d diff, %d skew", $index + 1, count($selected), $results['pairs'], count($results['diff']), count($results['skew'])));
}
if ($adminToken !== '') {
    $admin = new Client($adminToken);
    check($admin, $servers, 'admin-lobby', 'page=lobby');
    check($admin, $servers, 'admin-enter', 'page=lobby&mode=enter', ['universe' => 1, 'csrf_token' => ''], true);
    foreach (['overview', 'userlist', 'planetlist', 'moonlist', 'active_planets', 'panel', 'messagelist', 'settings', 'errors',
        'multi', 'declare_list', 'banned', 'sales'] as $page) {
        check($admin, $servers, "admin/{$page}", "page=admin/{$page}");
    }
    foreach (['lobby/accounts', 'lobby/universes'] as $page) {
        check($admin, $servers, $page, "page={$page}");
    }
}
fwrite(STDERR, "\n");
$results['seconds'] = round(microtime(true) - $started, 1);
file_put_contents($o['out'], json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
printf("golden: %d pairs, %d identical, %d different, %d time skew (writes across a second), %d reads retried\n",
    $results['pairs'], $results['same'], count($results['diff']), count($results['skew']), $results['retried']);
exit(count($results['diff']) > 0 ? 1 : 0);
