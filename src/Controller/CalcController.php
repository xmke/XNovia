<?php

// Page code moved from calc.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

final class CalcController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $buildingCosts, $researchCosts, $shipCosts, $defenseCosts, $buildingLevels, $researchLevels, $shipCounts, $defenseCounts;

        header('Content-Type: text/html; charset=UTF-8');

        $v = '0.6c'; /* Calculator version */

        $buildingLevels = array();
        $researchLevels = array();
        $shipCounts = array();
        $defenseCounts = array();

        $buildings = self::LoadCostTable('edf.txt');
        $buildingCosts = array_fill(0, count($buildings), array(0, 0, 0, 0));

        $research = self::LoadCostTable('inv.txt');
        $researchCosts = array_fill(0, count($research), array(0, 0, 0, 0));

        $ships = self::LoadCostTable('han.txt');
        $shipCosts = array_fill(0, count($ships), array(0, 0, 0, 0));

        $defenses = self::LoadCostTable('def.txt');
        $defenseCosts = array_fill(0, count($defenses), array(0, 0, 0, 0));

        self::LoadCookies();

        if (!empty($_POST['reset'])) {
            foreach (['edf', 'inv', 'han', 'def'] as $elm) {
                self::setCalculatorCookie($elm, '', time() - 3600);
            }

            $_POST = array();
            $buildingLevels = $researchLevels = $shipCounts = $defenseCounts = array();
        }

        if (!empty($_POST['suma'])) {
            if (!empty($_POST['edf'])) self::setCalculatorCookie('edf', \Xmke\Xnova\Common\JsonArray::encode((array) $_POST['edf']), time()+60*60*24*30);
            if (!empty($_POST['inv'])) self::setCalculatorCookie('inv', \Xmke\Xnova\Common\JsonArray::encode((array) $_POST['inv']), time()+60*60*24*30);
            if (!empty($_POST['han'])) self::setCalculatorCookie('han', \Xmke\Xnova\Common\JsonArray::encode((array) $_POST['han']), time()+60*60*24*30);
            if (!empty($_POST['def'])) self::setCalculatorCookie('def', \Xmke\Xnova\Common\JsonArray::encode((array) $_POST['def']), time()+60*60*24*30);

            self::LoadCookies();

            for($i = 0; $i < count($buildings); $i++) {
                if (!empty($buildingLevels)) {
                    $buildingCosts[$i][0] = self::cumulativeLevelCost($buildings[$i][1], abs((int) ($buildingLevels[$i] ?? 0)), $buildings[$i][4]);
                    $buildingCosts[$i][1] = self::cumulativeLevelCost($buildings[$i][2], abs((int) ($buildingLevels[$i] ?? 0)), $buildings[$i][4]);
                    $buildingCosts[$i][2] = self::cumulativeLevelCost($buildings[$i][3], abs((int) ($buildingLevels[$i] ?? 0)), $buildings[$i][4]);

                    $buildingCosts[$i][3] = ($buildingCosts[$i][0] + $buildingCosts[$i][1] + $buildingCosts[$i][2]) / 1000;
                }
            }

            for($i = 0; $i < count($research); $i++) {
                if (!empty($researchLevels)) {
                    $researchCosts[$i][0] = self::cumulativeLevelCost($research[$i][1], abs((int) ($researchLevels[$i] ?? 0)), $research[$i][4]);
                    $researchCosts[$i][1] = self::cumulativeLevelCost($research[$i][2], abs((int) ($researchLevels[$i] ?? 0)), $research[$i][4]);
                    $researchCosts[$i][2] = self::cumulativeLevelCost($research[$i][3], abs((int) ($researchLevels[$i] ?? 0)), $research[$i][4]);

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











        $tot = self::CalculateTotal();
        $share = static fn ($points): float => $tot > 0 ? round((100 * $points) / $tot) : 0;
        $groups = [];
        foreach ([
            ['Buildings', true, 'edf', $buildingLevels, $buildings, $buildingCosts],
            ['Research', true, 'inv', $researchLevels, $research, $researchCosts],
            ['Fleet', false, 'han', $shipCounts, $ships, $shipCosts],
            ['Defense', false, 'def', $defenseCounts, $defenses, $defenseCosts],
        ] as [$title, $loc, $c, $levels, $t, $t_v]) {
            $rows = [];
            $total = 0;
            for ($i = 0; $i < count($t); $i++) {
                $rows[] = [
                    'name' => $t[$i][0],
                    'field' => $c,
                    'value' => abs((int) ($levels[$i] ?? 0)),
                    'metal' => number_format($t_v[$i][0], 0, ',', '.'),
                    'crystal' => number_format($t_v[$i][1], 0, ',', '.'),
                    'deuterium' => number_format($t_v[$i][2], 0, ',', '.'),
                    'points' => number_format($t_v[$i][3], 0, ',', '.'),
                    'share' => $share($t_v[$i][3]),
                ];
                $total += $t_v[$i][3];
            }
            $groups[] = [
                'title' => $title,
                'unit' => $loc ? 'Level' : 'Amount',
                'rows' => $rows,
                'total' => number_format($total, 0, ",", "."),
                'total_share' => $share($total),
            ];
        }

        echo \Xmke\Xnova\View\Template::render('calc', [
            'csrf_token' => \Xmke\Xnova\Security\Csrf::token(),
            'groups' => $groups,
            'points' => number_format($tot, 0, '.', ''),
        ]);
    }

    private static function cumulativeLevelCost($v, $lvl, $x) {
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

    private static function LoadCostTable($f) {
        $path = ROOT_PATH . $f;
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

        $types = \Xmke\Xnova\Game\GameData::types();
        $prices = \Xmke\Xnova\Game\GameData::prices();
        require ROOT_PATH . 'language/en/tech.mo';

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

    private static function CalculateTotal() {
        global $buildingCosts, $researchCosts, $shipCosts, $defenseCosts;
        $t = 0;

        foreach (array_merge($buildingCosts, $researchCosts, $shipCosts, $defenseCosts) as $e) {
            $t += $e[3]; // points (1 point = 1000 resources)
        }

        return $t;
    }

    private static function LoadCookies() {
        global $buildingLevels, $researchLevels, $shipCounts, $defenseCounts;

        // Submitted values win: cookies set during this request are only sent back on the next one.
        $load = static function (string $name): array {
            if (isset($_POST[$name]) && is_array($_POST[$name])) {
                return $_POST[$name];
            }
            return \Xmke\Xnova\Common\JsonArray::decode($_COOKIE[$name] ?? null);
        };
        $buildingLevels = $load('edf');
        $researchLevels = $load('inv');
        $shipCounts = $load('han');
        $defenseCounts = $load('def');
    }

    private static function setCalculatorCookie(string $a, string $b, int $c = 0) {
        setcookie($a, $b, ['expires' => $c, 'httponly' => true, 'samesite' => 'Lax']);

        $_COOKIE[$a] = $b;
    }
}
