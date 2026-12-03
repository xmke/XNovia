<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

/**
 * Settings of the fleet insurance, the fleet commanders and the player market, per universe
 * (config rows). The lobby administration sets them when it creates or changes a universe
 * (Lobby\UniverseSettings), the staff on the admin page Game features; the game code reads them
 * with int() and enabled(), which fall back on the defaults for a universe created before them.
 *
 * Rates and factors are whole numbers: percents, or hundredths of a percent where noted.
 */
final class Features
{
    /**
     * name => [default, minimum, maximum]; switches have no range (0 or 1).
     *
     * @var array<string, array{0: int, 1?: int, 2?: int}>
     */
    public const array SETTINGS = [
        // Fleet insurance.
        'ins_enabled' => [1],
        'ins_coverage' => [50, 1, 100],
        'ins_base_rate' => [500, 0, 10000],
        'ins_min_rate' => [100, 0, 10000],
        'ins_max_rate' => [3000, 0, 10000],
        'ins_history_days' => [30, 0, 365],
        'ins_history_weight' => [200, 0, 1000],
        'ins_target_min' => [50, 1, 1000],
        'ins_target_max' => [200, 1, 1000],
        'ins_free_target' => [50, 1, 1000],
        // Fleet commanders.
        'cmd_enabled' => [1],
        'cmd_max' => [5, 1, 50],
        'cmd_max_level' => [15, 1, 100],
        'cmd_max_points' => [10, 1, 100],
        'cmd_bonus_attack' => [3, 0, 100],
        'cmd_bonus_speed' => [3, 0, 100],
        'cmd_bonus_fuel' => [3, 0, 100],
        'cmd_xp_level' => [100, 1, 1000000],
        'cmd_xp_win' => [60, 0, 1000000],
        'cmd_xp_draw' => [40, 0, 1000000],
        'cmd_xp_loss' => [20, 0, 1000000],
        'cmd_xp_resources' => [10000, 1, 1000000000],
        'cmd_xp_bonus_max' => [200, 0, 1000000],
        'cmd_cost_metal' => [20000, 0, 1000000000],
        'cmd_cost_crystal' => [20000, 0, 1000000000],
        'cmd_cost_deuterium' => [10000, 0, 1000000000],
        'cmd_cost_growth' => [200, 100, 1000],
        'cmd_capture_chance' => [50, 0, 100],
        'cmd_ransom_metal' => [10000, 0, 1000000000],
        'cmd_ransom_crystal' => [10000, 0, 1000000000],
        'cmd_ransom_deuterium' => [5000, 0, 1000000000],
        'cmd_captivity_days' => [7, 1, 365],
        // Player market.
        'mkt_enabled' => [1],
        'mkt_min_amount' => [1000, 1, 1000000000],
        'mkt_max_open' => [5, 1, 100],
        'mkt_min_ratio' => [50, 1, 10000],
        'mkt_max_ratio' => [200, 1, 10000],
        'mkt_convoy_speed' => [10, 1, 10],
        'mkt_intercept' => [1],
    ];

    /** Settings shown together, by feature. */
    public const array GROUPS = ['insurance' => 'ins_', 'commanders' => 'cmd_', 'market' => 'mkt_'];

    /** Values of a new universe (merged into Lobby\UniverseSettings::DEFAULTS). */
    public const array DEFAULTS = [
        'ins_enabled' => '1', 'ins_coverage' => '50', 'ins_base_rate' => '500', 'ins_min_rate' => '100', 'ins_max_rate' => '3000',
        'ins_history_days' => '30', 'ins_history_weight' => '200', 'ins_target_min' => '50', 'ins_target_max' => '200', 'ins_free_target' => '50',
        'cmd_enabled' => '1', 'cmd_max' => '5', 'cmd_max_level' => '15', 'cmd_max_points' => '10',
        'cmd_bonus_attack' => '3', 'cmd_bonus_speed' => '3', 'cmd_bonus_fuel' => '3',
        'cmd_xp_level' => '100', 'cmd_xp_win' => '60', 'cmd_xp_draw' => '40', 'cmd_xp_loss' => '20', 'cmd_xp_resources' => '10000', 'cmd_xp_bonus_max' => '200',
        'cmd_cost_metal' => '20000', 'cmd_cost_crystal' => '20000', 'cmd_cost_deuterium' => '10000', 'cmd_cost_growth' => '200',
        'cmd_capture_chance' => '50', 'cmd_ransom_metal' => '10000', 'cmd_ransom_crystal' => '10000', 'cmd_ransom_deuterium' => '5000', 'cmd_captivity_days' => '7',
        'mkt_enabled' => '1', 'mkt_min_amount' => '1000', 'mkt_max_open' => '5', 'mkt_min_ratio' => '50', 'mkt_max_ratio' => '200',
        'mkt_convoy_speed' => '10', 'mkt_intercept' => '1',
    ];

    /** Ranges for the forms (merged into Lobby\UniverseSettings::EDITABLE). */
    public const array EDITABLE = [
        'ins_enabled' => null, 'ins_coverage' => [1, 100], 'ins_base_rate' => [0, 10000], 'ins_min_rate' => [0, 10000], 'ins_max_rate' => [0, 10000],
        'ins_history_days' => [0, 365], 'ins_history_weight' => [0, 1000], 'ins_target_min' => [1, 1000], 'ins_target_max' => [1, 1000], 'ins_free_target' => [1, 1000],
        'cmd_enabled' => null, 'cmd_max' => [1, 50], 'cmd_max_level' => [1, 100], 'cmd_max_points' => [1, 100],
        'cmd_bonus_attack' => [0, 100], 'cmd_bonus_speed' => [0, 100], 'cmd_bonus_fuel' => [0, 100],
        'cmd_xp_level' => [1, 1000000], 'cmd_xp_win' => [0, 1000000], 'cmd_xp_draw' => [0, 1000000], 'cmd_xp_loss' => [0, 1000000],
        'cmd_xp_resources' => [1, 1000000000], 'cmd_xp_bonus_max' => [0, 1000000],
        'cmd_cost_metal' => [0, 1000000000], 'cmd_cost_crystal' => [0, 1000000000], 'cmd_cost_deuterium' => [0, 1000000000], 'cmd_cost_growth' => [100, 1000],
        'cmd_capture_chance' => [0, 100], 'cmd_ransom_metal' => [0, 1000000000], 'cmd_ransom_crystal' => [0, 1000000000], 'cmd_ransom_deuterium' => [0, 1000000000],
        'cmd_captivity_days' => [1, 365],
        'mkt_enabled' => null, 'mkt_min_amount' => [1, 1000000000], 'mkt_max_open' => [1, 100], 'mkt_min_ratio' => [1, 10000], 'mkt_max_ratio' => [1, 10000],
        'mkt_convoy_speed' => [1, 10], 'mkt_intercept' => null,
    ];

    /** Value of a setting in the universe of the request, kept within its range. */
    public static function int(string $name): int
    {
        global $game_config;

        $setting = self::SETTINGS[$name] ?? throw new \InvalidArgumentException("Unknown feature setting {$name}.");
        $value = $game_config[$name] ?? null;
        if (!is_numeric($value)) {
            return $setting[0];
        }
        return isset($setting[1]) ? max($setting[1], min($setting[2], (int) $value)) : ((int) $value === 1 ? 1 : 0);
    }

    /** A feature switched on: insurance, commanders, market, or the interception of the convoys. */
    public static function enabled(string $feature): bool
    {
        return self::int(match ($feature) {
            'insurance' => 'ins_enabled',
            'commanders' => 'cmd_enabled',
            'market' => 'mkt_enabled',
            'intercept' => 'mkt_intercept',
        }) === 1 && ($feature !== 'intercept' || self::int('mkt_enabled') === 1);
    }

    /**
     * Settings of one feature, in the order of SETTINGS.
     *
     * @return list<string>
     */
    public static function group(string $group): array
    {
        $prefix = self::GROUPS[$group];
        return array_values(array_filter(array_keys(self::SETTINGS), static fn (string $name): bool => str_starts_with($name, $prefix)));
    }

    /** Group of a setting, or null for another setting. */
    public static function groupOf(string $name): ?string
    {
        foreach (self::GROUPS as $group => $prefix) {
            if (str_starts_with($name, $prefix) && isset(self::SETTINGS[$name])) {
                return $group;
            }
        }
        return null;
    }

    /**
     * Form fields of the feature settings, by group, for the lobby and the admin page.
     *
     * @param array<string, string> $values current values (missing: default)
     * @param array<string, mixed> $lang
     * @return list<array{key: string, title: string, description: string, fields: list<array<string, mixed>>}>
     */
    public static function formGroups(array $values, array $lang): array
    {
        $groups = [];
        foreach (array_keys(self::GROUPS) as $group) {
            $fields = [];
            foreach (self::group($group) as $name) {
                $range = self::EDITABLE[$name];
                $value = (string) ($values[$name] ?? self::DEFAULTS[$name]);
                $fields[] = [
                    'name' => $name,
                    'label' => $lang['feat_' . $name] ?? $name,
                    'switch' => $range === null,
                    'checked' => $range === null && ($value === '1' || $value === 'on'),
                    'value' => $value,
                    'min' => $range[0] ?? 0,
                    'max' => $range[1] ?? 1,
                    'default' => self::DEFAULTS[$name],
                ];
            }
            $groups[] = [
                'key' => $group,
                'title' => $lang['feat_group_' . $group] ?? $group,
                'description' => $lang['feat_desc_' . $group] ?? '',
                'fields' => $fields,
            ];
        }
        return $groups;
    }

    /**
     * Settings that do not fit together, '' when the values are consistent (each one already
     * within its range). Returns the name of the setting to correct.
     *
     * @param array<string, string|int> $values
     */
    public static function inconsistent(array $values): string
    {
        $get = static fn (string $name): int => (int) ($values[$name] ?? self::SETTINGS[$name][0]);
        return match (true) {
            $get('ins_min_rate') > $get('ins_max_rate') => 'ins_min_rate',
            $get('ins_target_min') > $get('ins_target_max') => 'ins_target_min',
            // The fuel saving must leave some fuel to burn.
            $get('cmd_bonus_fuel') * $get('cmd_max_points') > 90 => 'cmd_bonus_fuel',
            // Each level gives a point: more points per skill than levels would never be reached.
            $get('cmd_max_points') > 3 * $get('cmd_max_level') => 'cmd_max_points',
            $get('mkt_min_ratio') > 100 || $get('mkt_max_ratio') < 100 => $get('mkt_min_ratio') > 100 ? 'mkt_min_ratio' : 'mkt_max_ratio',
            default => '',
        };
    }
}
