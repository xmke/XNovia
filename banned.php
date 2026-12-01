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
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';


Language::load('banned');

$parse = $lang;

$query = Database::query("SELECT who, theme, `time`, longer, author FROM {{table}} ORDER BY `id`;", 'banned');
$i=0;
//@todo template dynamique Mustache
$parse['banned'] = "";
while($u = $query->fetch(PDO::FETCH_ASSOC)){
	$parse['banned'] .=
        "<tr><td class=b><center><b>".Html::escape($u['who'])."</center></td></b>".
	"<td class=b><center><b>".Html::escape($u['theme'])."</center></b></td>".
	"<td class=b><center><b>".date("d/m/Y G:i:s",$u['time'])."</center></b></td>".
	"<td class=b><center><b>".date("d/m/Y G:i:s",$u['longer'])."</center></b></td>".
	"<td class=b><center><b>".Html::escape($u['author'])."</center></b></td></tr>";
	$i++;
}

if ($i=="0")
 $parse['banned'] .= "<tr><th class=b colspan=5>" . $lang['banned_none'] . "</th></tr>";
else
  $parse['banned'] .= "<tr><th class=b colspan=5>Il y a {$i} joueurs bannis</th></tr>";

Page::display($MustacheEngine->render(Template::get('banned_body'), $parse),'Banned',true);


// Created by e-Zobar (XNova Team). All rights reversed (C) 2008