<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use PDO;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Http\Kernel;

/**
 * Planets and moons of a player, loaded once per request with one query
 * (planet rows joined with their ships and defenses, plus debris on the overview).
 * The current planet, the planet selector and the overview all read from it.
 */
final class PlayerPlanets
{
    /** @var array<int, array<int, array<int|string, mixed>>> user id => planet id => row */
    private static array $cache = [];

    /** Shared by the initial load and the reload after a concurrent queue update. */
    public static function columns(): string
    {
        return 'p.id, p.name, p.id_owner, p.galaxy, p.system, p.planet, p.planet_type, p.last_update, p.destroyed,
            p.image, p.diameter, p.field_current, p.field_max, p.temp_min, p.temp_max, p.last_jump_time,
            p.b_building, p.b_building_id, p.b_tech, p.b_tech_id, p.b_tech_discount, p.b_hangar, p.b_hangar_id,
            p.metal, p.crystal, p.deuterium, p.metal_max, p.crystal_max, p.deuterium_max, p.energy_max, p.energy_used,
            p.metal_perhour, p.crystal_perhour, p.deuterium_perhour, p.metal_rate, p.crystal_rate, p.deuterium_rate,
            p.produced_at, ' . PlanetUnits::PRODUCTION_PERCENTAGES . ', ' . PlanetUnits::assets();
    }

    /** @return array<int, array<int|string, mixed>> planet id => row, ordered by id */
    public static function all(int $userId): array
    {
        if (!isset(self::$cache[$userId])) {
            $debris = Kernel::routeName() === 'overview';
            $statement = Database::query(
                'SELECT ' . self::columns() . ($debris ? ', g.metal AS metal_debris, g.crystal AS crystal_debris' : '')
                . ' FROM ' . PlanetUnits::JOIN
                . ($debris ? ' LEFT JOIN {{table}}galaxy AS g ON g.id_planet = p.id AND g.universe_id = p.universe_id' : '')
                . ' WHERE p.universe_id = {{universe}} AND p.id_owner = ?
                 ORDER BY p.id',
                '', [$userId]
            );
            self::$cache[$userId] = [];
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                self::$cache[$userId][(int) $row['id']] = $row;
            }
        }
        return self::$cache[$userId];
    }

    public static function find(int $userId, int $planetId): ?array
    {
        return self::all($userId)[$planetId] ?? null;
    }

    /** Moon orbiting the given planet, if the player owns one. */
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

    /** Replace the cached copy of a planet (after it was modified in memory and saved). */
    public static function remember(array $planet): void
    {
        $userId = (int) $planet['id_owner'];
        if (isset(self::$cache[$userId][(int) $planet['id']])) {
            self::$cache[$userId][(int) $planet['id']] = $planet;
        }
    }

    /** Drop the cache after planets were created, deleted or renamed. */
    public static function forget(int $userId): void
    {
        unset(self::$cache[$userId]);
    }
}
