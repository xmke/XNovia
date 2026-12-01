<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;

/**
 * Building fields of a planet: how many exist and how many the buildings use.
 */
final class PlanetFields
{
    /** Buildings that take one field per level. */
    private const COUNTED = [1, 2, 3, 4, 12, 14, 15, 21, 22, 23, 24, 31, 33, 34, 44, 41, 42, 43];

    /**
     * Usable fields of a planet, including the terraformer bonus.
     *
     * @param array<string, mixed> $planet planets table row
     */
    public static function max(array $planet): int
    {
        return (int) $planet['field_max'] + (int) ($planet[GameData::column(Element::ID_BUILDING_TERRAFORMER)] ?? 0) * 5;
    }

    /**
     * Recount the used fields and store the count when it changed.
     *
     * @param array<string, mixed>|null $planet planets table row, updated in place
     */
    public static function refresh(?array &$planet): void
    {
        if ($planet === null) {
            return;
        }
        $used = 0;
        foreach (self::COUNTED as $element) {
            $used += (int) ($planet[GameData::column($element)] ?? 0);
        }
        if ((!isset($planet['field_current']) || (int) $planet['field_current'] !== $used) && isset($planet['id'])) {
            $planet['field_current'] = $used;
            Database::query('UPDATE {{table}} SET field_current = ? WHERE universe_id = {{universe}} AND id = ?', 'planets', [$used, $planet['id']]);
        }
    }
}
