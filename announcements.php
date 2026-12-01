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

use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Format;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

// Classified ads: players offer resources in exchange for others.
$resourceFields = ['metal_offered', 'crystal_offered', 'deuterium_offered', 'metal_wanted', 'crystal_wanted', 'deuterium_wanted'];
$action = (string) ($_GET['action'] ?? '');

if ($action === 'delete' && Request::isPost()) {
    Database::query('DELETE FROM {{table}} WHERE id = ? AND user = ?', 'announcements', [(int) ($_POST['id'] ?? 0), $user['username']]);
    header('Location: announcements.php', true, 303);
    exit;
}

if ($action === 'add' && Request::isPost()) {
    $amounts = [];
    foreach ($resourceFields as $field) {
        $amounts[] = max(0, (int) filter_var($_POST[$field] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]));
    }
    if (array_sum($amounts) === 0) {
        Page::message($lang['ann_invalid'] . '<br><br><a href="announcements.php">' . $lang['ann_back'] . '</a>', $lang['ann_title']);
    }
    Database::query(
        'INSERT INTO {{table}} SET user = ?, galaxy = ?, `system` = ?, metal_offered = ?, crystal_offered = ?, deuterium_offered = ?,
         metal_wanted = ?, crystal_wanted = ?, deuterium_wanted = ?',
        'announcements', [$user['username'], $planetrow['galaxy'], $planetrow['system'], ...$amounts]
    );
    Page::message($lang['ann_saved'] . '<br><br><a href="announcements.php">' . $lang['ann_back'] . '</a>', $lang['ann_title']);
}

if ($action === 'add') {
    $rows = '';
    foreach (['offered' => $lang['ann_offered'], 'wanted' => $lang['ann_wanted']] as $kind => $label) {
        $rows .= '<tr><td class="c" colspan="2"><b>' . $label . '</b></td></tr>';
        foreach (['metal' => $lang['Metal'], 'crystal' => $lang['Crystal'], 'deuterium' => $lang['Deuterium']] as $material => $name) {
            $rows .= '<tr><th>' . $name . '</th><th><input type="number" min="0" value="0" name="' . $material . '_' . $kind . '"></th></tr>';
        }
    }
    $page = '<br><form action="announcements.php?action=add" method="post"><table width="600">'
        . '<tr><td class="c" colspan="2"><b>' . $lang['ann_add'] . '</b></td></tr>' . $rows
        . '<tr><th colspan="2"><input type="submit" value="' . Html::escape($lang['ann_send']) . '"></th></tr></table></form>';
    Page::display($page, $lang['ann_add']);
}

$announcements = Database::query(
    'SELECT id, user, galaxy, `system`, metal_offered, crystal_offered, deuterium_offered, metal_wanted, crystal_wanted, deuterium_wanted
     FROM {{table}} ORDER BY id DESC LIMIT 200',
    'announcements'
);
$page = '<br><table width="600">'
    . '<tr><td class="c" colspan="10">' . $lang['ann_title'] . '</td></tr>'
    . '<tr><th colspan="3">' . $lang['ann_delivery'] . '</th><th colspan="3">' . $lang['ann_offered'] . '</th><th colspan="3">' . $lang['ann_wanted'] . '</th><th>' . $lang['ann_action'] . '</th></tr>'
    . '<tr><th>' . $lang['ann_seller'] . '</th><th>' . $lang['ann_galaxy'] . '</th><th>' . $lang['ann_system'] . '</th>'
    . str_repeat('<th>' . $lang['Metal'] . '</th><th>' . $lang['Crystal'] . '</th><th>' . $lang['Deuterium'] . '</th>', 2) . '<th></th></tr>';
while ($ad = $announcements->fetch(PDO::FETCH_ASSOC)) {
    $page .= '<tr><th>' . Html::escape($ad['user']) . '</th><th>' . (int) $ad['galaxy'] . '</th><th>' . (int) $ad['system'] . '</th>';
    foreach ($resourceFields as $field) {
        $page .= '<th>' . Format::number($ad[$field]) . '</th>';
    }
    $page .= '<th>';
    if ($ad['user'] === $user['username']) {
        $page .= '<form action="announcements.php?action=delete" method="post"><input type="hidden" name="id" value="' . (int) $ad['id'] . '">'
            . '<input type="submit" value="' . Html::escape($lang['ann_delete']) . '"></form>';
    }
    $page .= '</th></tr>';
}
$page .= '<tr><th colspan="10"><a href="announcements.php?action=add">' . $lang['ann_add'] . '</a></th></tr></table>';

Page::display($page, $lang['ann_title'], false);
