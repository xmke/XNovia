<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Html;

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
        $svg = '<svg class="adm-chart" viewBox="0 0 ' . $width . ' ' . $height . '" preserveAspectRatio="none" role="img" xmlns="http://www.w3.org/2000/svg">';
        $svg .= '<line x1="0" y1="' . $chartHeight . '" x2="' . $width . '" y2="' . $chartHeight . '" stroke="#415680"/>';
        $i = 0;
        $step = (int) ceil($count / 10);
        foreach ($values as $label => $value) {
            $h = $chartHeight * ((float) $value / $max);
            $x = $i * $slot + ($slot - $bar) / 2;
            $svg .= '<rect x="' . round($x, 1) . '" y="' . round($chartHeight - $h, 1) . '" width="' . round($bar, 1) . '" height="' . round($h, 1) . '" fill="' . $color . '" opacity="0.85">'
                . '<title>' . Html::escape((string) $label) . ' : ' . Format::number($value) . '</title></rect>';
            if ($i % $step === 0) {
                $svg .= '<text x="' . round($x + $bar / 2, 1) . '" y="' . ($height - 8) . '" fill="#8fa0c6" font-size="11" text-anchor="middle">' . Html::escape((string) $label) . '</text>';
            }
            $i++;
        }
        return $svg . '<text x="2" y="12" fill="#8fa0c6" font-size="11">' . Format::number($max) . '</text></svg>';
    }

    /**
     * Horizontal bars with their value, for a ranking or a split.
     *
     * @param array<string, float|int> $values label (HTML-safe) => value
     */
    public static function hbars(array $values, string $color = '#6f86b8'): string
    {
        $max = max(1, ...array_map('floatval', array_values($values) ?: [0]));
        $html = '<div class="adm-hbars">';
        foreach ($values as $label => $value) {
            $html .= '<div class="adm-hbar"><span class="adm-hbar-label">' . $label . '</span>'
                . '<span class="adm-hbar-track"><span class="adm-hbar-fill" style="width:' . round(100 * (float) $value / $max, 1) . '%;background:' . $color . '"></span></span>'
                . '<span class="adm-hbar-value">' . Format::number($value) . '</span></div>';
        }
        return $html . '</div>';
    }
}
