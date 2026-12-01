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
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';

	if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
		Language::load('admin/interface');
		// Changes the database: only from the confirmation form (POST, token checked by common.php).
		if (!Request::isPost()) {
			Page::display($MustacheEngine->render(Template::get('admin/queue_cleaner'), $lang), $lang['adm_cleaner_title'], false, true);
		}

		$QrySelectPlanet  = "SELECT `id`, `id_owner`, `b_hangar`, `b_hangar_id` ";
		$QrySelectPlanet .= "FROM {{table}} ";
		$QrySelectPlanet .= "WHERE ";
		$QrySelectPlanet .= "`b_hangar_id` != '0';";
		$AffectedPlanets  = Database::query($QrySelectPlanet, 'planets');
		$DeletedQueues    = 0;
		while ( $ActualPlanet = $AffectedPlanets->fetch(PDO::FETCH_ASSOC) ) {
			$queueData = $ActualPlanet['b_hangar_id'] ?? '';
			$HangarQueue = \Xmke\Xnova\Common\SerializedArray::decode($queueData);
			if ($HangarQueue === [] && str_contains($queueData, ',')) {
				$HangarQueue = array_map(static fn ($entry) => explode(',', $entry), explode(';', $queueData));
			}
			$bDelQueue   = false;
			foreach ($HangarQueue as $entry) {
				if (is_array($entry) && ($entry['qty'] ?? $entry[1] ?? 0) > MAX_FLEET_OR_DEFS_PER_ROW) {
					$bDelQueue = true;
					break;
				}
			}
			if ($bDelQueue) {
				$QryUpdatePlanet  = "UPDATE {{table}} ";
				$QryUpdatePlanet .= "SET ";
				$QryUpdatePlanet .= "`b_hangar` = '0', ";
				$QryUpdatePlanet .= "`b_hangar_id` = '0' ";
				$QryUpdatePlanet .= "WHERE ";
				$QryUpdatePlanet .= "`id` = ?;";
				Database::query($QryUpdatePlanet, 'planets', [$ActualPlanet['id']]);
				$DeletedQueues += 1;
			}
		}
		if ($DeletedQueues > 0) {
			$QuitMessage = $lang['adm_cleaned']." ". $DeletedQueues;
		} else {
			$QuitMessage = $lang['adm_done'];
		}

		Page::adminMessage($QuitMessage, $lang['adm_cleaner_title']);

	} else {
		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
	}

?>
