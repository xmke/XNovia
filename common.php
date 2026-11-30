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

$MustacheEngine = new Engine();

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

$query = Database::query('SELECT config_name, config_value FROM {{table}}', 'config');
while($row = $query->fetch(PDO::FETCH_ASSOC)) {
    $game_config[$row['config_name']] = $row['config_value'];
}

if (!defined('DISABLE_IDENTITY_CHECK')) {
    $Result        = CheckTheUser ( $IsUserChecked );
    $IsUserChecked = $Result['state'];
    $user          = $Result['record'];
} else if (!defined('DISABLE_IDENTITY_CHECK') && $game_config['game_disable'] && $user['authlevel'] == LEVEL_PLAYER) {
    message(stripslashes($game_config['close_reason']), $game_config['game_name']);
}

includeLang('system');
includeLang('tech');

if (empty($user) && !defined('DISABLE_IDENTITY_CHECK')) {
    header('Location: login.php');
    exit(0);
}else{
    if(!defined('QRYLESS')){
       $now = time();
    $sql =<<<SQL_EOF
    SELECT
      fleet_start_galaxy AS galaxy,
      fleet_start_system AS sys,
      fleet_start_planet AS planet,
      fleet_start_type AS planet_type
        FROM {{table}}
        WHERE `fleet_start_time` <= ?
    UNION
    SELECT
      fleet_end_galaxy AS galaxy,
      fleet_end_system AS sys,
      fleet_end_planet AS planet,
      fleet_end_type AS planet_type
        FROM {{table}}
        WHERE `fleet_end_time` <= ?
    SQL_EOF;
    
    $_fleets = Database::query($sql, 'fleets', [$now, $now]);
    while ($row = $_fleets->fetch(PDO::FETCH_BOTH)) {
        FlyingFleetHandler($row);
    }
    
    unset($_fleets); 
    }
    
}
 
include(ROOT_PATH . 'rak.php');

if (!empty($user) && !defined('QRYLESS')) {
    SetSelectedPlanet($user);
    
    $planetSql = 'SELECT p.*, g.metal AS metal_debris, g.crystal AS cristal_debris, g.id_luna, g.luna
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
