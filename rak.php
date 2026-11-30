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

if (!defined('INSIDE')) {
	die("Hacking attempt");
}

if (file_exists(ROOT_PATH . "includes/ResolveMissileAttack.php")) {
	include(ROOT_PATH . "includes/ResolveMissileAttack.php");
} elseif (file_exists("includes/ResolveMissileAttack.php")) {
	include("./includes/ResolveMissileAttack.php");
} elseif (file_exists("../includes/ResolveMissileAttack.php")) {
	include("../includes/ResolveMissileAttack.php");
} else
	die('Fatal error!');

if (!defined('QRYLESS') && isset($resource) && !empty($resource[401])) {
	$iraks = Database::query('SELECT * FROM {{table}} WHERE zeit <= ?', 'iraks', [(time())]);

	while ($selected_row = $iraks->fetch(PDO::FETCH_BOTH)) {
		if ($selected_row['zeit'] != '' && $selected_row['galaxy'] != '' && $selected_row['system'] != '' && $selected_row['planet'] != '' && is_numeric($selected_row['owner']) && is_numeric($selected_row['zielid']) && is_numeric($selected_row['anzahl']) && !empty($selected_row['anzahl'])) {
			$planetrow = Database::query('SELECT * FROM {{table}} WHERE
								galaxy = ? AND
								system = ? AND
								planet = ?', 'planets', [$selected_row['galaxy'], $selected_row['system'], $selected_row['planet']]);

			$targetQuery = Database::query('SELECT defence_tech FROM {{table}} WHERE
								`uid` = ?', 'users_tech', [$selected_row['zielid']]);

			$select_owner = Database::query('SELECT military_tech FROM {{table}} WHERE
								`uid` = ?', 'users_tech', [$selected_row['owner']]);

			if ($planetrow->rowCount() != 1 OR $targetQuery->rowCount() != 1) {
				Database::query('DELETE FROM {{table}} WHERE id = ?', 'iraks', [$selected_row['id']]);
			} else {
				$defender = $targetQuery->fetch(PDO::FETCH_BOTH);
				$attacker = $select_owner->fetch(PDO::FETCH_BOTH);
				$planet = $planetrow->fetch(PDO::FETCH_BOTH);

				$ids = array(0 => 401,
					1 => 402,
					2 => 403,
					3 => 404,
					4 => 405,
					5 => 406,
					6 => 407,
					7 => 408,
					8 => 502,
					9 => 503
					);

				$def =
				array(0 => $planet['misil_launcher'], // Raketenwerfer
					1 => $planet['small_laser'], // Leichtes Lasergesch�tz
					2 => $planet['big_laser'], // Schweres Lasergesch�tz
					3 => $planet['gauss_canyon'], // Gau�kanone
					4 => $planet['ionic_canyon'], // Ionengesch�tz
					5 => $planet['buster_canyon'], // Plasmawerfer
					6 => $planet['small_protection_shield'], // Kleine Schildkuppel
					7 => $planet['big_protection_shield'], // Gro�e Schildkuppel
					8 => $planet['interplanetary_misil'], // Interplanetarrakete
					9 => $planet['interceptor_misil'], // Abfangrakete
					);

				$lang =
				array(0 => "Lanceur Missile",
					1 => "Canon Magn&eacute;tique",
					2 => "Batterie Electromagn&eacute;tique",
					3 => "Canon de Gauss",
					4 => "Lanceur Ionique",
					5 => "Lanceur de plasma",
					6 => "Petit bouclier",
					7 => "Grand bouclier",
					8 => "Missiles Intercepteur",
					9 => "Missiles Interplanetaire",
					10 => "Missiles Intercepteur"

					);

				$irak = ResolveMissileAttack($defender['defence_tech'], $attacker['military_tech'], $selected_row['anzahl'], $def, $selected_row['primaer']);

				$message = '';

				if ($planet['interceptor_misil'] >= $selected_row['anzahl']) {
					$message = 'Les Missiles Intercepteur adverses ont d&eacute;truit vos missiles Interplanetaire<br>';

					$x = $resource[$ids[9]];

					Database::query("UPDATE {{table}} SET " . $x . " = " . $x . " - ? WHERE id = ?", 'planets', [$selected_row['anzahl'], $planet['id']]);
				} else {
					if ($planet['interceptor_misil'] > 0) {
						$x = $resource[$ids[9]];

						Database::query("UPDATE {{table}} SET " . $x . " = 0 WHERE id = ?", 'planets', [$planet['id']]);

						$message = $planet['interceptor_misil'] . " missiles Interplanetaire ont &eacute;t&eacute; intercept&eacute;s par vos missiles.<br>";
					}

					foreach ($irak['destroyed'] as $id => $count) {
						if (!empty($count) && $id < 10) {
							if ($id != 9)
								$message .= $lang[$id] . " (- " . $count . ")<br>";

							$x = $resource[$ids[$id]];

							Database::query("UPDATE {{table}} SET " . $x . " = " . $x . " - ? WHERE id = ?", 'planets', [$count, $planet['id']]);
						}
					}
				}

				$planet_ = Database::query('SELECT * FROM {{table}} WHERE
								galaxy = ? AND
								system = ? AND
								planet = ?', 'planets', [$selected_row['galaxy_angreifer'], $selected_row['system_angreifer'], $selected_row['planet_angreifer']]);

				if ($planet_->rowCount() == 1) {
					$array = $planet_->fetch(PDO::FETCH_BOTH);

					$name = $array['name'];
				}

				$planet_2 = Database::query('SELECT * FROM {{table}} WHERE
								galaxy = ? AND
								system = ? AND
								planet = ?', 'planets', [$selected_row['galaxy'], $selected_row['system'], $selected_row['planet']]);

				if ($planet_2->rowCount() == 1) {
					$array = $planet_2->fetch(PDO::FETCH_BOTH);

					$defenderName = $array['name'];
				}

				$messageTemplate  = 'Une attaque de missiles (' . $selected_row['anzahl'] . ') de ' . $name . ' <a href="galaxy.php?mode=3&galaxy=' . $selected_row['galaxy_angreifer'] . '&system=' . $selected_row['system_angreifer'] . '&planet=' . $selected_row['planet_angreifer'] . '">[' . $selected_row['galaxy_angreifer'] . ':' . $selected_row['system_angreifer'] . ':' . $selected_row['planet_angreifer'] . ']</a>';
				$messageTemplate .= 'de la planete ' . $defenderName . ' <a href="galaxy.php?mode=3&galaxy=' . $selected_row['galaxy'] . '&system=' . $selected_row['system'] . '&planet=' . $selected_row['planet'] . '">[' . $selected_row['galaxy'] . ':' . $selected_row['system'] . ':' . $selected_row['planet'] . ']</a><br><br>';

				if (empty($message))
					$message = "L ennemis ne possedait pas de d&eacute;fenses, rien n a &eacute;t&eacute; d&eacute;truit !";

				Database::query('INSERT INTO {{table}} SET
						`message_owner`=?,
						`message_sender`=\'\',
						`message_time`=UNIX_TIMESTAMP(),
						`message_type`=\'0\',
						`message_from`=\'QG\',
						`message_subject`=\'Attaque de MIP\',
						`message_text`=?', 'messages', [$selected_row['zielid'], ($messageTemplate) . $message]);
				Database::query('UPDATE {{table}} SET new_message=new_message+1 WHERE id=?', 'users', [$selected_row['zielid']]);

				Database::query('DELETE FROM {{table}} WHERE id = ?', 'iraks', [$selected_row['id']]);
			}
		} else {
			Database::query('DELETE FROM {{table}} WHERE id = ?', 'iraks', [$selected_row['id']]);
		}
	}
}