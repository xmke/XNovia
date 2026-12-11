<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use PDO;
use Xmke\Xnova\Core\Database;

/**
 * Planets and moons of a player, loaded once per request with one query
 * (planet rows joined with their ships, defenses and galaxy slot for debris and moon data).
 * The current planet, the planet selector and the overview all read from it.
 */
final class PlayerPlanets
{
    /** @var array<int, array<int, array<int|string, mixed>>> user id => planet id => row */
    private static array $cache = [];

    /**
     * @return array<int, array<int|string, mixed>> planet id => row, ordered by id
     */
    public static function all(int $userId): array
    {
        if (!isset(self::$cache[$userId])) {
            $statement = Database::query(
                'SELECT p.*, ps.*, pd.*, g.metal AS metal_debris, g.crystal AS crystal_debris, g.id_moon, g.moon
                 FROM ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN . '
                 LEFT JOIN {{table}}galaxy AS g ON g.id_planet = p.id AND g.universe_id = {{universe}}
                 WHERE p.universe_id = {{universe}} AND p.id_owner = ?
                 ORDER BY p.id',
                '', [$userId]
            );
            self::$cache[$userId] = [];
            while ($row = $statement->fetch(PDO::FETCH_BOTH)) {
                self::$cache[$userId][(int) $row['id']] = $row;
            }
        }
        return self::$cache[$userId];
    }

    public static function find(int $userId, int $planetId): ?array
    {
        return self::all($userId)[$planetId] ?? null;
    }

    /**
     * Moon orbiting the given planet, if the player owns one.
     */
    public static function moonOf(array $planet): ?array
    {
        foreach (self::all((int) $planet['id_owner']) as $row) {
            if ((int) $row['planet_type'] === 3 && $row['galaxy'] == $planet['galaxy']
                && $row['system'] == $planet['system'] && $row['planet'] == $planet['planet']) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Planets and moons in the order chosen in the options
     * (planet_sort: 0 = id, 1 = name, 2 = coordinates; planet_sort_order: 1 = descending).
     *
     * @return list<array<int|string, mixed>>
     */
    public static function sorted(array $user): array
    {
        $planets = array_values(self::all((int) $user['id']));
        $sort = (int) ($user['planet_sort'] ?? 0);
        usort($planets, static fn (array $a, array $b): int => match ($sort) {
            1 => strcasecmp((string) $a['name'], (string) $b['name']) ?: $a['id'] <=> $b['id'],
            2 => [$a['galaxy'], $a['system'], $a['planet'], $a['planet_type']] <=> [$b['galaxy'], $b['system'], $b['planet'], $b['planet_type']],
            default => $a['id'] <=> $b['id'],
        });
        return (int) ($user['planet_sort_order'] ?? 0) === 1 ? array_reverse($planets) : $planets;
    }

    /**
     * Replace the cached copy of a planet (after it was modified in memory and saved).
     */
    public static function remember(array $planet): void
    {
        $userId = (int) $planet['id_owner'];
        if (isset(self::$cache[$userId][(int) $planet['id']])) {
            self::$cache[$userId][(int) $planet['id']] = $planet;
        }
    }

    /**
     * Drop the cache after planets were created, deleted or renamed.
     */
    public static function forget(int $userId): void
    {
        unset(self::$cache[$userId]);
    }
}
