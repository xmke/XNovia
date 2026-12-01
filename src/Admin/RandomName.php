<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

/**
 * Pronounceable random names for generated players and planets.
 */
final class RandomName
{
    private const ONSETS = ['b', 'br', 'c', 'd', 'dr', 'f', 'g', 'gr', 'h', 'j', 'k', 'kr', 'l', 'm', 'n', 'p', 'r', 's', 'st', 't', 'th', 'v', 'x', 'z'];
    private const VOWELS = ['a', 'e', 'i', 'o', 'u', 'ae', 'io', 'y'];
    private const CODAS = ['', '', 'n', 'r', 's', 'x', 'th', 'l', 'k'];
    private const PLANET_SUFFIXES = ['Prime', 'Minor', 'Major', 'Alpha', 'Beta', 'Gamma', 'Delta', 'II', 'III', 'IV', 'V', 'VII'];

    public static function player(): string
    {
        $name = ucfirst(self::word(random_int(2, 3)));
        return random_int(0, 2) === 0 ? $name . random_int(1, 999) : $name;
    }

    public static function planet(): string
    {
        $name = ucfirst(self::word(random_int(2, 3)));
        return random_int(0, 1) === 0 ? $name : $name . ' ' . self::PLANET_SUFFIXES[array_rand(self::PLANET_SUFFIXES)];
    }

    private static function word(int $syllables): string
    {
        $word = '';
        for ($i = 0; $i < $syllables; $i++) {
            $word .= self::pick(self::ONSETS) . self::pick(self::VOWELS);
        }
        return $word . self::pick(self::CODAS);
    }

    /** @param list<string> $choices */
    private static function pick(array $choices): string
    {
        return $choices[array_rand($choices)];
    }
}
