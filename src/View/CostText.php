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

        $costs = [];
        foreach (self::nonZeroCosts($user, $planet, $element, $incremental) as $resource => $cost) {
            $available = (float) ($planet[$resource] ?? 0);
            $costs[] = [
                'resource' => $resource, 'cost' => $cost,
                'label' => self::label($resource),
                'amount' => Format::number($cost),
                'missing' => $cost > $available ? Format::number($cost - $available) : false,
            ];
        }
        return Template::render('cost_price', [
            'Requires' => $lang['Requires'],
            'costs' => $costs,
            'savings' => self::savings($user, $planet, $element, $incremental),
        ]);
    }

    /**
     * During a sale, what the player saves on the element: "Savings: Metal: 30 Crystal: 7".
     * Empty when the element is not on sale.
     */
    public static function savings(array $user, array $planet, int $element, bool $incremental = true): string
    {
        global $lang;

        if (Sales::discount($element) <= 0) {
            return '';
        }
        $value = ElementCost::cost($user, $planet, $element, $incremental);
        $saved = [];
        foreach (self::nonZeroCosts($user, $planet, $element, $incremental) as $resource => $cost) {
            $amount = (float) ($value[$resource] ?? 0) - $cost;
            if ($amount > 0) {
                $saved[] = ['label' => self::label($resource), 'amount' => Format::number($amount)];
            }
        }
        return $saved === [] ? '' : Template::render('cost_savings', ['sale_savings' => $lang['sale_savings'], 'saved' => $saved]);
    }

    /**
     * Resources left on the planet after paying for the element.
     */
    public static function remaining(array $user, array $planet, int $element, bool $incremental = true): string
    {
        global $lang;

        $rests = [];
        foreach (self::nonZeroCosts($user, $planet, $element, $incremental) as $resource => $cost) {
            $rest = (float) ($planet[$resource] ?? 0) - $cost;
            $rests[] = [
                'resource' => $resource, 'cost' => $cost,
                'label' => self::label($resource),
                'color' => $rest < 0 ? 'rgb(127, 95, 96)' : 'rgb(95, 127, 108)',
                'amount' => Format::number($rest),
            ];
        }
        return Template::render('cost_remaining', ['Rest_ress' => $lang['Rest_ress'], 'rests' => $rests]);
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
        $rate = (float) ($game_config['energy_multiplier'] ?? 1) * (1 + (int) ($user['rpg_engineer'] ?? 0) * 0.05);
        $at = static fn (int $lvl): float => $lvl > 0
            ? floor($formula($lvl, 10, (float) ($planet['temp_max'] ?? 0), (int) ($user['energy_tech'] ?? 0)) * $rate)
            : 0.0;
        $next = $at($level + 1);
        if ($next == 0.0) {
            return '';
        }
        $delta = abs($next - $at($level));
        if ($next < 0) {
            $free = (float) ($planet['energy_max'] ?? 0) + (float) ($planet['energy_used'] ?? 0);
            return Template::render('cost_energy', [
                'label' => $lang['EnergyNeeded'],
                'color' => $delta > $free ? 'red' : 'lime',
                'amount' => Format::number(-$next),
                'delta' => Format::number($delta),
            ]);
        }
        return Template::render('cost_energy', [
            'label' => $lang['EnergyProduced'],
            'color' => 'lime',
            'amount' => Format::number($next),
            'delta' => Format::number($delta),
        ]);
    }

    /** "Construction time: ..." line shown under a building, research, ship or defense. */
    public static function buildTime(int|float $seconds): string
    {
        global $lang;

        return Template::render('build_time', ['ConstructionTime' => $lang['ConstructionTime'], 'duration' => Format::duration($seconds)]);
    }

    /** @return array<string, float> */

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
