<?php

// Cost calculator (levels and units kept in cookies). Values come from requests and the database
// as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\JsonArray;
use Xmke\Xnova\Game\GameData;

final class CalcController implements \Xmke\Xnova\Http\Controller
{
    /** Groups of the calculator: field => [title, counted in levels (else in units)]. */
    private const array GROUPS = ['edf' => ['Buildings', true], 'inv' => ['Research', true], 'han' => ['Fleet', false], 'def' => ['Defense', false]];

    public function handle(): void
    {
        header('Content-Type: text/html; charset=UTF-8');

        $tables = [];
        $costs = [];
        foreach (array_keys(self::GROUPS) as $field) {
            $tables[$field] = self::costTable($field . '.txt');
            $costs[$field] = array_fill(0, count($tables[$field]), [0, 0, 0, 0]);
        }
        $levels = self::levels();
        if (!empty($_POST['reset'])) {
            foreach (array_keys(self::GROUPS) as $field) {
                self::setCookie($field, '', time() - 3600);
            }
            $_POST = [];
            $levels = array_fill_keys(array_keys(self::GROUPS), []);
        }
        if (!empty($_POST['suma'])) {
            foreach (array_keys(self::GROUPS) as $field) {
                if (!empty($_POST[$field])) {
                    self::setCookie($field, JsonArray::encode((array) $_POST[$field]), time() + 60 * 60 * 24 * 30);
                }
            }
            $levels = self::levels();
            foreach (self::GROUPS as $field => [, $byLevel]) {
                if (empty($levels[$field])) {
                    continue;
                }
                foreach ($tables[$field] as $i => $row) {
                    $count = abs((int) ($levels[$field][$i] ?? 0));
                    for ($r = 0; $r < 3; $r++) {
                        $costs[$field][$i][$r] = $byLevel ? self::cumulativeLevelCost($row[$r + 1], $count, $row[4]) : $row[$r + 1] * $count;
                    }
                    // Points: 1 point = 1000 resources.
                    $costs[$field][$i][3] = ($costs[$field][$i][0] + $costs[$field][$i][1] + $costs[$field][$i][2]) / 1000;
                }
            }
        }

        $tot = 0;
        foreach (array_merge(...array_values($costs)) as $cost) {
            $tot += $cost[3];
        }
        $share = static fn ($points): float => $tot > 0 ? round((100 * $points) / $tot) : 0;
        $groups = [];
        foreach (self::GROUPS as $field => [$title, $byLevel]) {
            $rows = [];
            $total = 0;
            foreach ($tables[$field] as $i => $row) {
                $cost = $costs[$field][$i];
                $rows[] = [
                    'name' => $row[0], 'field' => $field, 'value' => abs((int) ($levels[$field][$i] ?? 0)),
                    'metal' => number_format($cost[0], 0, ',', '.'), 'crystal' => number_format($cost[1], 0, ',', '.'),
                    'deuterium' => number_format($cost[2], 0, ',', '.'), 'points' => number_format($cost[3], 0, ',', '.'),
                    'share' => $share($cost[3]),
                ];
                $total += $cost[3];
            }
            $groups[] = ['title' => $title, 'unit' => $byLevel ? 'Level' : 'Amount', 'rows' => $rows, 'total' => number_format($total, 0, ',', '.'), 'total_share' => $share($total)];
        }
        echo \Xmke\Xnova\View\Template::render('calc', [
            'csrf_token' => \Xmke\Xnova\Security\Csrf::token(), 'groups' => $groups, 'points' => number_format($tot, 0, '.', ''),
        ]);
    }

    /** Cost of the levels 1 to $level, each $factor times the previous one. */
    private static function cumulativeLevelCost($cost, $level, $factor)
    {
        if ($level == 1) {
            return round($cost);
        }
        $total = 0;
        for ($i = 0; $i < $level; $i++) {
            if ($i > 0) {
                $cost *= $factor;
            }
            $total += $cost;
        }
        return round($total);
    }

    /** Rows [name, metal, crystal, deuterium, factor] of a cost file, or of the game data without it. */
    private static function costTable(string $file): array
    {
        $path = ROOT_PATH . $file;
        $rows = [];
        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $parts = explode(':', $line, 2);
                $values = count($parts) === 2 ? preg_split('/\s+/', trim($parts[1])) : [];
                if (count($values) >= 3) {
                    $rows[] = [$parts[0], ...$values];
                }
            }
            return $rows;
        }
        $types = GameData::types();
        $prices = GameData::prices();
        $lang = Language::strings(Language::ENGLISH, ['tech']);
        foreach ($types[['edf.txt' => 'build', 'inv.txt' => 'tech', 'han.txt' => 'fleet', 'def.txt' => 'defense'][$file]] as $id) {
            $cost = $prices[$id] ?? null;
            if ($cost !== null) {
                $rows[] = [$lang['tech'][$id] ?? (string) $id, $cost['metal'], $cost['crystal'], $cost['deuterium'], $cost['factor'] ?? 1];
            }
        }
        return $rows;
    }

    /** Levels and units by group: submitted values win (cookies set now are only sent back on the next request). */
    private static function levels(): array
    {
        $levels = [];
        foreach (array_keys(self::GROUPS) as $field) {
            $levels[$field] = isset($_POST[$field]) && is_array($_POST[$field]) ? $_POST[$field] : JsonArray::decode($_COOKIE[$field] ?? null);
        }
        return $levels;
    }

    private static function setCookie(string $name, string $value, int $expires = 0): void
    {
        setcookie($name, $value, ['expires' => $expires, 'httponly' => true, 'samesite' => 'Lax']);
        $_COOKIE[$name] = $value;
    }
}
