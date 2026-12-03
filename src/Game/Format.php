<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

/**
 * Number and duration formatting used across the game pages.
 */
final class Format
{
    public static function number(int|float|string|null $value, bool $floor = true): string
    {
        $number = (float) $value;
        return number_format($floor ? floor($number) : $number, 0, ',', '.');
    }

    /**
     * "1d 02h 03m 04s" style duration.
     */
    public static function duration(int|float|string $seconds): string
    {
        $seconds = max(0, (int) $seconds);
        $days = intdiv($seconds, 86400);
        $text = $days > 0 ? $days . 'd ' : '';
        return $text . sprintf('%02dh %02dm %02ds', intdiv($seconds, 3600) % 24, intdiv($seconds, 60) % 60, $seconds % 60);
    }

    /**
     * Minutes part of a duration ("12min "), empty under one minute.
     */
    public static function minutes(int|float|string $seconds): string
    {
        $minutes = intdiv((int) $seconds, 60) % 60;
        return $minutes !== 0 ? $minutes . 'min ' : '';
    }

    /**
     * Green for positive values, red for negative ones; $label defaults to the value.
     */
    public static function signed(int|float|string $value, string $label = ''): string
    {
        $text = $label !== '' ? $label : (string) $value;
        if ($value > 0) {
            return self::green($text);
        }
        if ($value < 0) {
            return self::red($text);
        }
        return $text;
    }

    public static function red(string|int|float $text): string
    {
        return \Xmke\Xnova\View\Template::render('colored_text', ['color' => '#FF0000', 'text' => (string) $text]);
    }

    public static function green(string|int|float $text): string
    {
        return \Xmke\Xnova\View\Template::render('colored_text', ['color' => '#00FF00', 'text' => (string) $text]);
    }
}
