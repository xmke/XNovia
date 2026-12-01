<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

/**
 * Reach, in solar systems, of interplanetary missiles and of the sensor phalanx.
 */
final class Range
{
    public static function missile(array $user): int
    {
        return max(0, (int) ($user[GameData::column(Element::ID_RESEARCH_IMPULSE_DRIVE)] ?? 0) * 5 - 1);
    }

    /**
     * Sum of (2 * level - 1) for every level from 2: level² - 1.
     */
    public static function phalanx(int $phalanxLevel): int
    {
        return $phalanxLevel > 1 ? $phalanxLevel ** 2 - 1 : 0;
    }
}
