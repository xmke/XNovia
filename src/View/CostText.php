<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Game\ElementCost;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Sales;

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
        $discount = Sales::discount($element);
        if ($discount > 0) {
            $text .= '<b style="color:#ffd700;">' . sprintf($lang['sale_badge'], $discount) . '</b> ';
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

    /**
     * Energy line for a building whose output uses or makes energy, at the next level and against
     * the level already built: "Energy needed: 48 (+26)". Empty for buildings with no energy effect.
     */
    public static function energy(array $user, array $planet, int $element): string
    {
        global $lang, $resource, $ProdGrid, $game_config;

        $formula = $ProdGrid[$element]['formula']['energy'] ?? null;
        if ($formula === null) {
            return '';
        }
        $level = (int) ($planet[$resource[$element]] ?? 0);
        $rate = (float) ($game_config['resource_multiplier'] ?? 1) * (1 + (int) ($user['rpg_engineer'] ?? 0) * 0.05);
        $at = static fn (int $lvl): float => $lvl > 0
            ? floor($formula($lvl, 10, (float) ($planet['temp_max'] ?? 0)) * $rate)
            : 0.0;
        $next = $at($level + 1);
        if ($next == 0.0) {
            return '';
        }
        $delta = abs($next - $at($level));
        if ($next < 0) {
            $free = (float) ($planet['energy_max'] ?? 0) + (float) ($planet['energy_used'] ?? 0);
            $color = $delta > $free ? 'red' : 'lime';
            return '<br>' . $lang['EnergyNeeded'] . ': <b style="color:' . $color . ';">' . Format::number(-$next)
                . '</b> (+' . Format::number($delta) . ')';
        }
        return '<br>' . $lang['EnergyProduced'] . ': <b style="color:lime;">' . Format::number($next)
            . '</b> (+' . Format::number($delta) . ')';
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
        // What the player pays: the sale of the universe included.
        return array_filter(ElementCost::price($user, $planet, $element, $incremental), static fn (float $cost): bool => $cost != 0);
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
