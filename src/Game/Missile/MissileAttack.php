<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

/**
 * This file is part of XNova:Legacies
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
 */

namespace Xmke\Xnova\Game\Missile;

/** Interplanetary missile impact: defenses destroyed. */
final class MissileAttack
{
    public static function resolve($defenderArmor, $attackerWeapons, $iraks, $defenses, $primaryTarget = '0') {
        $defenses[10] = $iraks;

        $metal = $crystal = $deuteriumAmount = $remaining = array_fill(0, 12, 0);
        for ($temp = 0; $temp < 11; $temp++) {
            $remaining[$temp] = $defenses[$temp];
        }
        $destroyed = array_fill(0, 12, 0);
        // Structure of each defense with the armour technology.
        $hull = array_map(static fn ($base) => $base * (1 + ($defenderArmor / 10)), [200, 200, 800, 3500, 800, 10000, 2000, 10000, 1500]);

        $metalCosts   = Array( 2, 1.5, 6, 20, 2, 50, 10, 50, 12.5, 8);
        $crystalCosts = Array( 0, 0.5, 2, 15, 6, 50, 10, 50,  2.5, 0);
        $deuteriumCosts     = Array( 0,   0, 0,  2, 0, 30,  0,  0, 10.0, 2);

        $damage = floor(($defenses[10] - $defenses[9]) * (12000 * (1 + ($attackerWeapons / 10))));
        if ($damage < 0)
            $damage = 0;
        // Defense targeted first (1 to 7), then the others in order.
        $targetOrder = range(0, 8);
        if ($primaryTarget >= 1 && $primaryTarget <= 7) {
            $targetOrder = [(int) $primaryTarget, ...array_values(array_diff($targetOrder, [(int) $primaryTarget]))];
        }
        // Simulation
        // Calculate interplanetary and interceptor missile counts.
        $remaining[10] = 0;
        $destroyed[10] += $defenses[10];
        $metal[10] += $destroyed[10] * $metalCosts[8];
        $crystal[10] += $destroyed[10] * $crystalCosts[8];
        $deuteriumAmount[10] += $destroyed[10] * $deuteriumCosts[8];

        $remaining[9] = ($defenses[9] - $defenses[10]);
        if ($remaining[9] < 0)
            $remaining[9] = 0;

        $destroyed[11] = $defenses[9] - $remaining[9];
        $destroyed[9] += ($defenses[9] - $remaining[9]);
        $metal[9] += $destroyed[9] * $metalCosts[9];
        $crystal[9] += $destroyed[9] * $crystalCosts[9];
        $deuteriumAmount[9] += $destroyed[9] * $deuteriumCosts[9];
        $metal[11] += $metal[9];
        $crystal[11] += $crystal[9];
        $deuteriumAmount[11] += $deuteriumAmount[9];
        // Apply missile damage to targets in order.
        for($temp = 0; $temp < 9; $temp++) {
            if ($damage >= ($hull[$targetOrder[$temp]] * $defenses[$targetOrder[$temp]])) {
                $destroyed[$targetOrder[$temp]] += $defenses[$targetOrder[$temp]];

                $remaining[$targetOrder[$temp]] = 0;

                $damage -= ($hull[$targetOrder[$temp]] * $destroyed[$targetOrder[$temp]]);
            } else {
                $destroyed[$targetOrder[$temp]] += floor($damage / $hull[$targetOrder[$temp]]);

                $damage -= $destroyed[$targetOrder[$temp]] * $hull[$targetOrder[$temp]];

                $remaining[$targetOrder[$temp]] = ($defenses[$targetOrder[$temp]] - $destroyed[$targetOrder[$temp]]);
            }

            $metal[$targetOrder[$temp]] += $destroyed[$targetOrder[$temp]] * $metalCosts[$targetOrder[$temp]];
            $crystal[$targetOrder[$temp]] += $destroyed[$targetOrder[$temp]] * $crystalCosts[$targetOrder[$temp]];
            $deuteriumAmount[$targetOrder[$temp]] += $destroyed[$targetOrder[$temp]] * $deuteriumCosts[$targetOrder[$temp]];

            $remaining[11] += $remaining[$targetOrder[$temp]];
            $destroyed[11] += $destroyed[$targetOrder[$temp]];
            $metal[11] += $metal[$targetOrder[$temp]];
            $crystal[11] += $crystal[$targetOrder[$temp]];
            $deuteriumAmount[11] += $deuteriumAmount[$targetOrder[$temp]];
        }
        // Defenses left and destroyed, losses in each resource.
        return ['remaining' => $remaining, 'destroyed' => $destroyed, 'metalLosses' => $metal, 'crystalLosses' => $crystal, 'deuteriumLosses' => $deuteriumAmount];
    }
}
