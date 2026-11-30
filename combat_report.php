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

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

	$open = true;

	$reportRow = Database::fetch('SELECT id_owner1, id_owner2, attacker_destroyed, report FROM {{table}} WHERE `rid` = ?;', 'combat_reports', [$_GET["report"] ?? ""]);
	if ($reportRow === null) {
		http_response_code(404);
		exit;
	}

	if (($reportRow["id_owner1"] == $user["id"]) or
		($reportRow["id_owner2"] == $user["id"]) or
		 $open) {
		$Page  = "<html>";
		$Page .= "<head>";
		$Page .= "<link rel=\"stylesheet\" type=\"text/css\" href=\"skins/epicblue/formate.css\">";
		$Page .= "<meta http-equiv=\"content-type\" content=\"text/html; charset=UTF-8\" />";
		$Page .= "</head>";
		$Page .= "<body>";
		$Page .= "<center>";
		$Page .= "<table width=\"99%\">";
		$Page .= "<tr>";
		if (($reportRow["id_owner1"] == $user["id"]) and
			($reportRow["attacker_destroyed"] == 1)) {
			$Page .= "<td>" . $lang['cr_attacker_lost'] . "</td>";
					} else {
			$Page .= "<td>". stripslashes($reportRow["report"] ?? '') ."</td>";
		}
		$Page .= "</tr>";
		$Page .= "</table>";
		$Page .= "</center>";
		$Page .= "</body>";
		$Page .= "</html>";

		echo $Page;
	}