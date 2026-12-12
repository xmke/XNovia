<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Game\TechTree;
use Xmke\Xnova\Game\Planet\PlanetFactory;

/**
 * Creates players with random planets, buildings, research, fleets and defenses
 * (for testing and populating a universe). Every level respects the tech tree.
 */
final class RandomPlayerGenerator
{
    public const MAX_PER_RUN = 2000;

    /** Generated accounts use this e-mail domain, which never receives mail (RFC 2606). */
    public const EMAIL_DOMAIN = 'generated.invalid';

    /** Building levels reached at progress 1. */
    private const BUILDING_LEVELS = [
        Element::ID_BUILDING_METAL_MINE => 35,
        Element::ID_BUILDING_CRYSTAL_MINE => 32,
        Element::ID_BUILDING_DEUTERIUM_SYNTHESIZER => 30,
        Element::ID_BUILDING_SOLAR_PLANT => 30,
        Element::ID_BUILDING_FUSION_REACTOR => 18,
        Element::ID_BUILDING_ROBOTIC_FACTORY => 12,
        Element::ID_BUILDING_NANITE_FACTORY => 7,
        Element::ID_BUILDING_SHIPYARD => 14,
        Element::ID_BUILDING_METAL_STORAGE => 12,
        Element::ID_BUILDING_CRYSTAL_STORAGE => 12,
        Element::ID_BUILDING_DEUTERIUM_TANK => 11,
        Element::ID_BUILDING_RESEARCH_LAB => 14,
        Element::ID_BUILDING_TERRAFORMER => 6,
        Element::ID_BUILDING_ALLIANCE_DEPOT => 4,
        Element::ID_BUILDING_MISSILE_SILO => 8,
    ];

    /** Research levels reached at progress 1. */
    private const RESEARCH_LEVELS = [
        Element::ID_RESEARCH_ESPIONAGE_TECHNOLOGY => 16,
        Element::ID_RESEARCH_COMPUTER_TECHNOLOGY => 16,
        Element::ID_RESEARCH_WEAPON_TECHNOLOGY => 18,
        Element::ID_RESEARCH_SHIELDING_TECHNOLOGY => 16,
        Element::ID_RESEARCH_ARMOUR_TECHNOLOGY => 18,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 16,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 10,
        Element::ID_RESEARCH_COMBUSTION_DRIVE => 18,
        Element::ID_RESEARCH_IMPULSE_DRIVE => 16,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE => 12,
        Element::ID_RESEARCH_LASER_TECHNOLOGY => 14,
        Element::ID_RESEARCH_ION_TECHNOLOGY => 10,
        Element::ID_RESEARCH_PLASMA_TECHNOLOGY => 10,
        Element::ID_RESEARCH_INTERGALACTIC_RESEARCH_NETWORK => 8,
        Element::ID_RESEARCH_EXPEDITION_TECHNOLOGY => 10,
        Element::ID_RESEARCH_GRAVITON_TECHNOLOGY => 1,
    ];

    /** Unit counts on one planet at progress 1. */
    private const UNIT_COUNTS = [
        Element::ID_SHIP_LIGHT_TRANSPORT => 3000,
        Element::ID_SHIP_LARGE_TRANSPORT => 2000,
        Element::ID_SHIP_LIGHT_FIGHTER => 10000,
        Element::ID_SHIP_HEAVY_FIGHTER => 3000,
        Element::ID_SHIP_CRUISER => 2000,
        Element::ID_SHIP_BATTLESHIP => 1500,
        Element::ID_SHIP_COLONY_SHIP => 2,
        Element::ID_SHIP_RECYCLER => 1000,
        Element::ID_SHIP_SPY_DRONE => 500,
        Element::ID_SHIP_BOMBER => 300,
        Element::ID_SHIP_SOLAR_SATELLITE => 200,
        Element::ID_SHIP_DESTROYER => 300,
        Element::ID_SHIP_DEATH_STAR => 5,
        Element::ID_SHIP_BATTLECRUISER => 800,
        Element::ID_DEFENSE_ROCKET_LAUNCHER => 5000,
        Element::ID_DEFENSE_LIGHT_LASER => 3000,
        Element::ID_DEFENSE_HEAVY_LASER => 800,
        Element::ID_DEFENSE_GAUSS_CANNON => 200,
        Element::ID_DEFENSE_ION_CANNON => 300,
        Element::ID_DEFENSE_PLASMA_TURRET => 50,
        Element::ID_DEFENSE_SMALL_SHIELD_DOME => 1,
        Element::ID_DEFENSE_LARGE_SHIELD_DOME => 1,
        Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE => 20,
        Element::ID_SPECIAL_INTERPLANETARY_MISSILE => 10,
    ];

    /** Progress below which an element is never built (its prerequisites are too deep). */
    private const UNLOCKED_AT = [
        Element::ID_BUILDING_FUSION_REACTOR => 0.25,
        Element::ID_BUILDING_NANITE_FACTORY => 0.5,
        Element::ID_BUILDING_TERRAFORMER => 0.55,
        Element::ID_BUILDING_ALLIANCE_DEPOT => 0.3,
        Element::ID_BUILDING_MISSILE_SILO => 0.3,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 0.3,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE => 0.35,
        Element::ID_RESEARCH_ION_TECHNOLOGY => 0.3,
        Element::ID_RESEARCH_PLASMA_TECHNOLOGY => 0.45,
        Element::ID_RESEARCH_INTERGALACTIC_RESEARCH_NETWORK => 0.55,
        Element::ID_RESEARCH_EXPEDITION_TECHNOLOGY => 0.25,
        Element::ID_RESEARCH_GRAVITON_TECHNOLOGY => 0.9,
    ];

    private const RESOURCES_AT_FULL_PROGRESS = 10_000_000;
    private const MOON_CHANCE_AT_FULL_PROGRESS = 0.4;
    /** Positions where a home planet may be placed (as for the players who register). */
    private const HOME_POSITIONS = [4, 12];

    /** Password hash shared by the generated accounts: nobody knows the password, so they cannot sign in. */
    private ?string $passwordHash = null;

    /**
     * Free positions of the universe, shuffled, read once per run: home positions (4 to 12) and
     * the others. A planet takes the next one, so the universe fills up to its last slot.
     * @var array{home: list<array{int, int, int}>, other: list<array{int, int, int}>}|null
     */
    private ?array $free = null;

    /**
     * Free planet positions of the current universe: all of them, and those where a home planet
     * may be placed.
     * @return array{total: int, home: int}
     */
    public static function freeSlots(): array
    {
        [$galaxies, $systems, $positions] = [(int) MAX_GALAXY_IN_WORLD, (int) MAX_SYSTEM_IN_GALAXY, (int) MAX_PLANET_IN_SYSTEM];
        $row = Database::fetch(
            'SELECT COUNT(*) AS total, COALESCE(SUM(planet BETWEEN ? AND ?), 0) AS home FROM (
                SELECT DISTINCT `galaxy`, `system`, `planet` FROM {{table}}
                WHERE universe_id = {{universe}} AND `galaxy` BETWEEN 1 AND ? AND `system` BETWEEN 1 AND ? AND `planet` BETWEEN 1 AND ?
             ) AS used',
            'planets', [self::HOME_POSITIONS[0], self::HOME_POSITIONS[1], $galaxies, $systems, $positions]
        ) ?? ['total' => 0, 'home' => 0];
        $homePositions = max(0, min($positions, self::HOME_POSITIONS[1]) - self::HOME_POSITIONS[0] + 1);
        return [
            'total' => max(0, $galaxies * $systems * $positions - (int) $row['total']),
            'home' => max(0, $galaxies * $systems * $homePositions - (int) $row['home']),
        ];
    }

    /**
     * Creates players until the universe has no free home position left, or until $seconds have
     * passed (the page continues in another request).
     * @return array{created: int, full: bool}
     */
    public function fill(PlayerProfile $profile, float $seconds): array
    {
        $result = $this->run(null, $profile, microtime(true) + $seconds);
        return ['created' => $result['created'], 'full' => $result['full'] || self::freeSlots()['home'] === 0];
    }


    /**
     * @return int number of players created
     */
    public function generate(int $count, PlayerProfile $profile): int
    {
        return $this->run(max(0, min($count, self::MAX_PER_RUN)), $profile, null)['created'];
    }

    /**
     * Creates up to $count players (no limit when null), until $until (microtime) when given, or
     * until the universe has no free home position left.
     * @return array{created: int, full: bool}
     */
    private function run(?int $count, PlayerProfile $profile, ?float $until): array
    {
        $created = 0;
        $full = false;
        while (($count === null || $created < $count) && ($until === null || microtime(true) < $until)) {
            try {
                Database::transaction(fn (): bool => $this->createPlayer($profile->resolve()));
            } catch (UniverseFullException) {
                $full = true;
                break;
            }
            $created++;
        }
        // One write of the settings per run (each one empties the settings cache).
        if ($created > 0) {
            Database::query("UPDATE {{table}} SET `config_value` = `config_value` + ? WHERE universe_id = {{universe}} AND `config_name` = 'users_amount' LIMIT 1;", 'config', [$created]);
        }
        return ['created' => $created, 'full' => $full];
    }

    private function createPlayer(PlayerProfile $profile): bool
    {
        $progress = self::between(...$profile->progress());
        $activity = $profile->activity();
        $now = time();
        $registered = $now - random_int(...$activity['age']) * 86400 - random_int(0, 86399);
        $online = max($registered, $now - random_int(...$activity['idle']) * 86400 - random_int(0, 86399));

        $username = $this->uniqueUsername();
        // Every player belongs to an account (lobby), with a random address that never receives mail.
        $this->passwordHash ??= Authentication::hash(bin2hex(random_bytes(32)));
        Database::query(
            'INSERT INTO {{table}} (username, password, email, lang, register_time, last_login, last_ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
            'accounts',
            [$username, $this->passwordHash, self::randomEmail($username), \Xmke\Xnova\Common\Language::server(), $registered, $online, '127.0.0.1'],
        );
        $accountId = Database::lastInsertId();
        Database::query(
            'INSERT INTO {{table}} SET universe_id = {{universe}}, `account_id` = ?, `username` = ?, `lang` = ?, `user_lastip` = ?, `register_time` = ?, `onlinetime` = ?;',
            'users',
            [$accountId, $username, \Xmke\Xnova\Common\Language::server(), '127.0.0.1', $registered, $online],
        );
        $userId = Database::lastInsertId();

        $research = self::scaledLevels(self::RESEARCH_LEVELS, $progress);
        $planetCount = min(random_int(...$profile->planets()), (int) MAX_PLAYER_PLANETS);
        $planets = [];
        for ($i = 0; $i < $planetCount; $i++) {
            // Colonies trail behind the home planet.
            $planets[] = self::scaledLevels(self::BUILDING_LEVELS, $i === 0 ? $progress : $progress * self::between(0.5, 0.9));
        }
        self::satisfyRequirements($research, $planets);

        $user = ['id' => $userId] + self::toColumns($research);
        $home = null;
        foreach ($planets as $index => $buildings) {
            $planet = $this->createPlanet($userId, $index === 0, $user, $buildings, $progress);
            if ($planet === null) {
                if ($index === 0) {
                    throw new UniverseFullException('No free planet slot left in the universe.');
                }
                break;
            }
            $home ??= $planet;
        }

        $this->updateColumns('users_tech', 'uid', $userId, self::toColumns($research));
        Database::query(
            'UPDATE {{table}} SET `id_planet` = ?, `current_planet` = ?, `galaxy` = ?, `system` = ?, `planet` = ? WHERE universe_id = {{universe}} AND `id` = ? LIMIT 1;',
            'users',
            [$home['id'], $home['id'], $home['galaxy'], $home['system'], $home['planet'], $userId],
        );
        Scoreboard::recalculatePlayer((int) $userId);
        return true;
    }

    /**
     * @param array<int, int> $buildings
     * @return array{id: int, galaxy: int, system: int, planet: int}|null
     */
    private function createPlanet(int $userId, bool $homeWorld, array $user, array $buildings, float $progress): ?array
    {
        do {
            $slot = $this->nextFreeSlot($homeWorld);
            if ($slot === null) {
                return null;
            }
            [$galaxy, $system, $position] = $slot;
            // Taken meanwhile (a player registered): the next free slot.
        } while (!PlanetFactory::createPlanet($galaxy, $system, $position, $userId, RandomName::planet(), $homeWorld));

        $row = Database::fetch(
            'SELECT `id`, `field_max` FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = 1 AND `id_owner` = ? LIMIT 1;',
            'planets',
            [$galaxy, $system, $position, $userId],
        );
        $columns = self::toColumns($buildings);
        $planet = $columns;
        foreach (self::UNIT_COUNTS as $unit => $max) {
            $amount = 0;
            if (TechTree::isAvailable($user, $planet, $unit)) {
                // Shield domes are unique: built or not.
                $amount = $max === 1 ? (int) (self::between(0, 1) < $progress * 1.5) : (int) floor($max * $progress ** 3 * self::between(0, 1));
            }
            // Shield domes are ENUM('0', '1') columns: bind the label, not the index.
            $columns[(string) GameData::column($unit)] = $max === 1 ? (string) $amount : $amount;
        }
        $usedFields = array_sum($buildings);
        $resources = self::RESOURCES_AT_FULL_PROGRESS * $progress ** 2;
        $columns += [
            'field_current' => $usedFields,
            'field_max' => max((int) $row['field_max'], $usedFields),
            'metal' => round(500 + $resources * self::between(0.2, 1)),
            'crystal' => round(500 + $resources * self::between(0.1, 0.6)),
            'deuterium' => round($resources * self::between(0.05, 0.4)),
        ];
        $this->updateColumns('planets', 'id', (int) $row['id'], $columns);

        if (self::between(0, 1) < self::MOON_CHANCE_AT_FULL_PROGRESS * $progress ** 2) {
            PlanetFactory::createMoon($galaxy, $system, $position, $userId, time(), '', random_int(1, 20));
        }
        return ['id' => (int) $row['id'], 'galaxy' => $galaxy, 'system' => $system, 'planet' => $position];
    }

    /**
     * Next free position, at random: a home position for a home planet, any position for a colony.
     * @return array{int, int, int}|null galaxy, system, position
     */
    private function nextFreeSlot(bool $homeWorld): ?array
    {
        if ($this->free === null) {
            $used = [];
            foreach (Database::fetchAll('SELECT DISTINCT `galaxy`, `system`, `planet` FROM {{table}} WHERE universe_id = {{universe}}', 'planets') as $row) {
                $used[$row['galaxy'] . ':' . $row['system'] . ':' . $row['planet']] = true;
            }
            $this->free = ['home' => [], 'other' => []];
            for ($galaxy = 1; $galaxy <= (int) MAX_GALAXY_IN_WORLD; $galaxy++) {
                for ($system = 1; $system <= (int) MAX_SYSTEM_IN_GALAXY; $system++) {
                    for ($position = 1; $position <= (int) MAX_PLANET_IN_SYSTEM; $position++) {
                        if (!isset($used[$galaxy . ':' . $system . ':' . $position])) {
                            $home = $position >= self::HOME_POSITIONS[0] && $position <= self::HOME_POSITIONS[1];
                            $this->free[$home ? 'home' : 'other'][] = [$galaxy, $system, $position];
                        }
                    }
                }
            }
            shuffle($this->free['home']);
            shuffle($this->free['other']);
        }
        $homes = count($this->free['home']);
        $others = count($this->free['other']);
        if ($homeWorld) {
            return array_pop($this->free['home']);
        }
        if ($homes + $others === 0) {
            return null;
        }
        // A colony anywhere: each free slot equally likely.
        return array_pop($this->free[random_int(1, $homes + $others) <= $homes ? 'home' : 'other']);
    }

    /**
     * Raise prerequisites until every research and building level is reachable.
     * Research requirements on the laboratory are met on the home planet.
     *
     * @param array<int, int> $research
     * @param list<array<int, int>> $planets
     */
    private static function satisfyRequirements(array &$research, array &$planets): void
    {
        $requirements = GameData::requirements();
        do {
            $changed = false;
            foreach ($research as $tech => $level) {
                if ($level > 0) {
                    $changed = self::raise($requirements[$tech] ?? [], $research, $planets[0]) || $changed;
                }
            }
            foreach ($planets as &$buildings) {
                foreach ($buildings as $building => $level) {
                    if ($level > 0) {
                        $changed = self::raise($requirements[$building] ?? [], $research, $buildings) || $changed;
                    }
                }
            }
            unset($buildings);
        } while ($changed);
    }

    /**
     * @param array<int, int> $needed
     * @param array<int, int> $research
     * @param array<int, int> $buildings
     */
    private static function raise(array $needed, array &$research, array &$buildings): bool
    {
        $changed = false;
        foreach ($needed as $element => $level) {
            $target = &$research;
            if (!GameData::isOfType((int) $element, Element::TYPE_RESEARCH)) {
                $target = &$buildings;
            }
            if (($target[$element] ?? 0) < $level) {
                $target[$element] = $level;
                $changed = true;
            }
            unset($target);
        }
        return $changed;
    }

    /**
     * @param array<int, int> $maximums element => level at progress 1
     * @return array<int, int>
     */
    private static function scaledLevels(array $maximums, float $progress): array
    {
        $levels = [];
        foreach ($maximums as $element => $max) {
            $unlockedAt = self::UNLOCKED_AT[$element] ?? 0.0;
            $share = $progress <= $unlockedAt ? 0.0 : ($progress - $unlockedAt) / (1 - $unlockedAt);
            $levels[$element] = max(0, (int) round($max * $share * self::between(0.6, 1.15)));
        }
        return $levels;
    }

    /**
     * @param array<int, int> $levels element => level
     * @return array<string, int> column => level
     */
    private static function toColumns(array $levels): array
    {
        $columns = [];
        foreach ($levels as $element => $level) {
            $columns[(string) GameData::column($element)] = $level;
        }
        return $columns;
    }

    /** @param array<string, int|float|string> $columns */
    private function updateColumns(string $table, string $key, int $id, array $columns): void
    {
        $assignments = implode(', ', array_map(static fn (string $column): string => Database::identifier($column) . ' = ?', array_keys($columns)));
        if ($table === 'planets') {
            // Buildings and resources of the planet, its ships and defenses: one statement.
            Database::query(
                'UPDATE ' . \Xmke\Xnova\Game\Planet\PlanetUnits::updateTarget(array_keys($columns)) . " SET {$assignments}, " . \Xmke\Xnova\Game\Planet\ResourceUpdate::INVALIDATE . " WHERE p.universe_id = {{universe}} AND p.id = ?",
                '', [...array_values($columns), $id]
            );
            return;
        }
        Database::query("UPDATE {{table}} SET {$assignments} WHERE universe_id = {{universe}} AND " . Database::identifier($key) . ' = ? LIMIT 1;', $table, [...array_values($columns), $id]);
    }

    private function uniqueUsername(): string
    {
        do {
            $name = RandomName::player();
        } while (
            Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND `username` = ? LIMIT 1;', 'users', [$name]) !== null
            // Account names are unique across the universes.
            || Database::fetchColumn('SELECT 1 FROM {{table}} WHERE `username` = ? LIMIT 1;', 'accounts', [$name]) !== null
        );
        return $name;
    }

    /** Random address, e.g. "kraevu.3f9a1c@generated.invalid" (64 characters at most, the column size). */
    public static function randomEmail(string $username): string
    {
        $local = substr((string) preg_replace('~[^a-z0-9]+~', '', strtolower($username)), 0, 30);
        return ($local === '' ? 'player' : $local) . '.' . bin2hex(random_bytes(4)) . '@' . self::EMAIL_DOMAIN;
    }

    private static function between(float $min, float $max): float
    {
        return $min + ($max - $min) * mt_rand() / mt_getrandmax();
    }
}
