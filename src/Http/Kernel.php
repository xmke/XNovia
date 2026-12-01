<?php

// Bootstrap moved from common.php. The page controllers still read the game state from
// the global variables it sets ($user, $planetrow, $lang, $game_config, $resource...).

namespace Xmke\Xnova\Http;

use Xmke\Xnova\Common\CurrentUser;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\PlanetSelection;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\DueEvents;
use Xmke\Xnova\Game\Fleet\FleetProcessor;
use Xmke\Xnova\Game\Missile\MissileImpacts;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Game\PlayerPlanets;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Front controller: finds the page of the request, prepares the game state and runs it.
 */
final class Kernel
{
    private static ?Route $route = null;
    private static string $routeName = '';

    /** Page being run (null in the installer and command line tools). */
    public static function route(): ?Route
    {
        return self::$route;
    }

    public static function routeName(): string
    {
        return self::$routeName;
    }

    public static function run(): void
    {
        if (PHP_SAPI === 'cli') {
            parse_str(implode('&', array_slice($_SERVER['argv'] ?? [], 1)), $_GET);
        }
        $name = is_string($_GET['page'] ?? null) && $_GET['page'] !== '' ? $_GET['page'] : Routes::DEFAULT;
        $route = Routes::find($name);
        if (PHP_SAPI === 'cli' && ($route === null || !$route->cli)) {
            fwrite(STDERR, "This page cannot run from the command line.\n");
            exit(1);
        }
        self::sendHeaders();
        if ($route === null) {
            http_response_code(404);
            exit;
        }
        self::$route = $route;
        self::$routeName = $name;
        self::boot($route);
        (new $route->controller())->handle();
    }

    /** URL of a page of the game, e.g. Kernel::url('buildings', ['mode' => 'research']). */
    public static function url(string $page, array $query = []): string
    {
        return 'index.php?' . http_build_query(['page' => $page] + $query);
    }

    private static function sendHeaders(): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        \Xmke\Xnova\Security\ContentSecurityPolicy::send();
    }

    /**
     * Configuration, session, signed-in player, due fleets and missiles, current planet.
     */
    public static function boot(Route $route): void
    {
        global $StartPageGeneration, $MustacheEngine, $game_config, $user, $lang, $IsUserChecked, $planetrow;
        global $langInfos, $messfields, $resource, $requirements, $pricelist, $CombatCaps, $ProdGrid, $reslist;

        $StartPageGeneration = microtime(true);
        \Xmke\Xnova\Security\Session::start();
        self::defineConstants();
        $MustacheEngine = Template::engine();

        if (!Config::exists()) {
            header('Location: install/');
            exit;
        }

        $game_config = [];
        $user = [];
        $lang = [];
        $IsUserChecked = false;

        require_once ROOT_PATH . 'includes/constants.php';
        include ROOT_PATH . 'language/' . Language::DEFAULT_LANGUAGE . '/lang_info.cfg';
        include ROOT_PATH . 'includes/vars.php';

        // Every state-changing form must carry the session CSRF token (added to all rendered forms by Page::display()).
        if (Request::isPost() && $route->csrf) {
            Csrf::requirePost();
        }

        $game_config = Config::all();
        if (($game_config['debug'] ?? '0') === '1') {
            Database::enableQueryLog();
        }

        if ($route->identity !== Identity::None && PHP_SAPI !== 'cli') {
            $result = CurrentUser::check($IsUserChecked);
            $IsUserChecked = $result['state'];
            $user = $result['record'];
        }

        Language::load('system');
        Language::load('tech');

        if (empty($user) && $route->identity === Identity::Required && PHP_SAPI !== 'cli') {
            header('Location: ' . self::url('login'));
            exit;
        }

        // Administration pages: staff only, whatever the page checks itself (higher levels).
        if ($route->admin && PHP_SAPI !== 'cli' && !self::isStaff($user)) {
            http_response_code(404);
            exit;
        }

        // Code newer than the database: players wait, administrators reach the administration
        // (admin/migrations applies the update; the Docker images apply it at start).
        $migrationsPending = \Xmke\Xnova\Install\Migrator::isPending($game_config);
        if (PHP_SAPI !== 'cli' && $route->identity !== Identity::None && $migrationsPending
            && (empty($user) || (int) $user['authlevel'] < LEVEL_ADMIN || !$route->admin)) {
            http_response_code(503);
            header('Retry-After: 120');
            $isAdmin = !empty($user) && (int) $user['authlevel'] >= LEVEL_ADMIN;
            Page::message($lang[$isAdmin ? 'sys_update_pending_admin' : 'sys_update_pending'], $game_config['game_name'] ?? 'XNovia');
        }

        if (!empty($user) && !empty($game_config['game_disable']) && (int) $user['authlevel'] === LEVEL_PLAYER) {
            http_response_code(503);
            header('Retry-After: 300');
            Page::message(nl2br(htmlspecialchars(stripslashes($game_config['close_reason'] ?? 'Maintenance'))), $game_config['game_name']);
        }

        $planetrow = [];
        // While the database is older than the code, no game logic runs: fleets, missiles and
        // ranks would query the new schema (administrators only reach the migrations here).
        if (empty($user) || $route->light || $migrationsPending) {
            return;
        }

        // One query finds the due fleets and missiles; nothing else runs when none are due.
        $dueAt = time();
        $dueEvents = DueEvents::find($dueAt);
        FleetProcessor::processDue($dueEvents['fleets'], $dueAt);
        if ($dueEvents['missiles'] !== []) {
            MissileImpacts::process($dueEvents['missiles'], $dueAt);
        }
        // Ranks and alliance totals follow the points every few minutes (no query in between).
        Scoreboard::refreshRanks($dueAt);

        // All planets and moons of the player in one query (current planet, planet selector,
        // overview); loaded after the fleets so arrivals are included.
        PlanetSelection::select($user);
        $planetrow = PlayerPlanets::find((int) $user['id'], (int) $user['current_planet']);
        if ($planetrow === null && $user['id_planet'] != $user['current_planet']) {
            $planetrow = PlayerPlanets::find((int) $user['id'], (int) $user['id_planet']);
            if ($planetrow !== null) {
                $user['current_planet'] = $planetrow['id'];
                Database::query('UPDATE {{table}} SET current_planet = ? WHERE id = ?', 'users', [$planetrow['id'], $user['id']]);
            }
        }
        if ($planetrow === null) {
            http_response_code(403);
            exit;
        }
        PlanetFields::refresh($planetrow);
    }

    /** Moderator, operator or administrator. */
    public static function isStaff(array $user): bool
    {
        return isset($user['authlevel']) && (int) $user['authlevel'] >= LEVEL_MODERATOR && (int) $user['authlevel'] <= LEVEL_ADMIN;
    }

    /** Constants of the game code (paths, version, template set). */
    public static function defineConstants(): void
    {
        if (defined('ROOT_PATH')) {
            return;
        }
        define('ROOT_PATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
        define('INSIDE', true);
        define('VERSION', '2021a');
        define('DEFAULT_SKINPATH', 'skins/epicblue/');
        define('TEMPLATE_DIR', realpath(ROOT_PATH . 'templates'));
        define('TEMPLATE_NAME', 'OpenGame');
    }
}
