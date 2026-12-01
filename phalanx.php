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
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\FleetEvents;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

	Language::load('overview');
	Language::load('phalanx');

	$PageTPL     = Template::get('phalanx_body');
	$PhalanxMoon = $planetrow;

	$page = '';
	if (($PhalanxMoon['planet_type'] ?? 0) == 3) {
		$parse                     = $lang;

		$parse['phl_pl_galaxy']    = $PhalanxMoon['galaxy'];
		$parse['phl_pl_system']    = $PhalanxMoon['system'];
		$parse['phl_pl_place']     = $PhalanxMoon['planet'];
		$parse['phl_pl_name']      = $user['username'];

        $coordinates = [];
        foreach (['galaxy', 'system', 'planet', 'planettype'] as $field) {
            $value = filter_var($_GET[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) {
                http_response_code(400);
                exit;
            }
            $coordinates[] = $value;
        }
        [$Galaxy, $System, $Planet, $PlType] = $coordinates;
        $TargetInfo = Database::fetch(
            'SELECT id_owner FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?',
            'planets', $coordinates
        );
        if ($TargetInfo === null) {
            http_response_code(404);
            exit;
        }
        $PhalanxRange = \Xmke\Xnova\Game\Range::phalanx((int) $PhalanxMoon[$resource[42]]);
        if ($PhalanxRange < 1 || $Galaxy != $PhalanxMoon['galaxy'] || abs($System - $PhalanxMoon['system']) > $PhalanxRange
            || $TargetInfo['id_owner'] == $user['id']) {
            http_response_code(403);
            exit;
        }

        $Fleets = '';
        $Record = 0;
        $parse['phl_er_deuter'] = $lang['phl_no_deuter'];
        // Each scan costs deuterium: only a link from the galaxy view (with the token) may trigger it.
        Csrf::requireToken();
        $debited = Database::query('UPDATE {{table}} SET deuterium = deuterium - 10000 WHERE id = ? AND deuterium >= 10000', 'planets', [$PhalanxMoon['id']])->rowCount() === 1;
           if ($debited) {
            $parse['phl_er_deuter'] = '';

            $FleetToTarget = FleetEvents::query(
                '(f.fleet_start_galaxy = ? AND f.fleet_start_system = ? AND f.fleet_start_planet = ? AND f.fleet_start_type = ?)
                 OR (f.fleet_end_galaxy = ? AND f.fleet_end_system = ? AND f.fleet_end_planet = ? AND f.fleet_end_type = ?)
                 ORDER BY f.fleet_start_time',
                [...$coordinates, ...$coordinates]
            );

			if ($FleetToTarget->rowCount() <> 0 ) {
				while ($FleetRow = $FleetToTarget->fetch(PDO::FETCH_BOTH)) {
					$Record++;

					// Discrimination de l'heure
					$StartTime   = $FleetRow['fleet_start_time'];
					$StayTime    = $FleetRow['fleet_end_stay'];
					$EndTime     = $FleetRow['fleet_end_time'];

					// Hostile fleet?
					if ($FleetRow['fleet_owner'] == $TargetInfo['id_owner']) {
						$FleetType = true;
					} else {
						$FleetType = false;
					}

					// Hide cargo details.
					$FleetRow['fleet_resource_metal']     = 0;
					$FleetRow['fleet_resource_crystal']   = 0;
					$FleetRow['fleet_resource_deuterium'] = 0;

					$Label = "fs";
					if ($StartTime > time()) {
						$fpage[$StartTime] = FleetEvents::row( $FleetRow, 0, $FleetType, $Label, $Record );
					}

					if ($FleetRow['fleet_mission'] <> 4) {
						$Label = "ft";
						if ($StayTime > time()) {
							$fpage[$StayTime] = FleetEvents::row( $FleetRow, 1, $FleetType, $Label, $Record );
						}

						if ($FleetType == true) {
							// Show returning fleets only to the planet owner.
							$Label = "fe";
							if ($EndTime > time()) {
								$fpage[$EndTime]  = FleetEvents::row( $FleetRow, 2, $FleetType, $Label, $Record );
							}
						}
					}
				} // End While
			}

			if (!empty($fpage)) {
				ksort($fpage);
				foreach ($fpage as $FleetTime => $FleetContent) {
					$Fleets .= $FleetContent ."\n";
				}
			}
		}

		$parse['phl_fleets_table'] = $Fleets;
		$page = $MustacheEngine->render( $PageTPL, $parse );
	}

	Page::display($page, $lang['sys_phalanx'], false);