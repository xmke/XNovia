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

        $rows = '';
        foreach (explode(';', (string) ($fleet['fleet_array'] ?? '')) as $group) {
            if ($group === '') {
                continue;
            }
            [$ship, $count] = array_pad(explode(',', $group), 2, 0);
            $rows .= self::row((string) ($lang['tech'][(int) $ship] ?? ''), Format::number($count));
        }
        return self::link('<table width="200">' . $rows . '</table>', $label, $cssClass);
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
        $rows = self::row($lang['Metal'], Format::number($metal))
            . self::row($lang['Crystal'], Format::number($crystal))
            . self::row($lang['Deuterium'], Format::number($deuterium));
        return self::link('<table width="200">' . $rows . '</table>', $label, $cssClass);
    }

    private static function row(string $name, string $value): string
    {
        return '<tr><td width="50%" align="left"><font color="white">' . $name . '</font></td>'
            . '<td width="50%" align="right"><font color="white">' . $value . '</font></td></tr>';
    }

    private static function link(string $tooltip, string $label, string $cssClass): string
    {
        return '<a href="#" onmouseover="' . Html::tooltip($tooltip, '') . '" onmouseout="return nd();" class="'
            . Html::escape($cssClass) . '">' . $label . '</a>';
    }
}
