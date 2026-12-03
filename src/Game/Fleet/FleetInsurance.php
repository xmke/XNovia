<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Admin\CombatLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Mailbox;

/**
 * Fleet insurance: a premium paid at departure buys a policy on the fleet; when ships of the
 * fleet are destroyed in a combat, COVERAGE % of their cost goes back to the origin planet.
 *
 * The premium is a rate of the insured ships' cost: BASE_RATE, times the player's loss history
 * (×1 to ×3, ships lost in combat over the last 30 days against the fleet insured), times the
 * target's score against the player's (×0.5 to ×2, ×0.5 for a free position).
 */
final class FleetInsurance
{
    public const array RESOURCES = ['metal', 'crystal', 'deuterium'];
    /** Share of the destroyed ships' cost refunded, in percent. */
    public const int COVERAGE = 50;
    /** Rates in basis points (1/100 %). */
    public const int BASE_RATE = 500;
    public const int MIN_RATE = 100;
    public const int MAX_RATE = 3000;
    public const int HISTORY = 30 * 86400;

    /**
     * Cost of the ships, per resource.
     *
     * @param array<int, int> $ships
     * @return array{metal: int, crystal: int, deuterium: int}
     */
    public static function value(array $ships, ?array $prices = null): array
    {
        $prices ??= GameData::prices();
        $value = array_fill_keys(self::RESOURCES, 0);
        foreach ($ships as $ship => $count) {
            foreach (self::RESOURCES as $resource) {
                $value[$resource] += (int) ($prices[(int) $ship][$resource] ?? 0) * (int) $count;
            }
        }
        return $value;
    }

    /** ×1 without losses, up to ×3 when the losses dwarf the fleet insured. */
    public static function historyFactor(float $lost, float $insured): float
    {
        return $lost <= 0 ? 1.0 : 1 + 2 * $lost / ($lost + max(1.0, $insured));
    }

    /** ×0.5 for a free position or a much weaker target, up to ×2 for a much stronger one. */
    public static function targetFactor(float $ownPoints, ?float $targetPoints): float
    {
        if ($targetPoints === null) {
            return 0.5;
        }
        return max(0.5, min(2.0, sqrt(max(0.0, $targetPoints) / max(1.0, $ownPoints))));
    }

    public static function rate(float $history, float $target): int
    {
        return (int) max(self::MIN_RATE, min(self::MAX_RATE, round(self::BASE_RATE * $history * $target)));
    }

    /**
     * @param array<string, int> $value
     * @return array{metal: int, crystal: int, deuterium: int}
     */
    public static function premium(array $value, int $rate): array
    {
        $premium = [];
        foreach (self::RESOURCES as $resource) {
            $premium[$resource] = (int) ceil(($value[$resource] ?? 0) * $rate / 10000);
        }
        return $premium;
    }

    /**
     * @param array<string, int> $value cost of the ships destroyed
     * @return array{metal: int, crystal: int, deuterium: int}
     */
    public static function payout(array $value): array
    {
        $payout = [];
        foreach (self::RESOURCES as $resource) {
            $payout[$resource] = intdiv((int) ($value[$resource] ?? 0) * self::COVERAGE, 100);
        }
        return $payout;
    }

    public static function formatRate(int $rate): string
    {
        return number_format($rate / 100, 2, ',', '') . ' %';
    }

    /** Cost (all resources) of the ships the player lost in combat, attacking or defending. */
    public static function recentLosses(int $userId, int $now): float
    {
        $rows = Database::fetchAll(
            'SELECT attacker_id, attacker_lost, defender_lost FROM {{table}}
             WHERE universe_id = {{universe}} AND fought_at >= ? AND (attacker_id = ? OR defender_id = ?)
             ORDER BY fought_at DESC LIMIT 500',
            'combat_log', [$now - self::HISTORY, $userId, $userId]
        );
        $lost = 0.0;
        foreach ($rows as $row) {
            $ships = json_decode((string) $row[(int) $row['attacker_id'] === $userId ? 'attacker_lost' : 'defender_lost'], true);
            if (is_array($ships)) {
                $lost += array_sum(self::value($ships));
            }
        }
        return $lost;
    }

    /**
     * Premium of a fleet sent to a position owned by $targetOwner (0: free position).
     *
     * @param array<int, int> $ships
     * @return array{rate: int, value: array<string, int>, premium: array<string, int>, history: float, target: float}
     */
    public static function quote(int $userId, array $ships, int $targetOwner, int $now): array
    {
        $value = self::value($ships);
        $owners = $targetOwner > 0 && $targetOwner !== $userId ? [$userId, $targetOwner] : [$userId];
        $points = Database::query(
            'SELECT id_owner, total_points FROM {{table}} WHERE universe_id = {{universe}} AND stat_type = 1 AND stat_code = 1
             AND id_owner IN (' . Database::placeholders(count($owners)) . ')',
            'statpoints', $owners
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $own = (float) ($points[$userId] ?? 0);
        $target = $targetOwner <= 0 ? null : ($targetOwner === $userId ? $own : (float) ($points[$targetOwner] ?? 0));
        $history = self::historyFactor(self::recentLosses($userId, $now), (float) array_sum($value));
        $targetFactor = self::targetFactor($own, $target);
        $rate = self::rate($history, $targetFactor);

        return ['rate' => $rate, 'value' => $value, 'premium' => self::premium($value, $rate), 'history' => $history, 'target' => $targetFactor];
    }

    /**
     * Debit the premium from the origin planet and open the policy (inside the departure's
     * transaction). False when the planet cannot pay.
     */
    public static function subscribe(int $fleetId, int $userId, int $planetId, array $quote, int $now): bool
    {
        $premium = $quote['premium'];
        $paid = Database::query(
            'UPDATE {{table}} SET metal = metal - ?, crystal = crystal - ?, deuterium = deuterium - ?
             WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND metal >= ? AND crystal >= ? AND deuterium >= ?',
            'planets', [$premium['metal'], $premium['crystal'], $premium['deuterium'], $planetId, $userId, $premium['metal'], $premium['crystal'], $premium['deuterium']]
        )->rowCount() === 1;
        if (!$paid) {
            return false;
        }
        Database::query(
            'INSERT INTO {{table}} (universe_id, fleet_id, user_id, planet_id, rate, value_metal, value_crystal, value_deuterium,
             premium_metal, premium_crystal, premium_deuterium, created_at)
             VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'fleet_insurances', [$fleetId, $userId, $planetId, $quote['rate'], ...array_values($quote['value']), ...array_values($premium), $now]
        );
        return true;
    }

    /**
     * Refund the ships of an insured fleet destroyed in a combat (once per policy).
     *
     * @param array<string, mixed> $fleet fleets row
     * @param array<int, int> $before ships before the combat
     * @param array<int, int> $after survivors
     * @return array<string, int>|null payout, null when nothing is refunded
     */
    public static function claim(array $fleet, array $before, array $after, int $time): ?array
    {
        global $lang;

        $policy = Database::fetch(
            "SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ? AND status = 'active' FOR UPDATE",
            'fleet_insurances', [(int) $fleet['fleet_id']]
        );
        $lost = CombatLog::lost($before, $after);
        if ($policy === null || $lost === []) {
            return null;
        }
        $payout = self::payout(self::value($lost));
        $userId = (int) $policy['user_id'];
        $planetId = self::payeePlanet($userId, (int) $policy['planet_id']);
        if ($planetId > 0) {
            Database::query(
                'UPDATE {{table}} SET metal = metal + ?, crystal = crystal + ?, deuterium = deuterium + ? WHERE universe_id = {{universe}} AND id = ?',
                'planets', [$payout['metal'], $payout['crystal'], $payout['deuterium'], $planetId]
            );
        }
        Database::query(
            "UPDATE {{table}} SET status = 'claimed', payout_metal = ?, payout_crystal = ?, payout_deuterium = ?, settled_at = ?
             WHERE universe_id = {{universe}} AND id = ?",
            'fleet_insurances', [$payout['metal'], $payout['crystal'], $payout['deuterium'], $time, (int) $policy['id']]
        );

        Language::load('insurance');
        $ships = [];
        foreach ($lost as $ship => $count) {
            $ships[] = Format::number($count) . ' ' . ($lang['tech'][$ship] ?? (string) $ship);
        }
        Mailbox::send($userId, 0, $time, 3, $lang['ins_company'], $lang['ins_claim_subject'], sprintf(
            $lang['ins_claim_message'],
            "{$fleet['fleet_end_galaxy']}:{$fleet['fleet_end_system']}:{$fleet['fleet_end_planet']}",
            implode(', ', $ships),
            self::COVERAGE,
            Format::number($payout['metal']), Format::number($payout['crystal']), Format::number($payout['deuterium'])
        ));
        return $payout;
    }

    /**
     * Policies of the player's fleets still in flight, by fleet id.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forFleets(int $userId): array
    {
        $policies = [];
        $rows = Database::fetchAll(
            'SELECT i.* FROM {{table}}fleet_insurances AS i
             JOIN {{table}}fleets AS f ON f.fleet_id = i.fleet_id AND f.universe_id = i.universe_id
             WHERE i.universe_id = {{universe}} AND i.user_id = ?',
            '', [$userId]
        );
        foreach ($rows as $row) {
            $policies[(int) $row['fleet_id']] = $row;
        }
        return $policies;
    }

    /** The origin planet if the player still owns it, else the home planet. */
    private static function payeePlanet(int $userId, int $planetId): int
    {
        $owned = Database::fetchColumn(
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0',
            'planets', [$planetId, $userId]
        );
        if ($owned !== false && $owned !== null) {
            return (int) $owned;
        }
        return (int) Database::fetchColumn('SELECT id_planet FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$userId]);
    }
}
