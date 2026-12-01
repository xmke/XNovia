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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

$searchtext = is_string($_POST['searchtext'] ?? null) ? $_POST['searchtext'] : '';
$type = $_POST['type'] ?? '';
Language::load('search');

$search_results = '';
$pattern = Database::containsPattern((string) $searchtext);
$results = null;
if ($type === 'playername') {
    $results = Database::query(
        'SELECT u.id, u.username, u.galaxy, u.system, u.planet, p.name AS planet_name, a.ally_name, a.ally_tag
         FROM {{table}}users AS u
         LEFT JOIN {{table}}planets AS p ON p.id = u.id_planet
         LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id AND u.ally_request = 0
         WHERE u.username LIKE ? LIMIT 30',
        '', [$pattern]
    );
} elseif ($type === 'planetname') {
    $results = Database::query(
        'SELECT u.id, u.username, p.galaxy, p.system, p.planet, p.name AS planet_name, a.ally_name, a.ally_tag
         FROM {{table}}planets AS p
         JOIN {{table}}users AS u ON u.id = p.id_owner
         LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id AND u.ally_request = 0
         WHERE p.name LIKE ? LIMIT 30',
        '', [$pattern]
    );
} elseif ($type === 'allytag' || $type === 'allyname') {
    $column = $type === 'allytag' ? 'ally_tag' : 'ally_name';
    $results = Database::query(
        "SELECT a.ally_tag, a.ally_name, a.ally_members,
                COALESCE((SELECT s.total_points FROM {{table}}statpoints AS s
                          WHERE s.id_owner = a.id AND s.stat_type = 2 AND s.stat_code = 1 LIMIT 1), 0) AS ally_points
         FROM {{table}}alliance AS a WHERE a.{$column} LIKE ? LIMIT 30",
        '',  [$pattern]
    );
}

if ($results !== null) {
    $allianceSearch = $type === 'allytag' || $type === 'allyname';
    $table = Template::get($allianceSearch ? 'search_ally_table' : 'search_user_table');
    $row = Template::get($allianceSearch ? 'search_ally_row' : 'search_user_row');
    $resultList = '';
    while ($result = $results->fetch(PDO::FETCH_ASSOC)) {
        if ($allianceSearch) {
            $result['ally_points'] = Format::number($result['ally_points']);
        } else {
            $result['position'] = '-';
            $result['coordinated'] = "{$result['galaxy']}:{$result['system']}:{$result['planet']}";
            $result['buddy_request'] = $lang['buddy_request'];
            $result['write_a_messege'] = $lang['write_a_messege'];
        }
        $result['ally_url_tag'] = rawurlencode($result['ally_tag'] ?? '');
        $resultList .= $MustacheEngine->render($row, $result);
    }
    if ($resultList !== '') {
        $lang['result_list'] = $resultList;
        $search_results = $MustacheEngine->render($table, $lang);
    }
}

$lang['type_playername'] = (isset($_POST['type']) && $_POST["type"] == "playername") ? " SELECTED" : "";
$lang['type_planetname'] = (isset($_POST['type']) && $_POST["type"] == "planetname") ? " SELECTED" : "";
$lang['type_allytag'] = (isset($_POST['type']) && $_POST["type"] == "allytag") ? " SELECTED" : "";
$lang['type_allyname'] = (isset($_POST['type']) && $_POST["type"] == "allyname") ? " SELECTED" : "";
$lang['searchtext'] = $searchtext;
$lang['search_results'] = $search_results;
//esto es algo repetitivo ... w
$page = $MustacheEngine->render(Template::get('search_body'), $lang);
Page::display($page,$lang['Search']);