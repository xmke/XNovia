<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Game\Format;

/**
 * Links whose tooltip lists the ships or the cargo of a fleet.
 */
final class FleetPopup
{
    /**
     * @param array<string, mixed> $fleet fleets table row
     */
    public static function ships(array $fleet, string $label, string $cssClass): string
    {
        global $lang;

        $rows = [];
        foreach (explode(';', (string) ($fleet['fleet_array'] ?? '')) as $group) {
            if ($group === '') {
                continue;
            }
            [$ship, $count] = array_pad(explode(',', $group), 2, 0);
            $rows[] = self::row((string) ($lang['tech'][(int) $ship] ?? ''), Format::number($count));
        }
        return self::link($rows, $label, $cssClass);
    }

    /**
     * Mission label whose tooltip shows the transported resources (plain label when empty).
     *
     * @param array<string, mixed> $fleet fleets table row
     */
    public static function cargo(array $fleet, string $label, string $cssClass): string
    {
        global $lang;

        $metal = (float) $fleet['fleet_resource_metal'];
        $crystal = (float) $fleet['fleet_resource_crystal'];
        $deuterium = (float) $fleet['fleet_resource_deuterium'];
        if ($metal + $crystal + $deuterium == 0) {
            return $label;
        }
        $rows = [
            self::row($lang['Metal'], Format::number($metal)),
            self::row($lang['Crystal'], Format::number($crystal)),
            self::row($lang['Deuterium'], Format::number($deuterium)),
        ];
        return self::link($rows, $label, $cssClass);
    }

    private static function row(string $name, string $value): array
    {
        return ['name' => $name, 'value' => $value];
    }

    /** Label with a tooltip listing the rows (name, value). */
    private static function link(array $rows, string $label, string $cssClass): string
    {
        return Template::render('fleet_popup', ['rows' => $rows, 'label' => $label, 'css' => $cssClass]);
    }
}
