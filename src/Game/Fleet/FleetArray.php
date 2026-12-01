<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

/**
 * The "id,count;id,count;" fleet composition string stored in the database.
 */
final class FleetArray
{
    /**
     * @param list<int> $knownShips valid ship ids
     * @return array<int, int> [shipId => count], unknown ships and non-positive counts dropped
     */
    public static function decode(?string $fleetArray, array $knownShips): array
    {
        $ships = [];
        foreach (explode(';', (string) $fleetArray) as $group) {
            [$ship, $amount] = array_pad(explode(',', $group, 2), 2, null);
            $shipId = filter_var($ship, FILTER_VALIDATE_INT);
            $count = filter_var($amount, FILTER_VALIDATE_INT);
            if ($shipId !== false && $count !== false && $count > 0 && in_array($shipId, $knownShips, true)) {
                $ships[$shipId] = ($ships[$shipId] ?? 0) + $count;
            }
        }
        return $ships;
    }

    /**
     * @param array<int, int|string> $ships [shipId => count]
     */
    /**
     * Ships of a stored fleet_array value.
     *
     * @return array<int, int> ship id => count
     */
    public static function ships(?string $fleetArray): array
    {
        return self::decode($fleetArray, GameData::elementsOfType(Element::TYPE_SHIP));
    }

    public static function encode(array $ships): string
    {
        $fleet = '';
        foreach ($ships as $shipId => $count) {
            if ($count > 0) {
                $fleet .= (int) $shipId . ',' . (int) $count . ';';
            }
        }
        return $fleet;
    }
}
