<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\View\Html;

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

    // Every number below is a setting of the universe (Game\Features, cmd_*).

    /** Commanders alive (idle, assigned or captured) per player. */
    public static function max(): int
    {
        return Features::int('cmd_max');
    }

    public static function maxLevel(): int
    {
        return Features::int('cmd_max_level');
    }

    /** Skill points per skill. */
    public static function maxPoints(): int
    {
        return Features::int('cmd_max_points');
    }

    /** Bonus per skill point, in percent (attack and speed added, fuel saved). */
    public static function bonusPerPoint(string $skill): int
    {
        return Features::int('cmd_bonus_' . $skill);
    }

    /** A captive not ransomed is freed after this time, in seconds (the captor gets nothing). */
    public static function captivity(): int
    {
        return Features::int('cmd_captivity_days') * 86400;
    }

    /**
     * Amounts of a cost setting (cmd_cost_*, cmd_ransom_*).
     * @return array{metal: int, crystal: int, deuterium: int}
     */
    private static function amounts(string $prefix): array
    {
        $amounts = [];
        foreach (self::RESOURCES as $resource) {
            $amounts[$resource] = Features::int($prefix . $resource);
        }
        return $amounts;
    }

    private const array FIRST_NAMES = ['Aldric', 'Bran', 'Cassia', 'Dara', 'Elio', 'Fenn', 'Galen', 'Hesper', 'Ilya', 'Juno',
        'Kael', 'Lyra', 'Mira', 'Nero', 'Orin', 'Pax', 'Quill', 'Rhea', 'Soren', 'Tamsin', 'Ulric', 'Vesna', 'Wren', 'Xan', 'Yara', 'Zed'];
    private const array LAST_NAMES = ['Ashdown', 'Blackwater', 'Corvane', 'Drex', 'Embers', 'Falk', 'Grimsby', 'Halloran', 'Ivers',
        'Kestrel', 'Lorne', 'Marrow', 'Nightingale', 'Orlov', 'Pryce', 'Quarry', 'Rook', 'Stormcrow', 'Thale', 'Varga', 'Wolfe'];

    public static function level(int $xp): int
    {
        return min(self::maxLevel(), (int) floor(sqrt(max(0, $xp) / Features::int('cmd_xp_level'))));
    }

    /** Experience needed to reach a level. */
    public static function xpFor(int $level): int
    {
        return Features::int('cmd_xp_level') * $level * $level;
    }

    public static function freePoints(array $commander): int
    {
        return max(0, self::level((int) $commander['xp']) - (int) $commander['attack'] - (int) $commander['speed'] - (int) $commander['fuel']);
    }

    /**
     * Cost of a new commander when the player already has $alive: the base cost, times the
     * growth for each commander alive.
     * @return array{metal: int, crystal: int, deuterium: int}
     */
    public static function recruitCost(int $alive): array
    {
        $factor = (Features::int('cmd_cost_growth') / 100) ** $alive;
        return array_map(static fn (int $amount): int => (int) min(PHP_INT_MAX >> 1, round($amount * $factor)), self::amounts('cmd_cost_'));
    }

    /**
     * Bonuses of a commander, as fractions (no commander: none).
     * @return array{attack: float, speed: float, fuel: float}
     */
    public static function bonus(?array $commander): array
    {
        $bonus = [];
        foreach (self::SKILLS as $skill) {
            $bonus[$skill] = $commander === null ? 0.0 : (int) $commander[$skill] * self::bonusPerPoint($skill) / 100;
        }
        return $bonus;
    }

    public static function randomName(): string
    {
        return self::FIRST_NAMES[array_rand(self::FIRST_NAMES)] . ' ' . self::LAST_NAMES[array_rand(self::LAST_NAMES)];
    }

    /**
     * Experience of a battle: 60 won, 40 drawn, 20 lost, plus 1 per 10,000 resources of enemy
     * units destroyed (200 at most); the defaults of the cmd_xp_* settings.
     */
    public static function experience(string $outcome, float $enemyLosses): int
    {
        $base = Features::int(['a' => 'cmd_xp_win', 'r' => 'cmd_xp_draw'][$outcome] ?? 'cmd_xp_loss');
        return $base + (int) min(Features::int('cmd_xp_bonus_max'), floor(max(0.0, $enemyLosses) / Features::int('cmd_xp_resources')));
    }

    /** @return array{metal: int, crystal: int, deuterium: int} */
    public static function ransom(array $commander): array
    {
        $factor = self::level((int) $commander['xp']) + 1;
        return array_map(static fn (int $amount): int => $amount * $factor, self::amounts('cmd_ransom_'));
    }

    /** Commanders whose fleet is gone are idle again; captives held too long are freed. */
    public static function refresh(int $userId): void
    {
        Database::query(
            "UPDATE {{table}}fleet_commanders AS c LEFT JOIN {{table}}fleets AS f ON f.fleet_id = c.fleet_id AND f.universe_id = c.universe_id
             SET c.status = 'idle', c.fleet_id = 0
             WHERE c.universe_id = {{universe}} AND c.user_id = ? AND c.status = 'assigned' AND f.fleet_id IS NULL",
            '', [$userId]
        );
        Database::query(
            "UPDATE {{table}} SET status = 'idle', captor_id = 0, captured_at = 0
             WHERE universe_id = {{universe}} AND user_id = ? AND status = 'captured' AND captured_at <= ?",
            'fleet_commanders', [$userId, time() - self::captivity()]
        );
    }

    /**
     * After a combat of the fleet he leads: experience, or death or capture when the whole fleet
     * is destroyed (half and half; captured by the enemy player, killed when there is none).
     * @param array<string, mixed> $fleet fleets row
     * @param array<int, int> $survivors ships of the fleet left after the combat
     * @return string|null what happened (gained, level, dead, captured), null without commander
     */
    public static function afterCombat(array $fleet, array $survivors, string $outcome, float $enemyLosses, int $enemyId, int $time): ?string
    {
        global $lang;
        $commander = Database::fetch(
            "SELECT id, user_id, name, xp FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ? AND status = 'assigned' LIMIT 1 FOR UPDATE",
            'fleet_commanders', [(int) $fleet['fleet_id']]
        );
        if ($commander === null) {
            return null;
        }
        Language::load('commanders');
        $id = (int) $commander['id'];
        $owner = (int) $commander['user_id'];
        $name = Html::escape($commander['name']);
        $place = "{$fleet['fleet_end_galaxy']}:{$fleet['fleet_end_system']}:{$fleet['fleet_end_planet']}";

        if (array_sum($survivors) > 0) {
            $xp = (int) $commander['xp'] + self::experience($outcome, $enemyLosses);
            Database::query(
                'UPDATE {{table}} SET xp = ?, battles = battles + 1 WHERE universe_id = {{universe}} AND id = ?',
                'fleet_commanders', [$xp, $id]
            );
            $level = self::level($xp);
            if ($level > self::level((int) $commander['xp'])) {
                Mailbox::send($owner, 0, $time, 3, $lang['cmd_academy'], $lang['cmd_level_subject'], Language::format($lang['cmd_level_message'], [
                    'commander' => $name,
                    'coordinates' => $place,
                    'level' => $level,
                ]));
                return 'level';
            }
            return 'gained';
        }

        if ($enemyId > 0 && mt_rand(1, 100) <= Features::int('cmd_capture_chance')) {
            Database::query(
                "UPDATE {{table}} SET status = 'captured', fleet_id = 0, captor_id = ?, captured_at = ?, battles = battles + 1 WHERE universe_id = {{universe}} AND id = ?",
                'fleet_commanders', [$enemyId, $time, $id]
            );
            $ownerName = Html::escape((string) Database::fetchColumn('SELECT username FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$owner]));
            Mailbox::send($owner, 0, $time, 3, $lang['cmd_academy'], $lang['cmd_captured_subject'], Language::format($lang['cmd_captured_message'], [
                'commander' => $name,
                'coordinates' => $place,
                'days' => Features::int('cmd_captivity_days'),
            ]));
            Mailbox::send($enemyId, 0, $time, 3, $lang['cmd_academy'], $lang['cmd_prisoner_subject'], Language::format($lang['cmd_prisoner_message'], [
                'commander' => $name,
                'owner' => $ownerName,
                'coordinates' => $place,
                'days' => Features::int('cmd_captivity_days'),
            ]));
            return 'captured';
        }
        Database::query(
            "UPDATE {{table}} SET status = 'dead', fleet_id = 0, battles = battles + 1 WHERE universe_id = {{universe}} AND id = ?",
            'fleet_commanders', [$id]
        );
        Mailbox::send($owner, 0, $time, 3, $lang['cmd_academy'], $lang['cmd_dead_subject'], Language::format($lang['cmd_dead_message'], [
            'commander' => $name,
            'coordinates' => $place,
        ]));
        return 'dead';
    }

    /**
     * Commanders the player holds prisoner, with the name of their owner.
     * @return list<array<string, mixed>>
     */
    public static function prisoners(int $captorId): array
    {
        return Database::fetchAll(
            "SELECT c.name, c.xp, c.captured_at, u.username AS owner_name FROM {{table}}fleet_commanders AS c
             JOIN {{table}}users AS u ON u.id = c.user_id AND u.universe_id = c.universe_id
             WHERE c.universe_id = {{universe}} AND c.captor_id = ? AND c.status = 'captured' AND c.captured_at > ?
             ORDER BY c.captured_at",
            '', [$captorId, time() - self::captivity()]
        );
    }

    /**
     * Pay the ransom of a captured commander: debited from the planet, delivered to the home
     * planet of the captor. '' or an error code: commander, funds.
     */
    public static function payRansom(int $userId, int $planetId, int $id, int $now): string
    {
        global $lang;
        return Database::transaction(static function () use ($userId, $planetId, $id, $now, &$lang): string {
            $commander = Database::fetch(
                "SELECT captor_id, name, xp
                     FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ? AND status = 'captured' AND captured_at > ? FOR UPDATE",
                'fleet_commanders', [$id, $userId, $now - self::captivity()]
            );
            if ($commander === null) {
                return 'commander';
            }
            $ransom = self::ransom($commander);
            if (!self::debit($userId, $planetId, $ransom)) {
                return 'funds';
            }
            $captor = (int) $commander['captor_id'];
            Database::query(
                'UPDATE {{table}}planets AS p JOIN {{table}}users AS u ON u.id_planet = p.id AND u.universe_id = p.universe_id
                 SET p.metal = p.metal + ?, p.crystal = p.crystal + ?, p.deuterium = p.deuterium + ?
                 WHERE p.universe_id = {{universe}} AND u.id = ?',
                '', [$ransom['metal'], $ransom['crystal'], $ransom['deuterium'], $captor]
            );
            Database::query(
                "UPDATE {{table}} SET status = 'idle', captor_id = 0, captured_at = 0 WHERE universe_id = {{universe}} AND id = ?",
                'fleet_commanders', [$id]
            );
            Language::load('commanders');
            Mailbox::send($captor, 0, $now, 3, $lang['cmd_academy'], $lang['cmd_ransom_subject'], Language::format($lang['cmd_ransom_message'], [
                'commander' => Html::escape($commander['name']),
                'metal' => Format::number($ransom['metal']),
                'crystal' => Format::number($ransom['crystal']),
                'deuterium' => Format::number($ransom['deuterium']),
            ]));
            return '';
        });
    }

    /**
     * The player's commanders alive, oldest first.
     * @return list<array<string, mixed>>
     */
    public static function all(int $userId): array
    {
        return Database::fetchAll(
            "SELECT id, name, status, xp, battles, attack, speed, fuel, fleet_id, captured_at
                 FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? AND status <> 'dead' ORDER BY id",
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
            "SELECT id, name, attack, speed, fuel FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ? AND status = 'idle'",
            'fleet_commanders', [$id, $userId]
        );
    }

    /** The commander leading a fleet, or null. */
    public static function forFleet(int $fleetId): ?array
    {
        return Database::fetch(
            "SELECT attack, speed, fuel FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ? AND status = 'assigned' LIMIT 1",
            'fleet_commanders', [$fleetId]
        );
    }

    /**
     * Commander of each of the player's fleets in flight, by fleet id.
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

    /** Recruit a commander, paid by the planet. '' or an error code: max, funds. */
    public static function recruit(int $userId, int $planetId, int $now): string
    {
        return Database::transaction(static function () use ($userId, $planetId, $now): string {
            Database::query('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id = ? FOR UPDATE', 'users', [$userId]);
            $alive = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? AND status <> 'dead'",
                'fleet_commanders', [$userId]
            );
            if ($alive >= self::max()) {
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
                "SELECT xp, attack, speed, fuel
                     FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ? AND status IN ('idle', 'assigned') FOR UPDATE",
                'fleet_commanders', [$id, $userId]
            );
            if ($commander === null) {
                return 'commander';
            }
            if (self::freePoints($commander) < 1 || (int) $commander[$skill] >= self::maxPoints()) {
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

    /** @param array<string, int> $cost */
    private static function debit(int $userId, int $planetId, array $cost): bool
    {
        return Database::query(
            'UPDATE {{table}} SET metal = metal - ?, crystal = crystal - ?, deuterium = deuterium - ?
             WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0 AND metal >= ? AND crystal >= ? AND deuterium >= ?',
            'planets', [$cost['metal'], $cost['crystal'], $cost['deuterium'], $planetId, $userId, $cost['metal'], $cost['crystal'], $cost['deuterium']]
        )->rowCount() === 1;
    }
}
