<?php
/**
 * Tis file is part of XNova:Legacies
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

use Xmke\Xnova\View\Page;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Template;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';
if ((int) $user['authlevel'] !== LEVEL_ADMIN) {
    http_response_code(403);
    Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
}

Language::load('admin/change_password');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    Csrf::requirePost();
}
if (is_string($_POST['md5q'] ?? null) && $_POST['md5q'] !== '' && is_string($_POST['user'] ?? null)) {
    $result = Database::query(
        'UPDATE {{table}} SET password = ? WHERE username = ? AND authlevel < ?',
        'users', [\Xmke\Xnova\Common\Authentication::hash($_POST['md5q']), $_POST['user'], LEVEL_ADMIN]
    );
    if ($result->rowCount() === 0) {
        http_response_code(403);
        Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
    }
    Page::message('OK !', 'Information');
}

$page = $MustacheEngine->render(Template::get('admin/change_password'), $lang + ['csrf_token' => Csrf::token()]);
Page::display($page, $lang['md5_title'], false, true);
