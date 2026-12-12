<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

/**
 * Units of a planet: the ships are in planets_ships and the defenses (missiles included) in
 * planets_defense, one row per planet keyed by planet_id (created by a trigger on planets,
 * deleted with the planet by their foreign key). The columns keep the names of $resource, so a
 * planet row read with JOIN holds them as before.
 *
 * Neither table has a universe_id: they are always reached through a planet id read with the
 * universe filter, or joined to planets (alias p), whose universe_id the statement filters.
 * Their column names appear in no other table: an unqualified column of a joined statement
 * (id, universe_id, metal, light_fighter...) is never ambiguous.
 */
final class PlanetUnits
{
    public const string SHIPS_TABLE = 'planets_ships';
    public const string DEFENSE_TABLE = 'planets_defense';

    public static function assets(): string
    {
        return GameData::selectColumns(Element::TYPE_BUILDING, Element::TYPE_SHIP, Element::TYPE_DEFENSE);
    }

    public const string PRODUCTION_PERCENTAGES = 'metal_mine_percent, crystal_mine_percent, deuterium_synthesizer_percent,
        solar_plant_percent, fusion_plant_percent, solar_satellite_percent';

    /** Planets (alias p) with their ships (ps) only. */
    public const string JOIN_SHIPS = '{{table}}planets AS p JOIN {{table}}planets_ships AS ps ON ps.planet_id = p.id';
    /** Planets (alias p) with their defenses (pd) only. */
    public const string JOIN_DEFENSE = '{{table}}planets AS p JOIN {{table}}planets_defense AS pd ON pd.planet_id = p.id';

    /** @var list<string> columns of planets_ships */
    public const array SHIPS = [
        'small_ship_cargo', 'big_ship_cargo', 'light_fighter', 'heavy_fighter', 'cruiser', 'battleship',
        'colony_ship', 'recycler', 'spy_probe', 'bomber', 'solar_satellite', 'destroyer', 'death_star',
        'battlecruiser', 'supernova',
    ];

    /** @var list<string> columns of planets_defense */
    public const array DEFENSES = [
        'missile_launcher', 'small_laser', 'big_laser', 'gauss_cannon', 'ion_cannon', 'plasma_cannon',
        'small_protection_shield', 'big_protection_shield', 'interceptor_missile', 'interplanetary_missile',
    ];

    /** Planets (alias p) with their ships (ps) and defenses (pd), for "FROM" with the table argument ''. */
    public const string JOIN = '{{table}}planets AS p'
        . ' JOIN {{table}}planets_ships AS ps ON ps.planet_id = p.id'
        . ' JOIN {{table}}planets_defense AS pd ON pd.planet_id = p.id';

    /**
     * Table reference of an UPDATE that sets these columns (table argument ''): planets (alias p)
     * joined only to the unit tables that hold one of them. Unqualified column names stay valid.
     * A multi-table UPDATE takes no LIMIT, and its row count adds the rows changed in each table.
     * @param iterable<string> $columns
     */
    public static function updateTarget(iterable $columns): string
    {
        $ships = false;
        $defense = false;
        foreach ($columns as $column) {
            $ships = $ships || in_array($column, self::SHIPS, true);
            $defense = $defense || in_array($column, self::DEFENSES, true);
        }
        return match (true) {
            $ships && $defense => self::JOIN,
            $ships => self::JOIN_SHIPS,
            $defense => self::JOIN_DEFENSE,
            default => '{{table}}planets AS p',
        };
    }

    public static function isUnit(string $column): bool
    {
        return in_array($column, self::SHIPS, true) || in_array($column, self::DEFENSES, true);
    }
}
