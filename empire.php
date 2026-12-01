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
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

define('INSIDE', true);
define('INSTALL', false);
require_once dirname(__FILE__) . '/common.php';

Language::load('imperium');

$user = Player::withTechnology($user);
// Planets already loaded by common.php, in the order chosen in the options
// (name and coordinates sorting used to be swapped here).
$planet = \Xmke\Xnova\Game\PlayerPlanets::sorted($user);
$parse  = $lang;

$parse['mount'] = count($planet ?? []) + 1;
// First table: images and coordinates
$row  = Template::get('empire_row');
$row2 = Template::get('empire_row2');

$parse['file_images'] 		= "";
$parse['file_names'] 		= "";
$parse['file_coordinates'] 	= "";
$parse['file_fields'] 		= "";
$parse['file_metal'] 		= "";
$parse['file_crystal'] 		= "";
$parse['file_deuterium'] 	= "";
$parse['file_energy'] 		= "";
foreach ($planet as $p) {
	// {file_images}
	$data['text'] = '<a href="overview.php?cp=' . $p['id'] . '&amp;re=0"><img src="skins/epicblue/planeten/small/s_' . $p['image'] . '.jpg" border="0" height="71" width="75"></a>';
	$parse['file_images'] .= $MustacheEngine->render($row, $data);
	// {file_names}
	$data['text'] = Html::escape($p['name']);
	$parse['file_names'] .= $MustacheEngine->render($row2, $data);
	// {file_coordinates}
	$data['text'] = "[<a href=\"galaxy.php?mode=3&galaxy={$p['galaxy']}&system={$p['system']}\">{$p['galaxy']}:{$p['system']}:{$p['planet']}</a>]";
	$parse['file_coordinates'] .= $MustacheEngine->render($row2, $data);
	// {file_fields}
	$data['text'] = $p['field_current'] . '/' . $p['field_max'];
	$parse['file_fields'] .= $MustacheEngine->render($row2, $data);
	// {file_metal}
	$data['text'] = '<a href="resources.php?cp=' . $p['id'] . '&amp;re=0&amp;planettype=' . $p['planet_type'] . '">' . Format::number($p['metal']) . '</a> / ' . Format::number($p['metal_perhour']);
	$parse['file_metal'] .= $MustacheEngine->render($row2, $data);
	// {file_crystal}
	$data['text'] = '<a href="resources.php?cp=' . $p['id'] . '&amp;re=0&amp;planettype=' . $p['planet_type'] . '">' . Format::number($p['crystal']) . '</a> / ' . Format::number($p['crystal_perhour']);
	$parse['file_crystal'] .= $MustacheEngine->render($row2, $data);
	// {file_deuterium}
	$data['text'] = '<a href="resources.php?cp=' . $p['id'] . '&amp;re=0&amp;planettype=' . $p['planet_type'] . '">' . Format::number($p['deuterium']) . '</a> / ' . Format::number($p['deuterium_perhour']);
	$parse['file_deuterium'] .= $MustacheEngine->render($row2, $data);
	// {file_energy}
	$data['text'] = Format::number($p['energy_max'] - $p['energy_used']) . ' / ' . Format::number($p['energy_max']);
	$parse['file_energy'] .= $MustacheEngine->render($row2, $data);

	foreach (array_merge($reslist['build'], $reslist['tech'], $reslist['fleet'], $reslist['defense']) as $i) {
		$res = $resource[$i] ?? '';
		$planetQuantity = $p[$res] ?? 0;
		$userQuantity = $user[$res] ?? 0;
		if (in_array($i, $reslist['build']))
			$data['text'] = ($planetQuantity    == 0) ? '-' : "<a href=\"buildings.php?cp={$p['id']}&amp;re=0&amp;planettype={$p['planet_type']}\">{$planetQuantity}</a>";
		elseif (in_array($i, $reslist['tech']))
			$data['text'] = ($userQuantity == 0) ? '-' : "<a href=\"buildings.php?mode=research&cp={$p['id']}&amp;re=0&amp;planettype={$p['planet_type']}\">{$userQuantity}</a>";
		elseif (in_array($i, $reslist['fleet']))
			$data['text'] = ($planetQuantity    == 0) ? '-' : "<a href=\"buildings.php?mode=fleet&cp={$p['id']}&amp;re=0&amp;planettype={$p['planet_type']}\">{$planetQuantity}</a>";
		elseif (in_array($i, $reslist['defense']))
			$data['text'] = ($planetQuantity    == 0) ? '-' : "<a href=\"buildings.php?mode=defense&cp={$p['id']}&amp;re=0&amp;planettype={$p['planet_type']}\">{$planetQuantity}</a>";

		$r[$i] = ($r[$i] ?? '') . $MustacheEngine->render($row2, $data);
	}
}

// {building_row}
$parse['building_row'] = "";
foreach ($reslist['build'] as $a => $i) {
	$data['text'] = $lang['tech'][$i] ?? (string) $i;
	$parse['building_row'] .= "<tr>" . $MustacheEngine->render($row2, $data) . ($r[$i] ?? '') . "</tr>";
}
// {technology_row}
$parse['technology_row'] = "";
foreach ($reslist['tech'] as $a => $i) {
	$data['text'] = $lang['tech'][$i] ?? (string) $i;
	$parse['technology_row'] .= "<tr>" . $MustacheEngine->render($row2, $data) . ($r[$i] ?? '') . "</tr>";
}
// {fleet_row}
$parse['fleet_row'] = "";
foreach ($reslist['fleet'] as $a => $i) {
	$data['text'] = $lang['tech'][$i] ?? (string) $i;
	$parse['fleet_row'] .= "<tr>" . $MustacheEngine->render($row2, $data) . ($r[$i] ?? '') . "</tr>";
}
// {defense_row}
$parse['defense_row'] = "";
foreach ($reslist['defense'] as $a => $i) {
	$data['text'] = $lang['tech'][$i] ?? (string) $i;
	$parse['defense_row'] .= "<tr>" . $MustacheEngine->render($row2, $data) . ($r[$i] ?? '') . "</tr>";
}

$page = $MustacheEngine->render(Template::get('empire_table'), $parse);

Page::display($page, $lang['imperium_vision'], false);
// Created by Perberos. All rights reserved (C) 2006
