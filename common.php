<?php
/**
 * This file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

require_once __DIR__ . '/includes/error-reporting.php';
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

require realpath(dirname(__FILE__)) . '/vendor/autoload.php';

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\DueEvents;
use Xmke\Xnova\Game\PlayerPlanets;
use Xmke\Xnova\View\Template;

$StartPageGeneration = microtime(true);
session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_httponly' => 1,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
]);

define('ROOT_PATH', realpath(dirname(__FILE__)) . DIRECTORY_SEPARATOR);

$MustacheEngine = Template::engine();

define('VERSION', '2021a');

if (!is_file(ROOT_PATH . 'config.php') || filesize(ROOT_PATH . 'config.php') === 0) {
    header('Location: install/');
    die();
}

$game_config   = array();
$user          = array();
$lang          = array();
$IsUserChecked = false;

define('DEFAULT_SKINPATH', 'skins/epicblue/');
define('TEMPLATE_DIR', realpath(ROOT_PATH . '/templates/'));
define('TEMPLATE_NAME', 'OpenGame');

include(ROOT_PATH . 'includes/constants.php');
include(ROOT_PATH . 'includes/functions.php');
include(ROOT_PATH . 'includes/unlocalised.php');
// Game functions (one function or a small group of related functions per file).
foreach (glob(ROOT_PATH . 'includes/functions/*.php') as $functionFile) {
    require_once $functionFile;
}
include(ROOT_PATH . 'language/' . Language::DEFAULT_LANGUAGE . '/lang_info.cfg');
include(ROOT_PATH . 'includes/vars.php');
include(ROOT_PATH . 'includes/strings.php');

// Every state-changing form must carry the session CSRF token (added to all
// rendered forms by display()); a few scripts check it themselves.
if (isPostRequest() && !defined('CSRF_CHECKED_BY_PAGE')) {
    requireCsrfPost();
}

$game_config = Config::all();
if (($game_config['debug'] ?? '0') === '1') {
    Database::enableQueryLog();
}

if (!defined('DISABLE_IDENTITY_CHECK')) {
    $Result        = CheckTheUser ( $IsUserChecked );
    $IsUserChecked = $Result['state'];
    $user          = $Result['record'];
}

includeLang('system');
includeLang('tech');

// Pages with OPTIONAL_IDENTITY_CHECK (contact) are public but still recognise a logged-in player.
if (empty($user) && !defined('DISABLE_IDENTITY_CHECK') && !defined('OPTIONAL_IDENTITY_CHECK')) {
    header('Location: login.php');
    exit(0);
}

if (!empty($user) && !empty($game_config['game_disable']) && (int) $user['authlevel'] === LEVEL_PLAYER) {
    http_response_code(503);
    header('Retry-After: 300');
    message(nl2br(htmlspecialchars(stripslashes($game_config['close_reason'] ?? 'Maintenance'))), $game_config['game_name']);
}

if (!empty($user) && !defined('QRYLESS')) {
    // One query finds the due fleets and missiles; nothing else runs when none are due.
    $dueAt = time();
    $dueEvents = DueEvents::find($dueAt);
    ProcessDueFleets($dueEvents['fleets'], $dueAt);
    if ($dueEvents['missiles'] !== []) {
        $pendingMissiles = $dueEvents['missiles'];
        require ROOT_PATH . 'includes/missile_impacts.php';
    }
    // Ranks and alliance totals follow the points every few minutes (no query in between).
    \Xmke\Xnova\Game\Score\Scoreboard::refreshRanks($dueAt);
}

if (!empty($user) && !defined('QRYLESS')) {
    // All planets and moons of the player in one query (current planet, planet
    // selector, overview); loaded after the fleets so arrivals are included.
    SetSelectedPlanet($user);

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

    CheckPlanetUsedFields($planetrow);
    
} else {
    $planetrow = array();
}
