<?php

// Technical tools of the administration: caches, queues, error log, test players, scores.
// Values come from requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\PlayerProfile;
use Xmke\Xnova\Admin\RandomPlayerGenerator;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\LanguageCache;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Common\SerializedArray;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Lobby\Universes;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class MaintenanceController implements \Xmke\Xnova\Http\Controller
{
    /** Fields of the settings form stored as they are when they are numbers: form field => setting. */
    private const array NUMERIC_SETTINGS = [
        'game_speed' => 'game_speed', 'fleet_speed' => 'fleet_speed', 'resource_multiplier' => 'resource_multiplier',
        'energy_multiplier' => 'energy_multiplier', 'initial_fields' => 'initial_fields', 'metal_basic_income' => 'metal_basic_income',
        'crystal_basic_income' => 'crystal_basic_income', 'deuterium_basic_income' => 'deuterium_basic_income',
        'energy_basic_income' => 'energy_basic_income', 'enable_link_' => 'link_enable', 'enable_announces_' => 'enable_announces',
        'enable_marchand_' => 'enable_marchand', 'enable_notes_' => 'enable_notes', 'duration_ban' => 'ban_duration', 'bot_enable' => 'enable_bot',
    ];

    public function handle(): void
    {
        $this->errors();
    }

    /** Settings of the universe. */
    public function settings(): void
    {
        global $lang, $game_config;
        Language::load('admin/settings');
        Page::requireLevel(LEVEL_ADMIN, true);
        if (($_POST['opt_save'] ?? '') !== '1') {
            $parse = $lang + ['csrf_token' => Csrf::token()];
            foreach (['game_name', 'game_speed', 'fleet_speed', 'resource_multiplier', 'forum_url', 'initial_fields', 'metal_basic_income', 'crystal_basic_income', 'deuterium_basic_income', 'energy_basic_income', 'enable_announces', 'enable_marchand', 'enable_notes', 'banner_source_post'] as $key) {
                $parse[$key] = $game_config[$key];
            }
            $parse['energy_multiplier'] = $game_config['energy_multiplier'] ?? 1;
            [$parse['enable_link'], $parse['name_link'], $parse['url_link']] = [$game_config['link_enable'], $game_config['link_name'], $game_config['link_url']];
            foreach (['bot_name', 'bot_address', 'ban_duration', 'enable_bot', 'stat_settings'] as $key) {
                $parse[$key] = stripslashes($game_config[$key]);
            }
            // Settings stored as 0/1: shown as check boxes (a hidden 0 is sent when unchecked).
            foreach (['link_enable' => 'enable_link_on', 'enable_announces' => 'enable_announces_on', 'enable_marchand' => 'enable_marchand_on', 'enable_notes' => 'enable_notes_on', 'enable_bot' => 'enable_bot_on'] as $key => $flag) {
                $parse[$flag] = (string) ($game_config[$key] ?? '0') === '1';
            }
            $checked = static fn (string $key): string => $game_config[$key] == 1 ? " checked = 'checked' " : '';
            $parse['closed'] = $checked('game_disable');
            $parse['close_reason'] = stripslashes($game_config['close_reason']);
            $parse['newsframe'] = $checked('OverviewNewsFrame');
            $parse['NewsTextVal'] = stripslashes($game_config['OverviewNewsText']);
            $parse['googlead'] = $checked('OverviewBanner');
            $parse['GoogleAdVal'] = stripslashes($game_config['OverviewClickBanner']);
            $parse['debug'] = $checked('debug');
            $parse['bannerframe'] = $checked('ForumBannerFrame');
            Page::display(Template::render('admin/options_body', $parse), $lang['adm_opt_title'], false, true);
        }

        Csrf::requirePost();
        $on = static fn (string $field): bool => isset($_POST[$field]) && $_POST[$field] == 'on';
        // Switches with their text: form switch => [setting, its text setting, form text field].
        foreach (['closed' => ['game_disable', 'close_reason', 'close_reason'], 'newsframe' => ['OverviewNewsFrame', 'OverviewNewsText', 'NewsText'], 'googlead' => ['OverviewBanner', 'OverviewClickBanner', 'GoogleAds']] as $switch => [$key, $textKey, $field]) {
            $game_config[$key] = $on($switch) ? '1' : '0';
            $game_config[$textKey] = $on($switch) ? addslashes($_POST[$field]) : '';
        }
        $game_config['ForumBannerFrame'] = $on('bannerframe') ? '1' : '0';
        $game_config['debug'] = $on('debug') ? '1' : '0';
        foreach (['game_name', 'forum_url'] as $key) {
            if (isset($_POST[$key]) && $_POST[$key] != '') {
                $game_config[$key] = $_POST[$key];
            }
        }
        foreach (self::NUMERIC_SETTINGS as $field => $key) {
            if (isset($_POST[$field]) && is_numeric($_POST[$field])) {
                $game_config[$key] = $_POST[$field];
            }
        }
        $game_config['link_name'] = addslashes($_POST['name_link_']);
        $game_config['link_url'] = $_POST['url_link_'];
        $game_config['banner_source_post'] = $_POST['banner_source_post'];
        $game_config['bot_name'] = addslashes($_POST['name_bot']);
        $game_config['bot_address'] = addslashes($_POST['adress_bot']);
        // 1 point = how many resources.
        $previousResourcesPerPoint = (float) $game_config['stat_settings'];
        if (isset($_POST['stat_settings']) && is_numeric($_POST['stat_settings']) && $_POST['stat_settings'] >= 1) {
            $game_config['stat_settings'] = $_POST['stat_settings'];
        }
        // The lobby settings (Core\Config::LOBBY_SETTINGS, shared by every universe) change only for lobby administrators.
        $save = static function (array $keys) use (&$game_config): void {
            foreach ($keys as $key) {
                if (!in_array($key, \Xmke\Xnova\Core\Config::LOBBY_SETTINGS, true) || \Xmke\Xnova\Lobby\Account::isLobbyAdmin()) {
                    \Xmke\Xnova\Core\Config::set($key, (string) ($key === 'energy_multiplier' ? $game_config[$key] ?? 1 : $game_config[$key]));
                }
            }
        };
        $save(['game_disable', 'close_reason', 'stat_settings']);
        // Stored points are worth the new number of resources from now on.
        Scoreboard::rescale($previousResourcesPerPoint, (float) $game_config['stat_settings']);
        $save(['forum_url', 'game_name', 'game_speed', 'fleet_speed', 'resource_multiplier', 'energy_multiplier', 'OverviewNewsFrame', 'OverviewNewsText',
            'OverviewBanner', 'OverviewClickBanner', 'ForumBannerFrame', 'banner_source_post', 'link_enable', 'link_name', 'link_url', 'initial_fields',
            'metal_basic_income', 'crystal_basic_income', 'deuterium_basic_income', 'energy_basic_income', 'bot_name', 'bot_address', 'ban_duration',
            'enable_bot', 'enable_announces', 'enable_marchand', 'enable_notes', 'debug']);
        StaffLog::record('settings', StaffLog::TARGET_UNIVERSE, 0, '', implode(', ', array_map(static fn (string $key): string => $key . '=' . $game_config[$key], array_filter(['game_name', 'game_speed', 'fleet_speed', 'resource_multiplier', 'energy_multiplier', 'game_disable'], static fn (string $key): bool => isset($game_config[$key])))));
        Page::adminMessage('Options changees avec succes !', 'Succes', 'lime');
    }

    /** Resets this universe, keeping the players active during the last 15 days with their home planet name. */
    public function resetUniverse(): void
    {
        global $lang;
        Language::load('admin/interface');
        if (($_POST['mode'] ?? '') !== 'reset') {
            Page::display(Template::render('admin/reset_body', ['csrf_token' => Csrf::token()] + $lang), $lang['adm_rz_ttle'], false, true);
        }
        Csrf::requirePost();
        Page::requireLevel(LEVEL_ADMIN, true);
        $keptUsers = Database::fetchAll(
            'SELECT u.account_id, u.username, u.lang, u.authlevel, u.galaxy, u.`system`, u.planet, u.register_time, p.name AS planet_name
		 FROM {{table}}users AS u JOIN {{table}}planets AS p ON p.id = u.id_planet AND p.universe_id = {{universe}}
		 WHERE u.universe_id = {{universe}} AND u.onlinetime > ? AND p.name <> \'\'',
            '', [time() - 15 * 24 * 60 * 60]
        );
        // Deleting the accounts fires the triggers that remove their planets, statistics and technologies.
        foreach (['users', 'fleet_groups', 'alliance', 'announcements', 'banned', 'buddy', 'galaxy', 'fleets', 'missile_attacks', 'moons', 'messages', 'notes', 'combat_reports', 'statpoints', 'planets', 'multi', 'declared', 'stock_accounts'] as $table) {
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}}', $table);
        }
        foreach ($keptUsers as $kept) {
            Database::query(
                'INSERT INTO {{table}} SET universe_id = {{universe}}, `account_id` = ?, `username` = ?, `lang` = ?, `id_planet` = 0, `authlevel` = ?, `galaxy` = ?, `system` = ?, `planet` = ?, `register_time` = ?;',
                'users', [$kept['account_id'], $kept['username'], $kept['lang'], $kept['authlevel'], $kept['galaxy'], $kept['system'], $kept['planet'], $kept['register_time']]
            );
            $newUserId = Database::lastInsertId();
            PlanetFactory::createPlanet($kept['galaxy'], $kept['system'], $kept['planet'], $newUserId, $kept['planet_name'], true);
            $planet = Database::fetch('SELECT `id` FROM {{table}} WHERE universe_id = {{universe}} AND `id_owner` = ? LIMIT 1;', 'planets', [$newUserId]);
            Database::query('UPDATE {{table}} SET `id_planet` = ?, `current_planet` = ? WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$planet['id'], $planet['id'], $newUserId]);
        }
        Database::query('UPDATE {{table}} SET `config_value` = ? WHERE universe_id = {{universe}} AND `config_name` = \'users_amount\' LIMIT 1;', 'config', [count($keptUsers)]);
        StaffLog::record('reset', StaffLog::TARGET_UNIVERSE, 0, '', count($keptUsers) . ' players kept');
        Page::adminMessage(count($keptUsers) . $lang['adm_rz_done'], $lang['adm_rz_ttle'], 'lime');
    }

    public function clearTemplateCache(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::load('admin/interface');
        if (!Request::isPost()) { // the token is checked by the front controller
            Page::display(Template::render('admin/clearTplCache', $lang), $lang['adm_cache_title'], false, true);
        }
        $baseGameDir = rtrim(ROOT_PATH, '/\\');
        $deleted = 0;
        // Templates compiled to PHP: see Template::CACHE_DIR.
        foreach (["{$baseGameDir}/cache/*", "{$baseGameDir}/cache/admin/*", "{$baseGameDir}/cache/install/*", $baseGameDir . '/' . Template::CACHE_DIR . '/*'] as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                    // OPcache would otherwise keep serving the deleted file when it does not check timestamps.
                    if (function_exists('opcache_invalidate')) {
                        @opcache_invalidate($file, true);
                    }
                    $deleted++;
                }
            }
        }
        $deleted += LanguageCache::clear() + \Xmke\Xnova\Common\CompiledFile::clear();
        StaffLog::record('cache', StaffLog::TARGET_UNIVERSE, 0, '', $deleted . ' files');
        Page::adminMessage(Language::format($lang['adm_cache_done'], ['files' => (int) $deleted]), $lang['adm_done'], 'lime');
    }

    /** Empties the shipyard queues holding more units than a row may. */
    public function queueFixer(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_MODERATOR);
        Language::load('admin/interface');
        // Changes the database: only from the confirmation form (POST, token checked by the front controller).
        if (!Request::isPost()) {
            Page::display(Template::render('admin/queue_cleaner', $lang), $lang['adm_cleaner_title'], false, true);
        }
        $deleted = 0;
        foreach (Database::fetchAll("SELECT `id`, `id_owner`, `b_hangar`, `b_hangar_id` FROM {{table}} WHERE universe_id = {{universe}} AND `b_hangar_id` != '0';", 'planets') as $planet) {
            $queueData = $planet['b_hangar_id'] ?? '';
            $queue = SerializedArray::decode($queueData);
            if ($queue === [] && str_contains($queueData, ',')) {
                $queue = array_map(static fn ($entry) => explode(',', $entry), explode(';', $queueData));
            }
            foreach ($queue as $entry) {
                if (is_array($entry) && ($entry['qty'] ?? $entry[1] ?? 0) > MAX_FLEET_OR_DEFS_PER_ROW) {
                    Database::query("UPDATE {{table}} SET `b_hangar` = '0', `b_hangar_id` = '0' WHERE universe_id = {{universe}} AND `id` = ?;", 'planets', [$planet['id']]);
                    $deleted++;
                    break;
                }
            }
        }
        StaffLog::record('queue_fix', StaffLog::TARGET_UNIVERSE, 0, '', $deleted . ' queues');
        Page::adminMessage($deleted > 0 ? $lang['adm_cleaned'] . ' ' . $deleted : $lang['adm_done'], $lang['adm_cleaner_title'], 'lime');
    }

    public function errors(): void
    {
        global $lang;
        Language::load('admin/interface');
        Page::requireLevel(LEVEL_ADMIN);
        if (isset($_GET['delete']) || isset($_GET['deleteall'])) {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $delete = filter_var($_POST['delete'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($delete !== false) {
                Database::query('DELETE FROM {{table}} WHERE error_id = ?', 'errors', [$delete]);
            } elseif (($_POST['deleteall'] ?? '') === 'yes') {
                Database::query('TRUNCATE TABLE {{table}}', 'errors');
            }
            StaffLog::record('errors_purge', StaffLog::TARGET_UNIVERSE, 0, '', $delete !== false ? '#' . $delete : 'all');
            Request::redirect('index.php?page=admin/errors');
        }
        $errors = array_map(static fn (array $u): array => [
            'id' => (int) $u['error_id'], 'type' => $u['error_type'] ?? '', 'date' => date('d/m/Y H:i:s', (int) $u['error_time']),
            'text' => Html::lines((string) ($u['error_text'] ?? '')),
        ], Database::fetchAll('SELECT error_id, error_type, error_time, error_text FROM {{table}} ORDER BY error_time DESC', 'errors'));
        Page::display(Template::render('admin/errors_body', ['errors' => $errors, 'csrf_token' => Csrf::token(), 'errors_count' => count($errors)] + $lang), 'Errors', false, true);
    }

    /** Creates random players (planets, buildings, research, fleets, defenses). */
    public function randomPlayers(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::load('admin/randomplayers');
        if (Request::isPost() && ($_POST['mode'] ?? '') === 'fill') {
            $this->fillUniverse();
        }
        if (Request::isPost()) {
            $count = (int) ($_POST['count'] ?? 0);
            $profile = PlayerProfile::fromSlider((int) ($_POST['profile'] ?? -1));
            if ($count < 1 || $count > RandomPlayerGenerator::MAX_PER_RUN) {
                Page::adminMessage(Language::format($lang['rnd_bad_count'], ['maximum' => RandomPlayerGenerator::MAX_PER_RUN]), $lang['rnd_title']);
            }
            set_time_limit(0);
            $started = microtime(true);
            $created = (new RandomPlayerGenerator())->generate($count, $profile);
            $lines = [Language::format($lang['rnd_done'], [
                'players' => (int) $created,
                'profile' => $lang['rnd_profile_' . $profile->value],
                'seconds' => number_format(microtime(true) - $started, 1, '.', ''),
            ])];
            if ($created < $count) {
                $lines[] = $lang['rnd_universe_full'];
            }
            $lines[] = $lang['rnd_update_stats'];
            StaffLog::record('random_players', StaffLog::TARGET_UNIVERSE, 0, '', $created . ' players');
            Page::adminMessage(Template::render('admin/lines', ['lines' => $lines]), $lang['rnd_title'], 'lime');
        }
        $free = RandomPlayerGenerator::freeSlots();
        Page::display(Template::render('admin/random_players', [
            'max_players' => RandomPlayerGenerator::MAX_PER_RUN,
            'free_slots' => Language::format($lang['rnd_free_slots'], ['total' => Format::number($free['total']), 'home' => Format::number($free['home'])]),
            'can_fill' => $free['home'] > 0,
            'default_profile' => array_search(PlayerProfile::Random, PlayerProfile::SLIDER, true),
            'profile_labels' => implode('|', array_map(static fn (PlayerProfile $profile): string => $lang['rnd_profile_' . $profile->value], PlayerProfile::SLIDER)),
        ] + $lang), $lang['rnd_title'], false, true);
    }

    /**
     * Fills the free space of the universe with random players, by steps of FILL_STEP seconds:
     * each step ends with a page that sends the next one (no request runs long enough to be cut
     * by the web server), until no free home position is left.
     */
    private function fillUniverse(): never
    {
        global $lang;
        $profile = PlayerProfile::fromSlider((int) ($_POST['profile'] ?? -1));
        $total = max(0, (int) ($_POST['created'] ?? 0));
        $started = (float) ($_POST['started'] ?? 0) ?: microtime(true);
        set_time_limit(0);
        $step = (new RandomPlayerGenerator())->fill($profile, self::FILL_STEP);
        $total += $step['created'];
        $free = RandomPlayerGenerator::freeSlots();
        // Nothing created in a whole step: stop rather than loop.
        if ($step['full'] || $step['created'] === 0) {
            StaffLog::record('random_players', StaffLog::TARGET_UNIVERSE, 0, '', $total . ' players (fill)');
            Page::adminMessage(Template::render('admin/lines', ['lines' => [
                Language::format($lang['rnd_done'], [
                    'players' => $total, 'profile' => $lang['rnd_profile_' . $profile->value],
                    'seconds' => number_format(microtime(true) - $started, 1, '.', ''),
                ]),
                Language::format($lang['rnd_free_slots'], ['total' => Format::number($free['total']), 'home' => Format::number($free['home'])]),
                $lang['rnd_universe_full'],
                $lang['rnd_update_stats'],
            ]]), $lang['rnd_title'], 'lime');
        }
        Page::display(Template::render('admin/random_players_fill', [
            'progress' => Language::format($lang['rnd_fill_progress'], [
                'players' => Format::number($total),
                'seconds' => number_format(microtime(true) - $started, 0, '.', ''),
            ]),
            'free_slots' => Language::format($lang['rnd_free_slots'], ['total' => Format::number($free['total']), 'home' => Format::number($free['home'])]),
            'profile' => (int) array_search($profile, PlayerProfile::SLIDER, true),
            'created' => $total,
            'started' => sprintf('%.3f', $started),
        ] + $lang), $lang['rnd_title'], false, true);
    }

    /** Seconds of generation per request when the universe is filled. */
    private const float FILL_STEP = 20.0;

    /**
     * Points follow each game event; this tool rebuilds them from the game state
     * (after a manual database change) and refreshes the rankings.
     */
    public function statBuilder(): void
    {
        global $lang;
        if (PHP_SAPI !== 'cli') {
            Page::requireLevel(LEVEL_MODERATOR, true);
        }
        Language::load('admin/interface');
        if (PHP_SAPI !== 'cli') {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                Page::adminMessage(Template::render('admin/statbuilder_form', $lang), $lang['adm_stat_title'], 'blue');
            }
            Csrf::requirePost();
        }
        set_time_limit(0);
        if (PHP_SAPI === 'cli') {
            // Command line: every universe that is not archived.
            $players = 0;
            foreach (Universes::all() as $universe) {
                if (!Universes::isArchived($universe)) {
                    $players += Universe::within((int) $universe['id'], static fn (): int => Scoreboard::recalculateAll());
                }
            }
        } else {
            $players = Scoreboard::recalculateAll();
        }
        StaffLog::record('statbuilder', StaffLog::TARGET_UNIVERSE, 0, '', $players . ' players');
        Page::adminMessage(Language::format($lang['adm_stat_done'], ['players' => (int) $players]), $lang['adm_stat_title'], 'lime');
    }
}
