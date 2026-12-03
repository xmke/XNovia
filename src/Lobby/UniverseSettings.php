<?php

declare(strict_types=1);

namespace Xmke\Xnova\Lobby;

/**
 * Settings that belong to one universe (config rows with its universe_id). The lobby
 * administration sets the editable ones when it creates or changes a universe; the other ones
 * are kept up to date by the game (positions given to new players, ranking times...).
 */
final class UniverseSettings
{
    /** Values of a new universe. */
    public const array DEFAULTS = [
        'users_amount' => '0',
        'game_speed' => '2500',
        'fleet_speed' => '2500',
        'resource_multiplier' => '1',
        'energy_multiplier' => '1',
        'fleet_debris_percentage' => '30',
        'defense_debris_percentage' => '0',
        'initial_fields' => '163',
        'game_disable' => '0',
        'close_reason' => 'The game is closed for the moment.',
        'metal_basic_income' => '20',
        'crystal_basic_income' => '10',
        'deuterium_basic_income' => '0',
        'energy_basic_income' => '0',
        'BuildLabWhileRun' => '0',
        'LastAssignedGalaxyPos' => '1',
        'LastAssignedSystemPos' => '8',
        'LastAssignedPlanetPos' => '3',
        'vacation_mode_minimum' => '1',
        'noobprotection' => '1',
        'noobprotectiontime' => '5000',
        'noobprotectionmulti' => '5',
        'OverviewNewsFrame' => '1',
        'OverviewNewsText' => 'Welcome to the new XNova server',
        'OverviewBanner' => '0',
        'OverviewClickBanner' => '',
        'ExtCopyFrame' => '0',
        'ExtCopyOwner' => '',
        'ExtCopyFunct' => '',
        'ForumBannerFrame' => '0',
        'stat_settings' => '1000',
        'stats' => '',
        'stats_ranked_at' => '0',
        'stats_snapshot_at' => '0',
        'points_version' => '1',
        'link_enable' => '0',
        'link_name' => '',
        'link_url' => '',
        'enable_announces' => '1',
        'enable_marchand' => '1',
        'enable_notes' => '1',
        'enable_officers' => '1',
        'banner_source_post' => '../images/bann.png',
        'ban_duration' => '30',
        'enable_bot' => '0',
        'max_galaxy' => '9',
        'max_system' => '499',
        'max_planet' => '15',
        'stock_enabled' => '0',
        'stock_max_accounts' => '3',
    ] + \Xmke\Xnova\Game\Features::DEFAULTS;

    /**
     * Settings chosen in the lobby administration: name => [minimum, maximum] for numbers,
     * null for on/off switches.
     *
     * @var array<string, array{int, int}|null>
     */
    public const array EDITABLE = [
        'game_speed' => [1, 1000000],
        'fleet_speed' => [1, 1000000],
        'resource_multiplier' => [1, 1000],
        'energy_multiplier' => [1, 1000],
        'metal_basic_income' => [0, 1000000],
        'crystal_basic_income' => [0, 1000000],
        'deuterium_basic_income' => [0, 1000000],
        'energy_basic_income' => [0, 1000000],
        'initial_fields' => [1, 1000],
        'fleet_debris_percentage' => [0, 100],
        'defense_debris_percentage' => [0, 100],
        'noobprotection' => null,
        'noobprotectiontime' => [0, 100000000],
        'noobprotectionmulti' => [1, 100],
        'max_galaxy' => [1, 50],
        'max_system' => [1, 999],
        'max_planet' => [4, 15],
        'enable_marchand' => null,
        'enable_officers' => null,
        'enable_notes' => null,
        'enable_announces' => null,
        'stock_enabled' => null,
        'stock_max_accounts' => [1, \Xmke\Xnova\Game\StockExchange::MAX_ACCOUNTS],
    ] + \Xmke\Xnova\Game\Features::EDITABLE;

    /** Universe size settings: they cannot shrink once players live in the universe. */
    public const array SIZE = ['max_galaxy', 'max_system', 'max_planet'];

    /**
     * Size of the universe of the request as the constants the game code reads.
     *
     * @param array<string, string> $settings
     */
    public static function defineSize(array $settings): void
    {
        $sizes = [
            'MAX_GALAXY_IN_WORLD' => (int) ($settings['max_galaxy'] ?? self::DEFAULTS['max_galaxy']),
            'MAX_SYSTEM_IN_GALAXY' => (int) ($settings['max_system'] ?? self::DEFAULTS['max_system']),
            'MAX_PLANET_IN_SYSTEM' => (int) ($settings['max_planet'] ?? self::DEFAULTS['max_planet']),
        ];
        foreach ($sizes as $name => $value) {
            if (!defined($name)) {
                define($name, max(1, $value));
            }
        }
    }

    /**
     * Valid value of an editable setting from a submitted form, or null when it is refused.
     */
    public static function clean(string $name, mixed $value): ?string
    {
        if (!array_key_exists($name, self::EDITABLE)) {
            return null;
        }
        $range = self::EDITABLE[$name];
        if ($range === null) {
            return $value === '1' || $value === 'on' ? '1' : '0';
        }
        if (!is_string($value) || !preg_match('/^\d{1,10}$/D', $value)) {
            return null;
        }
        $number = (int) $value;
        return $number >= $range[0] && $number <= $range[1] ? (string) $number : null;
    }
}
