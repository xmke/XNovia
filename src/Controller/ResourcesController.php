<?php

// Production of the current planet and its production settings. Values come from requests and
// the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class ResourcesController implements \Xmke\Xnova\Http\Controller
{
    private const array RESOURCES = ['metal', 'crystal', 'deuterium'];

    public function handle(): void
    {
        global $user, $planetrow, $lang, $ProdGrid, $resource, $reslist, $game_config;
        $player = $user;
        $planet = $planetrow;
        Language::load('resources');
        // Moons do not produce resources.
        if ($planet['planet_type'] == 3) {
            foreach (self::RESOURCES as $name) {
                $game_config[$name . '_basic_income'] = 0;
            }
        }
        $set = [];
        $values = [];
        if ($_POST) {
            foreach (['metal_mine', 'crystal_mine', 'deuterium_synthesizer', 'solar_plant', 'fusion_plant', 'solar_satellite'] as $field) {
                $value = $_POST[$field] ?? null;
                if ($value !== null && isset($planet[$field . '_percent'])) {
                    if (!is_numeric($value) || !in_array((int) $value, range(0, 100, 10), true)) {
                        header('Location: index.php?page=overview');
                        exit;
                    }
                    $planet[$field . '_percent'] = $value / 10;
                    $set[] = Database::identifier($field . '_percent') . ' = ?';
                    $values[] = $value / 10;
                }
            }
        }

        if ($planet['energy_max'] == 0 && $planet['energy_used'] > 0) {
            $productionPercent = 0;
        } elseif ($planet['energy_max'] > 0 && ($planet['energy_used'] + $planet['energy_max']) < 0) {
            $productionPercent = min(100, floor($planet['energy_max'] / $planet['energy_used'] * 100));
        } else {
            $productionPercent = 100;
        }
        foreach (self::RESOURCES as $index => $name) {
            $planet[$name . '_max'] = ResourceUpdate::storageCapacity($planet[$resource[22 + $index]], $player);
            $planet[$name . '_perhour'] = 0;
        }
        $planet['energy_max'] = 0;
        $planet['energy_used'] = 0;
        $rows = '';
        foreach ($reslist['prod'] as $id) {
            if ($planet[$resource[$id]] > 0 && isset($ProdGrid[$id])) {
                $level = $planet[$resource[$id]];
                $formula = static fn (string $type) => $ProdGrid[$id]['formula'][$type]($level, $planet[$resource[$id] . '_percent'], $planet['temp_max'], (int) ($player['energy_tech'] ?? 0));
                $made = [];
                foreach (self::RESOURCES as $name) {
                    $made[$name] = floor($formula($name) * $game_config['resource_multiplier'] * (1 + ($player['rpg_geologist'] * 0.05)));
                    $planet[$name . '_perhour'] += $made[$name];
                }
                $made['energy'] = floor($formula('energy') * (float) ($game_config['energy_multiplier'] ?? 1) * (1 + ($player['rpg_engineer'] * 0.05)));
                $planet[$made['energy'] > 0 ? 'energy_max' : 'energy_used'] += $made['energy'];

                $percent = $planet[$resource[$id] . '_percent'];
                $row = [
                    'name' => $resource[$id], 'percent' => $percent,
                    'options' => array_map(static fn (int $option): array => ['value' => $option * 10, 'selected' => $option == $percent], range(10, 0)),
                    'type' => $lang['tech'][$id], 'level' => $id > 200 ? $lang['quantity'] : $lang['level'], 'level_type' => $level,
                ];
                foreach ($made as $name => $amount) {
                    $row[$name . '_type'] = Format::signed(Format::number($amount * 0.01 * $productionPercent));
                }
                $rows .= Template::render('resources_row', $row);
            }
        }

        if ($planet['energy_max'] == 0 && $planet['energy_used'] > 0) {
            $level = 0;
        } elseif ($planet['energy_max'] > 0 && abs($planet['energy_used']) > $planet['energy_max']) {
            $level = floor($planet['energy_max'] / $planet['energy_used'] * 100);
        } elseif ($planet['energy_max'] == 0 && abs($planet['energy_used']) > $planet['energy_max']) {
            $level = 0;
        } else {
            $level = 100;
        }
        $level = $level > 100 ? 100 : $level;
        $parse = [
            'resource_row' => $rows,
            'Production_of_resources_in_the_planet' => Language::format($lang['Production_of_resources_in_the_planet'], ['planet' => $planet['name']]),
            'energy_basic_income' => $game_config['energy_basic_income'] * $game_config['resource_multiplier'],
        ] + $lang;
        foreach (self::RESOURCES as $name) {
            $income = $game_config[$name . '_basic_income'] * $game_config['resource_multiplier'];
            $parse[$name . '_basic_income'] = $income;
            $parse[$name . '_full'] = $planet[$name . '_max'] < $planet[$name];
            $parse[$name . '_max'] = Format::number($planet[$name . '_max'] / 1000);
            $parse[$name . '_total'] = Format::signed(Format::number(floor(($planet[$name . '_perhour'] * 0.01 * $level) + $income)));
            foreach (['daily' => 24, 'weekly' => 24 * 7, 'monthly' => 24 * 30] as $period => $hours) {
                $parse[$period . '_' . $name] = Format::signed(Format::number(floor($planet[$name . '_perhour'] * $hours * 0.01 * $level + $income * $hours)));
            }
            $parse[$name . '_storage'] = floor($planet[$name] / $planet[$name . '_max'] * 100) . $lang['o/o'];
            $bar = floor(($planet[$name] / $planet[$name . '_max'] * 100) * 2.5);
            $parse[$name . '_storage_bar'] = $bar > 250 ? 250 : $bar;
            $parse[$name . '_storage_barcolor'] = $bar > 250 ? '#C00000' : ($bar > 200 ? '#C0C000' : '#00C000');
        }
        $parse['energy_total'] = Format::signed(Format::number(floor(($planet['energy_max'] + $parse['energy_basic_income']) + $planet['energy_used'])));
        $parse['production_level_bar'] = $level * 2.5;
        $parse['production_level'] = "{$level}%";
        $parse['production_level_barcolor'] = '#00ff00';
        // Production percentages are written only when the form changed them.
        if ($values !== []) {
            // The background worker computes the production again at its next tick.
            Database::query('UPDATE {{table}} SET ' . implode(', ', $set) . ', ' . ResourceUpdate::INVALIDATE . ' WHERE universe_id = {{universe}} AND `id` = ?', 'planets', [...$values, $planet['id']]);
        }
        Page::display(Template::render('resources', $parse), $parse['Production_of_resources_in_the_planet']);
    }
}
