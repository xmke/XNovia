<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Game\ElementCost;
use Xmke\Xnova\Game\Format;

/**
 * HTML snippets listing what an element costs and what would remain afterwards.
 */
final class CostText
{
    /**
     * "Requires: Metal: 60 Crystal: 15", missing amounts in red.
     */
    public static function price(array $user, array $planet, int $element, bool $incremental = true): string
    {
        global $lang;

        $text = $lang['Requires'] . ': ';
        foreach (self::nonZeroCosts($user, $planet, $element, $incremental) as $resource => $cost) {
            $available = (float) ($planet[$resource] ?? 0);
            $text .= self::label($resource) . ': ';
            if ($cost > $available) {
                $text .= '<b style="color:red;"> <t title="-' . Format::number($cost - $available) . '">'
                    . '<span class="noresources">' . Format::number($cost) . '</span></t></b> ';
            } else {
                $text .= '<b style="color:lime;"> <span class="noresources">' . Format::number($cost) . '</span></b> ';
            }
        }
        return $text;
    }

    /**
     * Resources left on the planet after paying for the element.
     */
    public static function remaining(array $user, array $planet, int $element, bool $incremental = true): string
    {
        global $lang;

        $text = '<br><font color="#7f7f7f">' . $lang['Rest_ress'] . ': ';
        foreach (self::nonZeroCosts($user, $planet, $element, $incremental) as $resource => $cost) {
            $rest = (float) ($planet[$resource] ?? 0) - $cost;
            $color = $rest < 0 ? 'rgb(127, 95, 96)' : 'rgb(95, 127, 108)';
            $text .= self::label($resource) . ': <b style="color: ' . $color . ';">' . Format::number($rest) . '</b> ';
        }
        return $text . '</font>';
    }

    /** @return array<string, float> */
    /** "Construction time: ..." line shown under a building, research, ship or defense. */
    public static function buildTime(int|float $seconds): string
    {
        global $lang;

        return '<br>' . $lang['ConstructionTime'] . ': ' . Format::duration($seconds);
    }

    private static function nonZeroCosts(array $user, array $planet, int $element, bool $incremental): array
    {
        return array_filter(ElementCost::cost($user, $planet, $element, $incremental), static fn (float $cost): bool => $cost != 0);
    }

    private static function label(string $resource): string
    {
        global $lang;

        return match ($resource) {
            'metal' => $lang['Metal'],
            'crystal' => $lang['Crystal'],
            'deuterium' => $lang['Deuterium'],
            default => $lang['Energy'],
        };
    }
}
