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

function HandleResearchQueue ( &$CurrentPlanet, &$CurrentUser ) {
	global $resource;

	if ($CurrentUser['b_tech_planet'] != 0) {
		// Research is underway on one of the player's colonies.
		if ($CurrentUser['b_tech_planet'] != $CurrentPlanet['id']) {
			// Et ce n'est pas sur celle ci !!
			$ThePlanet = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'planets', [$CurrentUser['b_tech_planet']]);
		} else {
			$ThePlanet = $CurrentPlanet;
		}

		if ($ThePlanet['b_tech']    <= time() &&
			$ThePlanet['b_tech_id'] != 0) {
			// The current research is complete.
			$CurrentUser = MergeUserTechnology($CurrentUser);
			$CurrentUser[$resource[$ThePlanet['b_tech_id']]]++;
			// Update the planet where the technology was researched.
			$QryUpdatePlanet  = "UPDATE {{table}} SET ";
			$QryUpdatePlanet .= "`b_tech` = '0', ";
			$QryUpdatePlanet .= "`b_tech_id` = '0' ";
			$QryUpdatePlanet .= "WHERE ";
			$QryUpdatePlanet .= "`id` = ?;";
			Database::query($QryUpdatePlanet, 'planets', [$ThePlanet['id']]);

			// Mes a jour de la techno sur l'enregistrement Utilisateur
			// Update the score as well.
			$QryUpdateUser    = "UPDATE {{table}} SET ";
			$QryUpdateUser   .= "`b_tech_planet` = '0' ";
			$QryUpdateUser   .= "WHERE ";
			$QryUpdateUser   .= "`id` = ?;";
			Database::query($QryUpdateUser, 'users', [$CurrentUser['id']]);

			$QryUpdateUser    = "UPDATE {{table}} SET ";
			$QryUpdateUser   .= "`".$resource[$ThePlanet['b_tech_id']]."` = ? ";
			$QryUpdateUser   .= "WHERE ";
			$QryUpdateUser   .= "`uid` = ?;";
			Database::query($QryUpdateUser, 'users_tech', [$CurrentUser[$resource[$ThePlanet['b_tech_id']]], $CurrentUser['id']]);
			$ThePlanet["b_tech_id"] = 0;
			if (isset($WorkingPlanet)) {
				$WorkingPlanet = $ThePlanet;
			} else {
				$CurrentPlanet = $ThePlanet;
			}
			$Result['WorkOn'] = "";
			$Result['OnWork'] = false;

		} elseif ($ThePlanet["b_tech_id"] == 0) {
			// Il n'y a rien a l'ouest ...
			// Pas de Technologie en cours devait y avoir un bug lors de la derniere connexion
			// Update the record for the active research.
			Database::query('UPDATE {{table}} SET `b_tech_planet` = \'0\'  WHERE `id` = ?;', 'users', [$CurrentUser['id']]);
			$Result['WorkOn'] = "";
			$Result['OnWork'] = false;

		} else {
			// Research is still underway on this planet.
			$Result['WorkOn'] = $ThePlanet;
			$Result['OnWork'] = true;
		}
	} else {
		$Result['WorkOn'] = "";
		$Result['OnWork'] = false;
	}

	return $Result;
}

// History revision
// 1.0 - Initial module and formatting.
// 1.1 - Correction retour de fonction (retourne un tableau a la place d'un flag)
?>