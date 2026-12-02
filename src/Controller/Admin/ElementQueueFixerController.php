<?php

// Page code moved from admin/ElementQueueFixer.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class ElementQueueFixerController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
        		Language::load('admin/interface');
        		// Changes the database: only from the confirmation form (POST, token checked by the front controller).
        		if (!Request::isPost()) {
        			Page::display($MustacheEngine->render(Template::get('admin/queue_cleaner'), $lang), $lang['adm_cleaner_title'], false, true);
        		}

        		$QrySelectPlanet  = "SELECT `id`, `id_owner`, `b_hangar`, `b_hangar_id` ";
        		$QrySelectPlanet .= "FROM {{table}} ";
        		$QrySelectPlanet .= "WHERE universe_id = {{universe}} AND ";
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
        				$QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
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

        		StaffLog::record('queue_fix', StaffLog::TARGET_UNIVERSE, 0, '', $DeletedQueues . ' queues');
        		Page::adminMessage($QuitMessage, $lang['adm_cleaner_title'], 'lime');

        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
