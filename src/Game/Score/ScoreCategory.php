<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Score;

use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

/**
 * Ranking category of an element; the value is the column prefix in the statpoints table.
 */
enum ScoreCategory: string
{
    case Research = 'tech';
    case Buildings = 'build';
    case Defense = 'defs';
    case Fleet = 'fleet';

    /** Category of a building, research, ship or defense; null for anything that scores nothing (officers...). */
    public static function of(int $element): ?self
    {
        static $categories = null;
        if ($categories === null) {
            $categories = [];
            foreach ([Element::TYPE_BUILDING => self::Buildings, Element::TYPE_RESEARCH => self::Research,
                Element::TYPE_SHIP => self::Fleet, Element::TYPE_DEFENSE => self::Defense] as $type => $category) {
                foreach (GameData::elementsOfType($type) as $id) {
                    $categories[$id] ??= $category;
                }
            }
        }
        return $categories[$element] ?? null;
    }

    /** Whether the element is counted by level (buildings, research) rather than by unit. */
    public function isLeveled(): bool
    {
        return $this === self::Research || $this === self::Buildings;
    }
}
