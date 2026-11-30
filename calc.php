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

header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/src/Common/SerializedArray.php';

$v = '0.6c'; /* Calculator version */

$buildingLevels = array();
$researchLevels = array();
$shipCounts = array();
$defenseCounts = array();

$buildings = LoadCostTable('edf.txt');
$buildingCosts = array_fill(0, count($buildings), array(0, 0, 0, 0));

$research = LoadCostTable('inv.txt');
$researchCosts = array_fill(0, count($research), array(0, 0, 0, 0));

$ships = LoadCostTable('han.txt');
$shipCosts = array_fill(0, count($ships), array(0, 0, 0, 0));

$defenses = LoadCostTable('def.txt');
$defenseCosts = array_fill(0, count($defenses), array(0, 0, 0, 0));

LoadCookies();

if (!empty($_POST['reset'])) {
    foreach (['edf', 'inv', 'han', 'def'] as $elm) {
        setCalculatorCookie($elm, '', time() - 3600);
    }

    $_POST = array();
    $buildingLevels = $researchLevels = $shipCounts = $defenseCounts = array();
}

if (!empty($_POST['suma'])) {
    if (!empty($_POST['edf'])) setCalculatorCookie('edf', serialize($_POST['edf']), time()+60*60*24*30);
    if (!empty($_POST['inv'])) setCalculatorCookie('inv', serialize($_POST['inv']), time()+60*60*24*30);
    if (!empty($_POST['han'])) setCalculatorCookie('han', serialize($_POST['han']), time()+60*60*24*30);
    if (!empty($_POST['def'])) setCalculatorCookie('def', serialize($_POST['def']), time()+60*60*24*30);

    LoadCookies();

    for($i = 0; $i < count($buildings); $i++) {
        if (!empty($buildingLevels)) {
            $buildingCosts[$i][0] = cumulativeLevelCost($buildings[$i][1], abs((int) ($buildingLevels[$i] ?? 0)), $buildings[$i][4]);
            $buildingCosts[$i][1] = cumulativeLevelCost($buildings[$i][2], abs((int) ($buildingLevels[$i] ?? 0)), $buildings[$i][4]);
            $buildingCosts[$i][2] = cumulativeLevelCost($buildings[$i][3], abs((int) ($buildingLevels[$i] ?? 0)), $buildings[$i][4]);

            $buildingCosts[$i][3] = ($buildingCosts[$i][0] + $buildingCosts[$i][1] + $buildingCosts[$i][2]) / 1000;
        }
    }

    for($i = 0; $i < count($research); $i++) {
        if (!empty($researchLevels)) {
            $researchCosts[$i][0] = cumulativeLevelCost($research[$i][1], abs((int) ($researchLevels[$i] ?? 0)), $research[$i][4]);
            $researchCosts[$i][1] = cumulativeLevelCost($research[$i][2], abs((int) ($researchLevels[$i] ?? 0)), $research[$i][4]);
            $researchCosts[$i][2] = cumulativeLevelCost($research[$i][3], abs((int) ($researchLevels[$i] ?? 0)), $research[$i][4]);

            $researchCosts[$i][3] = ($researchCosts[$i][0] + $researchCosts[$i][1] + $researchCosts[$i][2]) / 1000;
        }
    }

    for($i = 0; $i < count($ships); $i++) {
        if (!empty($shipCounts)) {
            $shipCosts[$i][0] = $ships[$i][1] * abs((int) ($shipCounts[$i] ?? 0));
            $shipCosts[$i][1] = $ships[$i][2] * abs((int) ($shipCounts[$i] ?? 0));
            $shipCosts[$i][2] = $ships[$i][3] * abs((int) ($shipCounts[$i] ?? 0));

            $shipCosts[$i][3] = ($shipCosts[$i][0] + $shipCosts[$i][1] + $shipCosts[$i][2]) / 1000;
        }
    }

    for($i = 0; $i < count($defenses); $i++) {
        if (!empty($defenseCounts)) {
            $defenseCosts[$i][0] = $defenses[$i][1] * abs((int) ($defenseCounts[$i] ?? 0));
            $defenseCosts[$i][1] = $defenses[$i][2] * abs((int) ($defenseCounts[$i] ?? 0));
            $defenseCosts[$i][2] = $defenses[$i][3] * abs((int) ($defenseCounts[$i] ?? 0));

            $defenseCosts[$i][3] = ($defenseCosts[$i][0] + $defenseCosts[$i][1] + $defenseCosts[$i][2]) / 1000;
        }
    }
}

function cumulativeLevelCost($v, $lvl, $x) {
    $t = 0;

    if ($lvl != 1) {
        for ($i = 0; $i < $lvl; $i++) {
            if ($i == 0) {
                $t += $v;
                continue;
            }

            $v *= $x;
            $t += $v;
        }
    } else {
        $t = $v;
    }

    return round($t);
}

function LoadCostTable($f) {
    $path = __DIR__ . '/' . $f;
    if (is_readable($path)) {
        $rows = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $parts = explode(':', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $values = preg_split('/\s+/', trim($parts[1]));
            if (count($values) >= 3) {
                $rows[] = [$parts[0], ...$values];
            }
        }
        return $rows;
    }

    require_once __DIR__ . '/vendor/autoload.php';
    $types = require __DIR__ . '/includes/data/types.php';
    $prices = require __DIR__ . '/includes/data/prices.php';
    require __DIR__ . '/language/en/tech.mo';

    $groups = ['edf.txt' => 'build', 'inv.txt' => 'tech', 'han.txt' => 'fleet', 'def.txt' => 'defense'];
    $rows = [];
    foreach ($types[$groups[$f]] as $id) {
        $cost = $prices[$id] ?? null;
        if ($cost !== null) {
            $rows[] = [$lang['tech'][$id] ?? (string) $id, $cost['metal'], $cost['crystal'], $cost['deuterium'], $cost['factor'] ?? 1];
        }
    }
    return $rows;
}

function CalculateTotal() {
    global $buildingCosts, $researchCosts, $shipCosts, $defenseCosts;
    $t = 0;

    foreach (array_merge($buildingCosts, $researchCosts, $shipCosts, $defenseCosts) as $e) {
        $t += $e[3]; // points (1 point = 1000 resources)
    }

    return $t;
}

function LoadCookies() {
    global $buildingLevels, $researchLevels, $shipCounts, $defenseCounts;

    // Submitted values win: cookies set during this request are only sent back on the next one.
    $load = static function (string $name): array {
        if (isset($_POST[$name]) && is_array($_POST[$name])) {
            return $_POST[$name];
        }
        return \Xmke\Xnova\Common\SerializedArray::decode($_COOKIE[$name] ?? null);
    };
    $buildingLevels = $load('edf');
    $researchLevels = $load('inv');
    $shipCounts = $load('han');
    $defenseCounts = $load('def');
}

function setCalculatorCookie(string $a, string $b, int $c = 0) {
    setcookie($a, $b, ['expires' => $c, 'httponly' => true, 'samesite' => 'Lax']);

    $_COOKIE[$a] = $b;
}

?>
<!DOCTYPE html>
<html lang="en">

    <head>
        <title>OGame Clone</title>
        <link rel="stylesheet" type="text/css" href="./skins/epicblue/formate.css">
    </head>

    <center>

        <body>
            <form method="POST">
<?php

$tot = CalculateTotal();
$to = array_fill(0, 4, 0);

for ($a = 0; $a < 4; $a++) {
    switch ($a) {
        case 0:
            $title = 'Buildings';
            $loc = true;

            $c = 'edf'; $levels = $buildingLevels;
            $t = $buildings;
            $t_v = $buildingCosts;

            break;
        case 1:
            $title = 'Research';
            $loc = true;

            $c = 'inv'; $levels = $researchLevels;
            $t = $research;
            $t_v = $researchCosts;

            break;
        case 2:
            $title = 'Fleet';
            $loc = false;

            $c = 'han'; $levels = $shipCounts;
            $t = $ships;
            $t_v = $shipCosts;

            break;
        case 3:
            $title = 'Defense';
            $loc = false;

            $c = 'def'; $levels = $defenseCounts;
            $t = $defenses;
            $t_v = $defenseCosts;

            break;
    }

?>
                <table border="0" cellpadding="2" cellspacing="1" width="90%">
                    <tr>
                        <td class="c" style="width: 30%"><b><?=$title?></b></td>
                        <td class="c" style="width: 10%"><b><?=$loc == true ? 'Level' : 'Amount'?></b></td>
                        <td class="c" style="width: 15%"><b><span style="color: green">Metal</span></b></td>
                        <td class="c" style="width: 15%"><b><span style="color: blue">Crystal</span></b></td>
                        <td class="c" style="width: 15%"><b><span style="color: darkred">Deuterium</span></b></td>
                        <td class="c" style="width: 10%"><b>Points</b></td>
                    </tr>
<?php
    for($i = 0; $i < count($t); $i++) {
?>
                    <tr>
                        <th style="width: 30%"><?=$t[$i][0]?></td>
                        <th style="text-align: center; width: 10%"><input type="text" name="<?=$c?>[]" value="<?=abs((int) ($levels[$i] ?? 0))?>" style="width: 30px;"></th>
                        <th style="width: 15%"><span style="color: green"><?=number_format($t_v[$i][0], 0, ',', '.');?></span></th>
                        <th style="width: 15%"><span style="color: blue"><?=number_format($t_v[$i][1], 0, ',', '.');?></span></th>
                        <th style="width: 15%"><span style="color: darkred"><?=number_format($t_v[$i][2], 0, ',', '.');?></span></th>
                        <th style="width: 10%"><?=number_format($t_v[$i][3], 0, ',', '.');?> (<?=$tot > 0 ? round((100 * $t_v[$i][3]) / $tot) : 0?>%)</th>
                    </tr>
<?php

        $to[$a] += $t_v[$i][3];
    }
?>
                    <tr>
                        <td colspan="4">&nbsp;</td>
                        <td class="c">Total: </th>
                        <th><?=number_format($to[$a], 0, ",", ".")?> (<?=$tot > 0 ? round((100 * $to[$a]) / $tot) : 0?>%)</th>
                    </tr>
                </table><br />
<?php
}

?>

                <input type="submit" name="suma" value="Calculate">
                <input type="submit" name="reset" value="Reset">

                <br /><br />
                Points: <?=number_format($tot, 0, '.', ''); ?>

            </form>

        </center>
    </body>
</html>