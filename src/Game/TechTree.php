<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

/** Requirements between elements (buildings, research, ships, defenses, officers). */
final class TechTree
{
    public const OFFICER_LOCKED = 0;
    public const OFFICER_AVAILABLE = 1;
    public const OFFICER_MAXED = -1;

    /** Lowest authlevel allowed to build each restricted element (the supernova: administrators). */
    public const array MIN_AUTHLEVEL = [Element::ID_SHIP_SUPERNOVA => 3];

    /** Whether the player's authlevel lets him build $element. */
    public static function isAllowed(array $user, int $element): bool
    {
        return (int) ($user['authlevel'] ?? 0) >= (self::MIN_AUTHLEVEL[$element] ?? 0);
    }

    /** Whether every requirement of $element is met by the player's research or the planet's buildings. */
    public static function isAvailable(array $user, array $planet, int $element): bool
    {
        if (!self::isAllowed($user, $element)) {
            return false;
        }
        foreach (GameData::requirements()[$element] ?? [] as $required => $level) {
            if (self::reachedLevel($user, $planet, (int) $required) < $level) {
                return false;
            }
        }
        return true;
    }

    /** Highest level of $element owned by the player or the planet. */
    public static function reachedLevel(array $user, array $planet, int $element): int
    {
        $column = GameData::column($element);
        if ($column === null) {
            return 0;
        }
        return max((int) ($user[$column] ?? 0), (int) ($planet[$column] ?? 0));
    }

    /** One of the OFFICER_* constants. */
    public static function officerStatus(array $user, int $officer): int
    {
        foreach (GameData::requirements()[$officer] ?? [] as $required => $level) {
            if ((int) ($user[GameData::column((int) $required)] ?? 0) < $level) {
                return self::OFFICER_LOCKED;
            }
        }
        $current = (int) ($user[GameData::column($officer)] ?? 0);
        return $current < (int) (GameData::prices()[$officer]['max'] ?? 0) ? self::OFFICER_AVAILABLE : self::OFFICER_MAXED;
    }
}
