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

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

$testID = 216;

$reqarray = array();

function buildRequirementsTree($tree, $depth = 0)
{
    global $requirements, $lang;
    foreach ($tree as $key => $value) {
        yield ['depth' => $depth, 'name' => $key, 'qty' => $value, 'label' => $lang['tech'][$key]];
        if (isset($requirements[$key]) && is_array($requirements[$key])) {
            yield from buildRequirementsTree($requirements[$key], $depth + 1);
        }
    }
}

$Id = (int) ($_GET['techid'] ?? 0);
if (!isset($lang['tech'][$Id])) {
    http_response_code(404);
    exit;
}
$a = buildRequirementsTree($requirements[$Id] ?? []);

$requirementsRaw = "";
foreach($a as $node) {
    for($i = 0; $i < $node['depth']; $i++){
        $requirementsRaw .= "&nbsp;&nbsp;&nbsp;&nbsp;";
    }
    $rawText = $node['label'] ." (". $lang['level'] ." ". $node['qty'] .")";
    $dbName = $resource[$node['name']];
    
    if((isset($user[$dbName]) && $user[$dbName] >= $node['qty']) || (isset($planetrow[$dbName]) && $planetrow[$dbName] >= $node['qty'])){
        $requirementsRaw .= Format::green($rawText);
    }else{
        $requirementsRaw .= Format::red($rawText);
    }
    $requirementsRaw .= "<br />";
}

$PageTPL             = Template::get('techtree_details');

$parse               = $lang;
$parse['te_dt_id']   = $Id;
$parse['te_dt_name'] = $lang['tech'][$Id];
$parse['te_req_tree'] = $requirementsRaw;
$ListItems = "";

if ($Id == 12) {
    $ListItems .= "<tr><th>".$lang['tech']['31']." (".$lang['level']." 1)</th></tr>";
    $ListItems .= "<tr><td class=\"c\">2</td><tr>";
    $ListItems .= "<tr><th>".$lang['tech']['3']." (".$lang['level']." 5)</th></tr>";
    $ListItems .= "<tr><th>".$lang['tech']['113']." (".$lang['level']." 3) <a href=\"techtreedetails.php?tech=113\">[i]</a></th></tr>";
}

$parse['Liste'] = $ListItems;
$page = $MustacheEngine->render($PageTPL, $parse);

Page::display($page, $lang['Tech'], false);