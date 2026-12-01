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
use Xmke\Xnova\View\Page;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

Language::load('messages');
Language::load('system');

$Mode = $_GET['mode'] ?? '';

if ($Mode != 'add') {

    $parse = $lang;
    $parse['Declaration']     = $lang['Declaration'] ?? 'Multi-account declaration';
    $parse['DeclarationText'] = $lang['DeclarationText'] ?? 'Explain why the accounts share an internet connection.';

    $page = $MustacheEngine->render(Template::get('multi'), $parse);
    Page::display($page, $lang['messages'] ?? $parse['Declaration']);

}
if ($Mode == 'add') {
    $MessageText = $_POST['text'] ?? '';
    if (!is_string($MessageText) || trim($MessageText) === '') {
        http_response_code(400);
        exit;
    }
    $PlayerName = $user['username'];

    Database::query('INSERT INTO {{table}} SET player=?, sharer=0, reason=?', 'multi', [$user['id'], $MessageText]);

    Page::message($lang['sys_request_ok'], $lang['sys_ok']);

}
// Multiple-account declaration.
// Written by Tom for XNova.