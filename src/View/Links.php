<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

/**
 * Coordinate and player links used in fleet lists and reports.
 */
final class Links
{
    /**
     * @param array<string, mixed> $fleet fleets table row
     */
    public static function fleetStart(array $fleet, string $attributes = ''): string
    {
        return self::coordinates((int) $fleet['fleet_start_galaxy'], (int) $fleet['fleet_start_system'], (int) $fleet['fleet_start_planet'], $attributes);
    }

    /**
     * @param array<string, mixed> $fleet fleets table row
     */
    public static function fleetTarget(array $fleet, string $attributes = ''): string
    {
        return self::coordinates((int) $fleet['fleet_end_galaxy'], (int) $fleet['fleet_end_system'], (int) $fleet['fleet_end_planet'], $attributes);
    }

    /**
     * @param array<string, mixed> $planet planets table row
     */
    public static function planet(array $planet): string
    {
        return self::coordinates((int) $planet['galaxy'], (int) $planet['system'], (int) $planet['planet']);
    }

    /**
     * Name of the owner of an incoming fleet with a "write a message" link.
     *
     * @param array<string, mixed> $fleet fleets row with owner_name
     */
    public static function hostilePlayer(array $fleet): string
    {
        global $lang;

        return Html::escape($fleet['owner_name'] ?? '') . ' '
            . '<a href="index.php?page=messages&mode=write&amp;id=' . (int) $fleet['fleet_owner'] . '">'
            . '<img src="' . DEFAULT_SKINPATH . 'img/m.gif" alt="' . $lang['ov_message'] . '" title="' . $lang['ov_message'] . '" border="0"></a>';
    }

    private static function coordinates(int $galaxy, int $system, int $planet, string $attributes = ''): string
    {
        return '<a href="index.php?page=galaxy&mode=3&amp;galaxy=' . $galaxy . '&amp;system=' . $system . '"'
            . ($attributes === '' ? '' : ' ' . $attributes) . '>[' . $galaxy . ':' . $system . ':' . $planet . ']</a>';
    }
}
