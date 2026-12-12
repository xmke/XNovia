<?php

// Information page of a building, research, ship, defense or officer. Values come from requests
// and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\ElementCost;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\JumpGate;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Countdown;
use Xmke\Xnova\View\Links;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class InfosController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $CombatCaps;
        $id = (int) ($_GET['gid'] ?? 0);
        Language::load('infos');
        if (!isset($lang['info'][$id])) {
            \Xmke\Xnova\Http\Request::abort(404);
        }
        // Template of the page, teardown form, columns of the production table.
        [$template, $destroy, $columns] = match (true) {
            $id >= 1 && $id <= 3 => ['info_buildings_table', true, ['need' => true]],
            $id == 4 => ['info_buildings_table', true, ['energy' => true]],
            $id == 12 => ['info_buildings_table', true, ['energy' => true, 'need' => true, 'deuterium' => true]],
            $id == 42 => ['info_buildings_table', true, ['range' => true]],
            ($id >= 14 && $id <= 32) || $id == 34 || $id == 43 || $id == 44 => ['info_buildings_general', true, null],
            $id >= 202 && $id <= 216 => ['info_buildings_fleet', false, null],
            ($id >= 401 && $id <= 408) || ($id >= 502 && $id <= 503) => ['info_buildings_defense', false, null],
            $id >= 601 && $id <= 615 => ['info_officers_general', false, null],
            default => ['info_buildings_general', false, null],
        };
        $parse = ['name' => $lang['info'][$id]['name'], 'image' => $id, 'description' => $lang['info'][$id]['description']] + $lang;
        if (($id >= 202 && $id <= 216) || ($id >= 401 && $id <= 408) || ($id >= 502 && $id <= 503)) {
            $parse['element_typ'] = $lang['tech'][$id < 400 ? 200 : 400];
            if ($id < 500) {
                $parse['rapid_fire'] = self::rapidFire($id);
            }
            $parse['hull_pt'] = Format::number($pricelist[$id]['metal'] + $pricelist[$id]['crystal']);
            $parse['shield_pt'] = Format::number($CombatCaps[$id]['shield']);
            $parse['attack_pt'] = Format::number($CombatCaps[$id]['attack']);
            if ($id < 400) {
                $parse['capacity_pt'] = Format::number($pricelist[$id]['capacity']);
                $parse['base_speed'] = Format::number($pricelist[$id]['speed']);
                $parse['base_conso'] = Format::number($pricelist[$id]['consumption']);
                // Speed and consumption with the upgraded drive.
                if ($id == 202 || $id == 211) {
                    $parse['upd_speed'] = Format::number($pricelist[$id]['speed2']);
                }
                if ($id == 202) {
                    $parse['upd_conso'] = Format::number($pricelist[$id]['consumption2']);
                }
            }
        }
        if ($columns !== null) {
            $columns += ['need' => false, 'range' => false, 'energy' => false, 'deuterium' => false];
            $parse['table_head'] = Template::render('info_table_head', $columns + $lang);
            $parse['table_data'] = self::productionTable($user, $planetrow, $id, $columns);
        }
        $page = Template::render($template, $parse);
        $level = $planetrow[$resource[$id] ?? ""] ?? 0;
        if ($id == 43 && $level > 0) {
            $wait = JumpGate::nextJumpWait($planetrow);
            $parse['gate_start_link'] = Links::planet($planetrow);
            $parse['gate_wait'] = $wait['value'] != 0;
            $parse['gate_script_go'] = $wait['value'] != 0 ? Countdown::script('Gate', '1', $wait['value'], false) : '';
            $parse['gate_moons'] = self::jumpableMoons($user, $planetrow);
            $parse['gate_fleet_rows'] = self::gateShips($planetrow);
            $page .= Template::render('gate_fleet_table', $parse + ['csrf_token' => Csrf::token()]);
        }
        if ($destroy && $level > 0) {
            $cost = ElementCost::cost($user, $planetrow, $id, true, true);
            $page .= Template::render('info_buildings_destroy', [
                'destroy_id' => $id, 'csrf_token' => Csrf::token(), 'levelvalue' => $level, 'nfo_metal' => $lang['Metal'],
                'nfo_crysta' => $lang['Crystal'], 'nfo_deuter' => $lang['Deuterium'], 'metal' => Format::number($cost['metal']),
                'crystal' => Format::number($cost['crystal']), 'deuterium' => Format::number($cost['deuterium']),
                'destroytime' => Format::duration(ElementCost::buildTime($user, $planetrow, $id) / 2),
            ] + $parse);
        }
        Page::display($page, $lang['nfo_page_title']);
    }

    /** Ships of the moon that can go through the jump gate. */
    private static function gateShips(array $planet): string
    {
        global $resource, $lang;
        $rows = '';
        $index = 1;
        for ($ship = 300; $ship > 200; $ship--) {
            if (($resource[$ship] ?? '') != '' && $planet[$resource[$ship]] > 0) {
                $rows .= Template::render('gate_fleet_rows', ['idx' => $index++, 'fleet_id' => $ship, 'fleet_name' => $lang['tech'][$ship], 'fleet_max' => Format::number($planet[$resource[$ship]]), 'gate_ship_dispo' => $lang['gate_ship_dispo']]);
            }
        }
        return $rows;
    }

    /** Other moons of the player with a jump gate. */
    private static function jumpableMoons(array $user, array $planet): array
    {
        global $resource;
        $moons = [];
        foreach (Database::fetchAll("SELECT id, `galaxy`, `system`, planet, name, jump_gate, last_jump_time FROM {{table}} WHERE universe_id = {{universe}} AND `planet_type` = '3' AND `id_owner` = ?;", 'planets', [$user['id']]) as $moon) {
            if ($moon['id'] != $planet['id'] && $moon[$resource[43]] >= 1) {
                $moons[] = ['id' => $moon['id'], 'galaxy' => $moon['galaxy'], 'system' => $moon['system'], 'planet' => $moon['planet'], 'name' => $moon['name'], 'wait' => JumpGate::nextJumpWait($moon)['string']];
            }
        }
        return $moons;
    }

    /**
     * Rows of the production table (template info_table_rows) from two levels below the current one,
     * with the production settings of the planet; $columns: need (two consumption columns), range (sensor phalanx).
     */
    private static function productionTable(array $user, array $planet, int $id, array $columns): string
    {
        global $ProdGrid, $resource, $game_config;
        $factor = $planet[$resource[$id] . '_percent'] ?? 0;
        $temperature = $planet['temp_max'];
        $currentLevel = $planet[$resource[$id]];
        $production = static fn (string $type, int $level): float => $type === 'energy'
            ? (floor(($ProdGrid[$id]['formula']['energy'] ?? static fn (): float => 0.0)($level, $factor, $temperature, (int) ($user['energy_tech'] ?? 0)) * (float) ($game_config['energy_multiplier'] ?? 1)) * (1 + ($user['rpg_engineer'] * 0.05)))
            : (floor(($ProdGrid[$id]['formula'][$type] ?? static fn (): float => 0.0)($level, $factor, $temperature, (int) ($user['energy_tech'] ?? 0)) * $game_config['resource_multiplier']) * (1 + ($user['rpg_geologist'] * 0.05)));
        $prodAt = static fn (int $level): array => [1 => $production('metal', $level), 2 => $production('crystal', $level), 3 => $production('deuterium', $level), 4 => $production('energy', $level)];

        $prod = $prodAt($currentLevel > 0 ? (int) $currentLevel : 1);
        $actualProd = floor($prod[$id] ?? 0);
        $actualNeed = $id != 12 ? floor($prod[4]) : floor($prod[3]);
        $startLevel = max(1, $currentLevel - 2);
        $rows = [];
        $first = 0;
        for ($level = $startLevel; $level < $startLevel + 10; $level++) {
            $row = $columns + ['level' => $level, 'current' => $currentLevel == $level];
            if ($id == 42) {
                // Sensor phalanx: range by level.
                $row['build_range'] = ($level * $level) - 1;
            } else {
                $prod = $prodAt((int) $level);
                // The fusion plant makes energy and uses deuterium.
                $made = $id != 12 ? ($prod[$id] ?? 0) : $prod[4];
                $used = $id != 12 ? $prod[4] : $prod[3];
                $row += [
                    'has_gain' => $first > 0, 'build_gain' => Format::number(floor($made - $first)), 'build_prod' => Format::number(floor($made)),
                    'build_prod_diff' => Format::signed(Format::number(floor($made - $actualProd))),
                    'build_need' => Format::signed(Format::number(floor($used))),
                    'build_need_diff' => Format::signed(Format::number(floor($used - $actualNeed))),
                ];
                if ($first == 0) {
                    $first = floor($made);
                }
            }
            $rows[] = $row;
        }
        return Template::render('info_table_rows', ['rows' => $rows]);
    }

    /** Rapid fire of the unit against others, then of others against it. */
    private static function rapidFire(int $id): string
    {
        global $lang, $CombatCaps;
        $to = [];
        $from = [];
        for ($type = 200; $type < 500; $type++) {
            $name = $lang['tech'][$type] ?? $lang['info'][$type]['name'] ?? (string) $type;
            if (($CombatCaps[$id]['sd'][$type] ?? 0) > 1) {
                $to[] = ['name' => $name, 'value' => $CombatCaps[$id]['sd'][$type]];
            }
            if (($CombatCaps[$type]['sd'][$id] ?? 0) > 1) {
                $from[] = ['name' => $name, 'value' => $CombatCaps[$type]['sd'][$id]];
            }
        }
        return Template::render('info_rapid_fire', ['to' => $to, 'from' => $from, 'nfo_rf_again' => $lang['nfo_rf_again'], 'nfo_rf_from' => $lang['nfo_rf_from']]);
    }
}
