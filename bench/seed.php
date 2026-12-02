<?php

declare(strict_types=1);

/**
 * Benchmark data set, built with the game's own code (Admin\RandomPlayerGenerator) inside the
 * app container of bench/compose.yaml. Never run it against a real database.
 *
 *   php /bench/seed.php universes --count=10                 universes 2..10 (1 comes from the installer)
 *   php /bench/seed.php players --universe=3 --players=1000  one process per universe (run them in parallel)
 *   php /bench/seed.php finish --sessions=300                accounts, sign-in tokens, alliances, messages,
 *                                                            fleets in flight, ranks; writes /bench/data/tokens.csv
 *
 * bench/seed.sh runs the three steps for a scale.
 */

use Xmke\Xnova\Admin\PlayerProfile;
use Xmke\Xnova\Admin\RandomPlayerGenerator;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Universes;
use Xmke\Xnova\Lobby\UniverseSettings;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
chdir('/var/www/html');
require '/var/www/html/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/constants.php';
require ROOT_PATH . 'includes/vars.php';
require_once ROOT_PATH . 'includes/error-reporting.php';
$lang = [];
\Xmke\Xnova\Common\Language::load('system'); // planet and moon default names
ini_set('memory_limit', '1G');
set_time_limit(0);

$options = [];
foreach (array_slice($argv, 2) as $argument) {
    if (preg_match('/^--(\w+)=(.*)$/D', $argument, $m)) {
        $options[$m[1]] = $m[2];
    }
}
$step = $argv[1] ?? '';
$say = static fn (string $text) => fwrite(STDOUT, '[seed] ' . date('H:i:s') . " {$text}\n");

/** Universe of the request, its settings in $game_config and its size constants, as the front controller does. */
$enter = static function (int $id): void {
    global $game_config;
    Universe::set($id);
    Config::forgetCache();
    $game_config = Config::all();
};

switch ($step) {
    case 'universes':
        $count = (int) ($options['count'] ?? 1);
        $existing = count(Universes::all());
        for ($i = $existing + 1; $i <= $count; $i++) {
            Universes::create("Bench {$i}", time() - 86400, true, ['game_disable' => '0']);
        }
        Config::forgetCache();
        $say('universes: ' . count(Universes::all()));
        break;

    case 'players':
        $universe = (int) ($options['universe'] ?? 1);
        $players = (int) ($options['players'] ?? 1000);
        $enter($universe);
        UniverseSettings::defineSize($game_config);
        $generator = new RandomPlayerGenerator();
        $count = static fn (): int => (int) Database::fetchColumn('SELECT COUNT(*) FROM {{table}} WHERE universe_id = {{universe}} AND authlevel = 0', 'users');
        $failures = 0;
        // Small batches, resumed from the real count: a deadlock between the parallel universes
        // (one player's transaction rolled back) only costs a retry.
        while (($done = $count()) < $players) {
            $batch = min(200, $players - $done);
            try {
                $created = $generator->generate($batch, PlayerProfile::Random);
            } catch (RuntimeException $error) {
                if (++$failures > 50) {
                    throw $error;
                }
                $say("universe {$universe}: retry after a database error");
                continue;
            }
            if ($done % 1000 + $batch >= 1000) {
                $say("universe {$universe}: " . ($done + $created) . "/{$players}");
            }
            if ($created < $batch) {
                $say("universe {$universe} is full");
                break;
            }
        }
        $say("universe {$universe}: {$count()} players");
        break;

    case 'finish':
        finish((int) ($options['sessions'] ?? 300), $enter, $say);
        break;

    default:
        fwrite(STDERR, "usage: seed.php universes|players|finish [--options]\n");
        exit(1);
}

function finish(int $sessions, callable $enter, callable $say): void
{
    global $game_config;
    $now = time();
    mt_srand(42);

    // One lobby account per player, all with the same password hash (sign-in uses tokens).
    $hash = Authentication::hash('bench-password');
    Database::query(
        "INSERT IGNORE INTO {{table}}accounts (username, password, email, register_time)
         SELECT CONCAT('b', u.id), ?, CONCAT('b', u.id, '@bench.invalid'), u.register_time
         FROM {{table}}users AS u WHERE u.universe_id > 0 AND (u.account_id IS NULL OR u.account_id = 0)",
        '', [$hash]
    );
    Database::query(
        "UPDATE {{table}}users AS u JOIN {{table}}accounts AS a ON a.username = CONCAT('b', u.id)
         SET u.account_id = a.id WHERE u.universe_id > 0 AND (u.account_id IS NULL OR u.account_id = 0)",
        ''
    );
    $say('accounts linked');

    $tokens = fopen('/bench/data/tokens.csv', 'wb');
    foreach (Universes::all() as $universeRow) {
        $universe = (int) $universeRow['id'];
        $enter($universe);
        $players = array_map('intval', array_column(Database::fetchAll(
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND authlevel = 0 ORDER BY id', 'users'
        ), 'id'));
        if ($players === []) {
            continue;
        }

        // Alliances: one per 25 players, 60 % of the players are members.
        $alliances = [];
        for ($i = 0; $i < intdiv(count($players), 25); $i++) {
            $owner = $players[mt_rand(0, count($players) - 1)];
            Database::query(
                "INSERT INTO {{table}} (universe_id, ally_name, ally_tag, ally_owner, ally_register_time, ally_description, ally_web, ally_text, ally_image, ally_request, ally_ranks, ally_members)
                 VALUES ({{universe}}, ?, ?, ?, ?, '', '', '', '', '', '', 0)",
                'alliance', ["Bench alliance {$universe}-{$i}", "B{$universe}x{$i}", $owner, $now]
            );
            $alliances[] = Database::lastInsertId();
        }
        if ($alliances !== []) {
            foreach (array_chunk($players, 1000) as $chunk) {
                foreach ($chunk as $player) {
                    if (mt_rand(1, 100) <= 60) {
                        $ally = $alliances[mt_rand(0, count($alliances) - 1)];
                        Database::query(
                            'UPDATE {{table}}users AS u JOIN {{table}}alliance AS a ON a.id = ? AND a.universe_id = {{universe}}
                             SET u.ally_id = a.id, u.ally_name = a.ally_name, u.ally_register_time = ?
                             WHERE u.universe_id = {{universe}} AND u.id = ?',
                            '', [$ally, $now, $player]
                        );
                    }
                }
            }
            Database::query(
                'UPDATE {{table}}alliance AS a SET a.ally_members = (SELECT COUNT(*) FROM {{table}}users AS u WHERE u.universe_id = {{universe}} AND u.ally_id = a.id)
                 WHERE a.universe_id = {{universe}}',
                ''
            );
        }

        // Fifteen messages per player, spread over the last 7 days.
        Database::query(
            "INSERT INTO {{table}}messages (universe_id, message_owner, message_sender, message_time, message_type, message_from, message_subject, message_text)
             WITH RECURSIVE seq (n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < 15)
             SELECT {{universe}}, u.id, 0, ? - FLOOR(RAND(u.id * 15 + seq.n) * 604800), ELT(1 + seq.n % 5, 0, 1, 2, 3, 4),
                 'Bench', CONCAT('Message ', seq.n), REPEAT('Lorem ipsum dolor sit amet. ', 8)
             FROM {{table}}users AS u CROSS JOIN seq WHERE u.universe_id = {{universe}} AND u.authlevel = 0",
            '', [$now]
        );

        // Fleets in flight, arriving over the next 15 minutes (bench/prepare.php shifts them to
        // the start of each run): transports between the planets of 3 % of the players and
        // attacks on another player's home planet by 0.5 % of them.
        $planets = Database::fetchAll(
            'SELECT id_owner, galaxy, `system`, planet FROM {{table}} WHERE universe_id = {{universe}} AND planet_type = 1 ORDER BY id', 'planets'
        );
        $byOwner = [];
        foreach ($planets as $planet) {
            $byOwner[(int) $planet['id_owner']][] = $planet;
        }
        foreach ($players as $player) {
            $own = $byOwner[$player] ?? [];
            $roll = mt_rand(1, 1000);
            if ($own === [] || $roll > 35) {
                continue;
            }
            if ($roll <= 5) {
                $targetOwner = $players[mt_rand(0, count($players) - 1)];
                $target = $byOwner[$targetOwner][0] ?? null;
                if ($target === null || $targetOwner === $player) {
                    continue;
                }
                [$mission, $ships] = [1, '204,50;206,10;'];
            } elseif (count($own) > 1) {
                [$targetOwner, $target, $mission, $ships] = [$player, $own[1], 3, '202,10;'];
            } else {
                continue;
            }
            $arrival = $now + mt_rand(30, 900);
            Database::query(
                'INSERT INTO {{table}} (universe_id, fleet_owner, fleet_mission, fleet_amount, fleet_array,
                 fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_start_type,
                 fleet_end_galaxy, fleet_end_system, fleet_end_planet, fleet_end_type,
                 fleet_start_time, fleet_end_time, fleet_end_stay, start_time,
                 fleet_resource_metal, fleet_resource_crystal, fleet_resource_deuterium, fleet_target_owner)
                 VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, 1, ?, ?, 0, ?, ?, 0, 0, ?)',
                'fleets', [$player, $mission, $mission === 1 ? 60 : 10, $ships,
                    $own[0]['galaxy'], $own[0]['system'], $own[0]['planet'],
                    $target['galaxy'], $target['system'], $target['planet'],
                    $arrival, $arrival + 1800, $now, $mission === 3 ? 10000 : 0, $targetOwner]
            );
        }

        // Ranks, as the first page of the universe would compute them.
        Scoreboard::refreshRanks($now, true);

        // Sign-in tokens (remember-me) for a sample of the players: the load generator signs in
        // without the password hash cost and without the sign-in rate limit.
        $sample = $players;
        shuffle($sample);
        foreach (array_slice($sample, 0, $sessions) as $player) {
            $token = hash('sha256', "bench-{$player}");
            Database::query(
                "INSERT INTO {{table}}auth_tokens (account_id, purpose, token_hash, password_version, expires_at)
                 SELECT a.id, 'remember', ?, SHA2(a.password, 256), ? FROM {{table}}users AS u JOIN {{table}}accounts AS a ON a.id = u.account_id
                 WHERE u.universe_id = {{universe}} AND u.id = ?
                 ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at)",
                '', [hash('sha256', $token), $now + 365 * 86400, $player]
            );
            fwrite($tokens, "{$universe},{$player},{$token}\n");
        }
        $say("universe {$universe}: " . count($players) . ' players, ' . count($alliances) . ' alliances');
    }
    fclose($tokens);
    Universe::set(null);
    Config::set('bench_epoch', (string) $now, 0);
    Config::forgetCache();
    $say('done');
}
