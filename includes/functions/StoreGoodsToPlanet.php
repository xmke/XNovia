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

function StoreGoodsToPlanet ( $FleetRow, $Start = false ) {
	$location = $Start ? 'fleet_start_' : 'fleet_end_';
	Database::query(
		'UPDATE {{table}} SET `metal` = `metal` + ?, `crystal` = `crystal` + ?, `deuterium` = `deuterium` + ?
		 WHERE `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ? LIMIT 1;',
		'planets',
		[
			$FleetRow['fleet_resource_metal'], $FleetRow['fleet_resource_crystal'], $FleetRow['fleet_resource_deuterium'],
			$FleetRow[$location . 'galaxy'], $FleetRow[$location . 'system'], $FleetRow[$location . 'planet'], $FleetRow[$location . 'type'],
		]
	);
}
