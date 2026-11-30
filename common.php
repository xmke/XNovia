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

use Mustache\Engine;
use Xmke\Xnova\Common\Language;

function getmicrotime(){
    list($usec, $sec) = explode(" ",microtime());
    return ((float)$usec + (float)$sec);
}
$StartPageGeneration = getmicrotime();
$SqlQueries = 0;
session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_httponly' => 1,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
]);

define('ROOT_PATH', realpath(dirname(__FILE__)) . DIRECTORY_SEPARATOR);

// Escaping keeps existing entities: some legacy columns (planet names) are stored pre-escaped.
$MustacheEngine = new Engine(['escape' => static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)]);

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
include(ROOT_PATH . 'includes/todofleetcontrol.php');
include(ROOT_PATH . 'language/' . Language::DEFAULT_LANGUAGE . '/lang_info.cfg');
include(ROOT_PATH . 'includes/vars.php');
include(ROOT_PATH . 'includes/db.php');
include(ROOT_PATH . 'includes/strings.php');

// Every state-changing form must carry the session CSRF token (added to all
// rendered forms by display()); a few scripts check it themselves.
if (isPostRequest() && !defined('CSRF_CHECKED_BY_PAGE')) {
    requireCsrfPost();
}

$query = Database::query('SELECT config_name, config_value FROM {{table}}', 'config');
while($row = $query->fetch(PDO::FETCH_ASSOC)) {
    $game_config[$row['config_name']] = $row['config_value'];
}

if (!defined('DISABLE_IDENTITY_CHECK')) {
    $Result        = CheckTheUser ( $IsUserChecked );
    $IsUserChecked = $Result['state'];
    $user          = $Result['record'];
}

includeLang('system');
includeLang('tech');

if (empty($user) && !defined('DISABLE_IDENTITY_CHECK')) {
    header('Location: login.php');
    exit(0);
}

if (!empty($user) && !empty($game_config['game_disable']) && (int) $user['authlevel'] === LEVEL_PLAYER) {
    http_response_code(503);
    header('Retry-After: 300');
    message(nl2br(htmlspecialchars(stripslashes($game_config['close_reason'] ?? 'Maintenance'))), $game_config['game_name']);
}

if (!empty($user) && !defined('QRYLESS')) {
    ProcessDueFleets();
    require ROOT_PATH . 'includes/missile_impacts.php';
}

if (!empty($user) && !defined('QRYLESS')) {
    SetSelectedPlanet($user);
    
    $planetSql = 'SELECT p.*, g.metal AS metal_debris, g.crystal AS crystal_debris, g.id_moon, g.moon
         FROM {{table}}planets AS p
         LEFT JOIN {{table}}galaxy AS g ON p.id = g.id_planet
         WHERE p.id = ? AND p.id_owner = ?';
    $planetrow = Database::fetch($planetSql, '', [$user['current_planet'], $user['id']]);
    if ($planetrow === null && $user['id_planet'] != $user['current_planet']) {
        $planetrow = Database::fetch($planetSql, '', [$user['id_planet'], $user['id']]);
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
