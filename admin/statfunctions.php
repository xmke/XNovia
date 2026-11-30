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

function GetTechnoPoints ( $CurrentUser ) {
	global $resource, $pricelist, $reslist;

	$TechCounts = 0;
	$TechPoints = 0;
	foreach ( $reslist['tech'] as $n => $Techno ) {
		$field = $resource[$Techno] ?? '';
		$quantity = $CurrentUser[$field] ?? 0;
		if ( $quantity > 0 ) {
			for ( $Level = 1; $Level < $quantity; $Level++ ) {
				$Units       = $pricelist[ $Techno ]['metal'] + $pricelist[ $Techno ]['crystal'] + $pricelist[ $Techno ]['deuterium'];
				$LevelMul    = pow( $pricelist[ $Techno ]['factor'], $Level );
				$TechPoints += ($Units * $LevelMul);
				$TechCounts += 1;
			}
		}
	}
	$RetValue['TechCount'] = $TechCounts;
	$RetValue['TechPoint'] = $TechPoints;

	return $RetValue;
}

function GetBuildPoints ( $CurrentPlanet ) {
	global $resource, $pricelist, $reslist;

	$BuildCounts = 0;
	$BuildPoints = 0;
	foreach($reslist['build'] as $n => $Building) {
		$field = $resource[$Building] ?? '';
		$quantity = $CurrentPlanet[$field] ?? 0;
		if ( $quantity > 0 ) {
			for ( $Level = 1; $Level < $quantity; $Level++ ) {
				$Units        = $pricelist[ $Building ]['metal'] + $pricelist[ $Building ]['crystal'] + $pricelist[ $Building ]['deuterium'];
				$LevelMul     = pow( $pricelist[ $Building ]['factor'], $Level );
				$BuildPoints += ($Units * $LevelMul);
				$BuildCounts += 1;
			}
		}
	}
	$RetValue['BuildCount'] = $BuildCounts;
	$RetValue['BuildPoint'] = $BuildPoints;

	return $RetValue;
}

function GetDefensePoints ( $CurrentPlanet ) {
	global $resource, $pricelist, $reslist;

	$DefenseCounts = 0;
	$DefensePoints = 0;
	foreach($reslist['defense'] as $n => $Defense) {
		$field = $resource[$Defense] ?? '';
		$quantity = $CurrentPlanet[$field] ?? 0;
		if ($quantity > 0) {
			$Units          = $pricelist[ $Defense ]['metal'] + $pricelist[ $Defense ]['crystal'] + $pricelist[ $Defense ]['deuterium'];
			$DefensePoints += ($Units * $quantity);
			$DefenseCounts += $quantity;
		}
	}
	$RetValue['DefenseCount'] = $DefenseCounts;
	$RetValue['DefensePoint'] = $DefensePoints;

	return $RetValue;
}

function GetFleetPoints ( $CurrentPlanet ) {
	global $resource, $pricelist, $reslist;

	$FleetCounts = 0;
	$FleetPoints = 0;
	foreach($reslist['fleet'] as $n => $Fleet) {
		$field = $resource[$Fleet] ?? '';
		$quantity = $CurrentPlanet[$field] ?? 0;
		if ($quantity > 0) {
			$Units          = $pricelist[ $Fleet ]['metal'] + $pricelist[ $Fleet ]['crystal'] + $pricelist[ $Fleet ]['deuterium'];
			$FleetPoints   += ($Units * $quantity);
			$FleetCounts   += $quantity;
		}
	}
	$RetValue['FleetCount'] = $FleetCounts;
	$RetValue['FleetPoint'] = $FleetPoints;

	return $RetValue;
}

/**
 * Store the rank of every player (type 1) or alliance (type 2) in each category.
 */
function UpdateStatRanks(int $statType): void
{
	Database::query(
		'UPDATE {{table}}statpoints AS s
		 JOIN (
			SELECT id_owner,
				RANK() OVER (ORDER BY tech_points DESC) AS tech_rank,
				RANK() OVER (ORDER BY build_points DESC) AS build_rank,
				RANK() OVER (ORDER BY defs_points DESC) AS defs_rank,
				RANK() OVER (ORDER BY fleet_points DESC) AS fleet_rank,
				RANK() OVER (ORDER BY total_points DESC) AS total_rank
			FROM {{table}}statpoints WHERE stat_type = ? AND stat_code = 1
		 ) AS r ON r.id_owner = s.id_owner
		 SET s.tech_rank = r.tech_rank, s.build_rank = r.build_rank, s.defs_rank = r.defs_rank,
		     s.fleet_rank = r.fleet_rank, s.total_rank = r.total_rank
		 WHERE s.stat_type = ? AND s.stat_code = 1',
		'', [$statType, $statType]
	);
}
