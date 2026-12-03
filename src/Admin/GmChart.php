<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Template;

/**
 * Small SVG charts drawn on the server for the statistics page (no script, no external
 * library: allowed by the Content-Security-Policy). Colours of the game skin.
 */
final class GmChart
{
    /**
     * Vertical bars, one per label; the value shows on hover (<title>) and above the highest bars.
     *
     * @param array<string, float|int> $values label => value
     */
    public static function bars(array $values, string $color = '#ffd700', int $height = 160): string
    {
        $count = max(1, count($values));
        $max = max(1, ...array_map('floatval', array_values($values) ?: [0]));
        $width = 700;
        $chartHeight = $height - 28;
        $slot = $width / $count;
        $bar = max(2, $slot * 0.7);
        $bars = [];
        $i = 0;
        $step = (int) ceil($count / 10);
        foreach ($values as $label => $value) {
            $h = $chartHeight * ((float) $value / $max);
            $x = $i * $slot + ($slot - $bar) / 2;
            $bars[] = [
                'x' => round($x, 1), 'y' => round($chartHeight - $h, 1), 'bar' => round($bar, 1), 'h' => round($h, 1),
                'label' => (string) $label, 'value' => Format::number($value),
                // Labels under one bar out of $step.
                'axis' => $i % $step === 0 ? round($x + $bar / 2, 1) : false,
            ];
            $i++;
        }
        return Template::render('adm_chart_bars', [
            'width' => $width, 'height' => $height, 'chart_height' => $chartHeight, 'text_y' => $height - 8,
            'color' => $color, 'bars' => $bars, 'max' => Format::number($max),
        ]);
    }

    /**
     * Horizontal bars with their value, for a ranking or a split.
     *
     * @param array<string, float|int> $values label (HTML-safe) => value
     */
    public static function hbars(array $values, string $color = '#6f86b8'): string
    {
        $max = max(1, ...array_map('floatval', array_values($values) ?: [0]));
        $bars = [];
        foreach ($values as $label => $value) {
            $bars[] = ['label' => (string) $label, 'width' => round(100 * (float) $value / $max, 1), 'value' => Format::number($value)];
        }
        return Template::render('adm_chart_hbars', ['bars' => $bars, 'color' => $color]);
    }
}
