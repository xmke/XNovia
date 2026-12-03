<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\ResourceUpdate;

/**
 * Production of a planet as shown by the Resources page of the game (same formulas), for a
 * read-only view in the administration: nothing is saved.
 */
final class PlanetProduction
{
    /**
     * @param array<string, mixed> $planet planets table row
     * @param array<string, mixed> $owner  users row joined with users_tech (officers, energy technology)
     * @return array<string, mixed> template data: rows, totals, storage, production level
     */
    public static function view(array $planet, array $owner): array
    {
        global $ProdGrid, $resource, $reslist, $game_config, $lang;

        $multiplier = (float) $game_config['resource_multiplier'];
        $energyMultiplier = (float) ($game_config['energy_multiplier'] ?? 1);
        $geologist = 1 + (int) ($owner['rpg_geologist'] ?? 0) * 0.05;
        $engineer = 1 + (int) ($owner['rpg_engineer'] ?? 0) * 0.05;
        $energyTech = (int) ($owner['energy_tech'] ?? 0);
        $temperature = (float) $planet['temp_max'];

        $raw = [];
        $totals = ['metal' => 0.0, 'crystal' => 0.0, 'deuterium' => 0.0, 'energy_max' => 0.0, 'energy_used' => 0.0];
        foreach ($reslist['prod'] as $element) {
            $column = $resource[$element] ?? null;
            if ($column === null || (float) ($planet[$column] ?? 0) <= 0 || !isset($ProdGrid[$element])) {
                continue;
            }
            $level = (float) $planet[$column];
            $factor = (float) ($planet[$column . '_percent'] ?? 10);
            $formula = $ProdGrid[$element]['formula'];
            $row = [
                'element' => $element,
                'level' => $level,
                'percent' => (int) $factor * 10,
                'metal' => floor($formula['metal']($level, $factor, $temperature, $energyTech) * $multiplier * $geologist),
                'crystal' => floor($formula['crystal']($level, $factor, $temperature, $energyTech) * $multiplier * $geologist),
                'deuterium' => floor($formula['deuterium']($level, $factor, $temperature, $energyTech) * $multiplier * $geologist),
                'energy' => floor($formula['energy']($level, $factor, $temperature, $energyTech) * $energyMultiplier * $engineer),
            ];
            $totals['metal'] += $row['metal'];
            $totals['crystal'] += $row['crystal'];
            $totals['deuterium'] += $row['deuterium'];
            $totals[$row['energy'] > 0 ? 'energy_max' : 'energy_used'] += $row['energy'];
            $raw[] = $row;
        }

        // Production level: what the energy produced covers of the energy used.
        $level = 100;
        if ($totals['energy_used'] < 0) {
            $level = $totals['energy_max'] <= 0 ? 0 : (int) min(100, floor($totals['energy_max'] / abs($totals['energy_used']) * 100));
        }

        $rows = [];
        foreach ($raw as $row) {
            $rows[] = [
                'name' => $lang['tech'][$row['element']] ?? $resource[$row['element']],
                'level' => Format::number($row['level']),
                'is_unit' => $row['element'] > 200,
                'percent' => $row['percent'],
                'metal' => self::signed($row['metal'] * $level / 100),
                'crystal' => self::signed($row['crystal'] * $level / 100),
                'deuterium' => self::signed($row['deuterium'] * $level / 100),
                'energy' => self::signed($row['energy']),
            ];
        }

        $basic = [];
        foreach (['metal', 'crystal', 'deuterium', 'energy'] as $key) {
            $basic[$key] = (float) ($game_config[$key . '_basic_income'] ?? 0) * $multiplier;
        }
        $storage = [];
        foreach (['metal' => 22, 'crystal' => 23, 'deuterium' => 24] as $key => $element) {
            $capacity = ResourceUpdate::storageCapacity($planet[$resource[$element]] ?? 0, $owner);
            $storage[$key] = ['capacity' => Format::number($capacity), 'full' => (float) $planet[$key] >= $capacity];
        }
        $hourly = [];
        foreach (['metal', 'crystal', 'deuterium'] as $key) {
            $hourly[$key] = floor($totals[$key] * $level / 100 + $basic[$key]);
        }

        return [
            'production_rows' => $rows,
            'production_level' => $level,
            'production_low' => $level < 100,
            'basic_metal' => self::signed($basic['metal']),
            'basic_crystal' => self::signed($basic['crystal']),
            'basic_deuterium' => self::signed($basic['deuterium']),
            'basic_energy' => self::signed($basic['energy']),
            'total_metal' => self::signed($hourly['metal']),
            'total_crystal' => self::signed($hourly['crystal']),
            'total_deuterium' => self::signed($hourly['deuterium']),
            'total_energy' => self::signed($totals['energy_max'] + $basic['energy'] + $totals['energy_used']),
            'daily_metal' => Format::number($hourly['metal'] * 24),
            'daily_crystal' => Format::number($hourly['crystal'] * 24),
            'daily_deuterium' => Format::number($hourly['deuterium'] * 24),
            'storage_metal' => $storage['metal'],
            'storage_crystal' => $storage['crystal'],
            'storage_deuterium' => $storage['deuterium'],
        ];
    }

    private static function signed(float $value): string
    {
        $text = Format::number(floor($value));
        return '<span class="' . ($value < 0 ? 'adm-bad' : ($value > 0 ? 'adm-yes' : 'adm-no')) . '">' . ($value > 0 ? '+' : '') . $text . '</span>';
    }
}
