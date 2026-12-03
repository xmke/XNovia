<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Core\Database;

/**
 * Fleet commanders: admirals recruited with resources and assigned to one fleet at a time.
 * Unlike the officers (bonuses for the whole account), a commander only helps the fleet he
 * leads: each level gives a skill point, spent on attack, speed or fuel.
 *
 * Statuses: idle, assigned (fleet_id), captured (captor_id, captured_at), dead. A commander
 * whose fleet is gone (back home, recalled and landed) is idle again (refresh()).
 */
final class FleetCommanders
{
    public const array RESOURCES = ['metal', 'crystal', 'deuterium'];
    public const array SKILLS = ['attack', 'speed', 'fuel'];
    /** Commanders alive (idle, assigned or captured) per player. */
    public const int MAX = 5;
    public const int MAX_LEVEL = 15;
    /** Skill points per skill. */
    public const int MAX_POINTS = 10;
    /** Bonus per skill point, in percent (attack and speed added, fuel saved). */
    public const int BONUS_PER_POINT = 3;
    /** Cost of the first commander; each commander alive doubles it. */
    public const array RECRUIT_COST = ['metal' => 20000, 'crystal' => 20000, 'deuterium' => 10000];

    private const array FIRST_NAMES = ['Aldric', 'Bran', 'Cassia', 'Dara', 'Elio', 'Fenn', 'Galen', 'Hesper', 'Ilya', 'Juno',
        'Kael', 'Lyra', 'Mira', 'Nero', 'Orin', 'Pax', 'Quill', 'Rhea', 'Soren', 'Tamsin', 'Ulric', 'Vesna', 'Wren', 'Xan', 'Yara', 'Zed'];
    private const array LAST_NAMES = ['Ashdown', 'Blackwater', 'Corvane', 'Drex', 'Embers', 'Falk', 'Grimsby', 'Halloran', 'Ivers',
        'Kestrel', 'Lorne', 'Marrow', 'Nightingale', 'Orlov', 'Pryce', 'Quarry', 'Rook', 'Stormcrow', 'Thale', 'Varga', 'Wolfe'];

    public static function level(int $xp): int
    {
        return min(self::MAX_LEVEL, (int) floor(sqrt(max(0, $xp) / 100)));
    }

    /** Experience needed to reach a level. */
    public static function xpFor(int $level): int
    {
        return 100 * $level * $level;
    }

    public static function freePoints(array $commander): int
    {
        return max(0, self::level((int) $commander['xp']) - (int) $commander['attack'] - (int) $commander['speed'] - (int) $commander['fuel']);
    }

    /**
     * @return array{metal: int, crystal: int, deuterium: int}
     */
    public static function recruitCost(int $alive): array
    {
        return array_map(static fn (int $amount): int => $amount * 2 ** $alive, self::RECRUIT_COST);
    }

    /**
     * Bonuses of a commander, as fractions (no commander: none).
     *
     * @return array{attack: float, speed: float, fuel: float}
     */
    public static function bonus(?array $commander): array
    {
        $bonus = [];
        foreach (self::SKILLS as $skill) {
            $bonus[$skill] = $commander === null ? 0.0 : (int) $commander[$skill] * self::BONUS_PER_POINT / 100;
        }
        return $bonus;
    }

    public static function randomName(): string
    {
        return self::FIRST_NAMES[array_rand(self::FIRST_NAMES)] . ' ' . self::LAST_NAMES[array_rand(self::LAST_NAMES)];
    }

    /** Commanders whose fleet is gone are idle again. */
    public static function refresh(int $userId): void
    {
        Database::query(
            "UPDATE {{table}}fleet_commanders AS c LEFT JOIN {{table}}fleets AS f ON f.fleet_id = c.fleet_id AND f.universe_id = c.universe_id
             SET c.status = 'idle', c.fleet_id = 0
             WHERE c.universe_id = {{universe}} AND c.user_id = ? AND c.status = 'assigned' AND f.fleet_id IS NULL",
            '', [$userId]
        );
    }

    /**
     * The player's commanders alive, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public static function all(int $userId): array
    {
        return Database::fetchAll(
            "SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? AND status <> 'dead' ORDER BY id",
            'fleet_commanders', [$userId]
        );
    }

    /** @return list<array<string, mixed>> */
    public static function idle(int $userId): array
    {
        return array_values(array_filter(self::all($userId), static fn (array $c): bool => $c['status'] === 'idle'));
    }

    /** An idle commander of the player, or null. */
    public static function findIdle(int $userId, int $id): ?array
    {
        return Database::fetch(
            "SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ? AND status = 'idle'",
            'fleet_commanders', [$id, $userId]
        );
    }

    /** The commander leading a fleet, or null. */
    public static function forFleet(int $fleetId): ?array
    {
        return Database::fetch(
            "SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ? AND status = 'assigned' LIMIT 1",
            'fleet_commanders', [$fleetId]
        );
    }

    /**
     * Commander of each of the player's fleets in flight, by fleet id.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function byFleet(int $userId): array
    {
        $commanders = [];
        foreach (self::all($userId) as $commander) {
            if ($commander['status'] === 'assigned') {
                $commanders[(int) $commander['fleet_id']] = $commander;
            }
        }
        return $commanders;
    }

    /**
     * Recruit a commander, paid by the planet. '' or an error code: max, funds.
     */
    public static function recruit(int $userId, int $planetId, int $now): string
    {
        return Database::transaction(static function () use ($userId, $planetId, $now): string {
            Database::query('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id = ? FOR UPDATE', 'users', [$userId]);
            $alive = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? AND status <> 'dead'",
                'fleet_commanders', [$userId]
            );
            if ($alive >= self::MAX) {
                return 'max';
            }
            if (!self::debit($userId, $planetId, self::recruitCost($alive))) {
                return 'funds';
            }
            Database::query(
                'INSERT INTO {{table}} (universe_id, user_id, name, created_at) VALUES ({{universe}}, ?, ?, ?)',
                'fleet_commanders', [$userId, self::randomName(), $now]
            );
            return '';
        });
    }

    /** Spend a skill point. '' or an error code: commander, points. */
    public static function train(int $userId, int $id, string $skill): string
    {
        if (!in_array($skill, self::SKILLS, true)) {
            return 'commander';
        }
        return Database::transaction(static function () use ($userId, $id, $skill): string {
            $commander = Database::fetch(
                "SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ? AND status IN ('idle', 'assigned') FOR UPDATE",
                'fleet_commanders', [$id, $userId]
            );
            if ($commander === null) {
                return 'commander';
            }
            if (self::freePoints($commander) < 1 || (int) $commander[$skill] >= self::MAX_POINTS) {
                return 'points';
            }
            $column = Database::identifier($skill);
            Database::query("UPDATE {{table}} SET {$column} = {$column} + 1 WHERE universe_id = {{universe}} AND id = ?", 'fleet_commanders', [$id]);
            return '';
        });
    }

    /** Dismiss an idle commander (frees a place). */
    public static function dismiss(int $userId, int $id): string
    {
        $deleted = Database::query(
            "DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ? AND status = 'idle'",
            'fleet_commanders', [$id, $userId]
        )->rowCount();
        return $deleted === 1 ? '' : 'commander';
    }

    /** Put an idle commander at the head of a fleet (inside the departure's transaction). */
    public static function assign(int $id, int $userId, int $fleetId): bool
    {
        return Database::query(
            "UPDATE {{table}} SET status = 'assigned', fleet_id = ? WHERE universe_id = {{universe}} AND id = ? AND user_id = ? AND status = 'idle'",
            'fleet_commanders', [$fleetId, $id, $userId]
        )->rowCount() === 1;
    }

    /**
     * @param array<string, int> $cost
     */
    private static function debit(int $userId, int $planetId, array $cost): bool
    {
        return Database::query(
            'UPDATE {{table}} SET metal = metal - ?, crystal = crystal - ?, deuterium = deuterium - ?
             WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0 AND metal >= ? AND crystal >= ? AND deuterium >= ?',
            'planets', [$cost['metal'], $cost['crystal'], $cost['deuterium'], $planetId, $userId, $cost['metal'], $cost['crystal'], $cost['deuterium']]
        )->rowCount() === 1;
    }
}
