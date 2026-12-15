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
        Language::load('buildings');
        Language::load('resources');
        // Moons do not produce resources.
        if ($planet['planet_type'] == 3) {
            foreach (self::RESOURCES as $name) {
                $game_config[$name . '_basic_income'] = 0;
            }
        }
        if ($_POST && (int) $planet['planet_type'] === 1) {
            $settings = [];
            foreach (['metal_mine', 'crystal_mine', 'deuterium_synthesizer', 'solar_plant', 'fusion_plant', 'solar_satellite'] as $field) {
                if (!isset($_POST[$field])) {
                    continue;
                }
                if (!is_string($_POST[$field]) || !preg_match('/^(?:0|[1-9]0|100)$/D', $_POST[$field])) {
                    header('Location: index.php?page=overview');
                    exit;
                }
                $settings[$field . '_percent'] = intdiv((int) $_POST[$field], 10);
            }
            if ($settings !== []) {
                $updated = Database::transaction(static fn () => \Xmke\Xnova\Game\Planet\ResourceWorker::changeSettings(
                    (int) $planet['id'], (int) $player['id'], $settings, $game_config
                ));
                if (!$updated) {
                    header('Location: index.php?page=overview');
                    exit;
                }
                $planetrow = $planet = $updated + $planet;
            }
        }
        $productionPercent = ResourceUpdate::productionLevel(ResourceUpdate::production($planet, $player, $game_config));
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
                    $row[$name . '_type'] = Format::signed(Format::number($name === 'energy' ? $amount : $amount * 0.01 * $productionPercent));
                }
                $rows .= Template::render('resources_row', $row);
            }
        }

        $level = $productionPercent;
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
        $queue = (string) $planetrow['b_building_id'];
        $queued = $queue && $queue !== '0' ? count(explode(';', $queue)) : 0;
        $parse['upgrades'] = [];
        $ids = $planetrow['planet_type'] == 3 ? [12, 22, 23, 24] : [1, 2, 3, 4, 12, 22, 23, 24];
        foreach ($ids as $id) {
            if (\Xmke\Xnova\Game\TechTree::isAvailable($player, $planetrow, $id)) {
                $parse['upgrades'][] = [
                    'name' => $lang['tech'][$id], 'level' => $planetrow[$resource[$id]],
                    'price' => \Xmke\Xnova\View\CostText::price($player, $planetrow, $id),
                    'upgrade' => \Xmke\Xnova\View\ConstructionPages::buildingAction($planetrow, $player, $id, $queued),
                ];
            }
        }
        Page::display(Template::render('resources', $parse), $parse['Production_of_resources_in_the_planet']);
    }
}
