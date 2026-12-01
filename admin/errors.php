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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

Language::load('admin/interface');
$parse = $lang;
$parse['errors_list'] = '';

	if (in_array($user['authlevel'], array(LEVEL_ADMIN))) {

        $parse['csrf_token'] = Csrf::token();
        if (isset($_GET['delete']) || isset($_GET['deleteall'])) {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $delete = filter_var($_POST['delete'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($delete !== false) {
                Database::query('DELETE FROM {{table}} WHERE error_id = ?', 'errors', [$delete]);
            } elseif (($_POST['deleteall'] ?? '') === 'yes') {
                Database::query('TRUNCATE TABLE {{table}}', 'errors');
            }
            header('Location: errors.php', true, 303);
            exit;
        }

		// Display the error records.
		$query = Database::query("SELECT error_id, error_type, error_time, error_text FROM {{table}}", 'errors');
		$i = 0;
		while ($u = $query->fetch(PDO::FETCH_BOTH)) {
			$i++;
			$parse['errors_list'] .= "
			<tr><td width=\"25\" class=n>". $u['error_id'] ."</td>
			<td width=\"170\" class=n>". htmlspecialchars($u['error_type'] ?? '') ."</td>
			<td width=\"230\" class=n>". date('d/m/Y h:i:s', $u['error_time']) ."</td>
			<td width=\"95\" class=n><form method=\"post\" action=\"errors.php\">
			<input type=\"hidden\" name=\"csrf_token\" value=\"". $parse['csrf_token'] ."\">
			<button type=\"submit\" name=\"delete\" value=\"". (int) $u['error_id'] ."\">". htmlspecialchars($lang['adm_er_delete']) ."</button>
			</form></td></tr>
			<tr><td colspan=\"4\" class=b>".  nl2br(htmlspecialchars($u['error_text'] ?? ''))."</td></tr>";
		}
		$parse['errors_list'] .= "<tr>
			<th class=b colspan=5>". $i ." ". $lang['adm_er_nbs'] ."</th>
		</tr>";

		Page::display($MustacheEngine->render(Template::get('admin/errors_body'), $parse), "Errors", false, true);
	} else {
		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

?>
