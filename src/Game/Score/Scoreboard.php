<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Score;

use PDO;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\GameData;

/**
 * Rankings: full recalculation of the points from the game state, alliance totals and ranks.
 *
 * Points change with each game event (see ScoreChange). Ranks and alliance totals are
 * refreshed at most every RANK_INTERVAL seconds, by the first request after it elapsed;
 * the previous ranks (shown as rank changes) are snapshotted every SNAPSHOT_INTERVAL.
 */
final class Scoreboard
{
    public const int RANK_INTERVAL = 300;
    public const int SNAPSHOT_INTERVAL = 86400;

    /** Bumped when the way points are counted changes: every game then recalculates them once. */
    public const string POINTS_VERSION = '1';

    /**
     * Rebuild every player's points from what they own (repair tool), then refresh the ranks.
     *
     * @return int number of players recalculated
     */
    public static function recalculateAll(): int
    {
        $count = count(self::recalculate(null));
        self::refreshRanks(time(), true);
        return $count;
    }

    /** Rebuild one player's points from what they own. */
    public static function recalculatePlayer(int $userId): void
    {
        self::recalculate($userId);
    }

    /**
     * Refresh alliance totals and ranks when RANK_INTERVAL has elapsed (or when forced).
     */
    public static function refreshRanks(int $now, bool $force = false): void
    {
        global $game_config;

        if (($game_config['points_version'] ?? '0') !== self::POINTS_VERSION && self::claimVersion()) {
            self::recalculate(null);
            $force = true;
        }
        if (!$force && (int) ($game_config['stats_ranked_at'] ?? 0) > $now - self::RANK_INTERVAL) {
            return;
        }
        // Only one request does the work: the one whose update claims the interval.
        if (!self::claim('stats_ranked_at', $now, self::RANK_INTERVAL) && !$force) {
            return;
        }
        if (self::claim('stats_snapshot_at', $now, self::SNAPSHOT_INTERVAL)) {
            Database::query(
                'UPDATE {{table}} SET tech_old_rank = tech_rank, build_old_rank = build_rank, defs_old_rank = defs_rank,
                    fleet_old_rank = fleet_rank, total_old_rank = total_rank WHERE universe_id = {{universe}}',
                'statpoints'
            );
            // Daily points of each player (admin/anomalies: abnormal gains).
            Database::query(
                'INSERT IGNORE INTO {{table}}points_history (universe_id, user_id, taken_at, total_points, fleet_points)
                 SELECT universe_id, id_owner, ?, total_points, fleet_points FROM {{table}}statpoints
                 WHERE universe_id = {{universe}} AND stat_type = 1 AND stat_code = 1',
                '', [$now]
            );
        }
        Database::query(
            'UPDATE {{table}}statpoints AS s JOIN {{table}}users AS u ON u.id = s.id_owner
             SET s.id_ally = u.ally_id, s.stat_date = ? WHERE s.universe_id = {{universe}} AND u.universe_id = {{universe}} AND s.stat_type = 1',
            '',
            [$now]
        );
        self::refreshAlliances($now);
        self::rank(1);
        self::rank(2);
        Database::query("UPDATE {{table}} SET config_value = ? WHERE universe_id = {{universe}} AND config_name = 'stats'", 'config', [date('d M Y - H:i:s', $now)]);
    }

    /**
     * Convert the stored points after the "resources per point" setting changed.
     */
    public static function rescale(float $oldResourcesPerPoint, float $newResourcesPerPoint): void
    {
        if ($oldResourcesPerPoint <= 0 || $newResourcesPerPoint <= 0 || $oldResourcesPerPoint == $newResourcesPerPoint) {
            return;
        }
        $ratio = $oldResourcesPerPoint / $newResourcesPerPoint;
        $columns = [];
        foreach ([...ScoreCategory::cases(), 'total'] as $category) {
            $name = ($category instanceof ScoreCategory ? $category->value : $category) . '_points';
            $columns[] = "`{$name}` = `{$name}` * ?";
        }
        Database::query('UPDATE {{table}} SET ' . implode(', ', $columns) . ' WHERE universe_id = {{universe}}', 'statpoints', array_fill(0, count($columns), $ratio));
    }

    /**
     * @return array<int, ScoreChange> player id => recalculated points
     */
    private static function recalculate(?int $userId): array
    {
        $filter = ' WHERE u.universe_id = {{universe}}' . ($userId === null ? '' : ' AND u.id = ?');
        $parameters = $userId === null ? [] : [$userId];

        $scores = [];
        $players = Database::query(
            "SELECT u.id AS player_id, t.* FROM {{table}}users AS u LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id{$filter}",
            '',
            $parameters
        );
        while ($row = $players->fetch(PDO::FETCH_ASSOC)) {
            $scores[(int) $row['player_id']] = (new ScoreChange())->research($row);
        }

        // Buildings of the planets with their ships and defenses: only the columns counted.
        $counted = ['id_owner'];
        foreach ([Element::TYPE_BUILDING, Element::TYPE_SHIP, Element::TYPE_DEFENSE] as $type) {
            foreach (GameData::elementsOfType($type) as $element) {
                $counted[] = Database::identifier((string) GameData::column($element));
            }
        }
        $planets = Database::query(
            'SELECT ' . implode(', ', $counted) . ' FROM ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN . ' WHERE universe_id = {{universe}} AND id_owner ' . ($userId === null ? '> 0' : '= ?'),
            '',
            $parameters
        );
        while ($planet = $planets->fetch(PDO::FETCH_ASSOC)) {
            $scores[(int) $planet['id_owner']]?->planet($planet);
        }

        // Ships in flight still belong to their owner.
        $ships = GameData::elementsOfType(Element::TYPE_SHIP);
        $fleets = Database::query(
            'SELECT fleet_owner, fleet_array FROM {{table}} WHERE universe_id = {{universe}}' . ($userId === null ? '' : ' AND fleet_owner = ?'),
            'fleets',
            $parameters
        );
        while ($fleet = $fleets->fetch(PDO::FETCH_ASSOC)) {
            $scores[(int) $fleet['fleet_owner']]?->unitSet(FleetArray::decode($fleet['fleet_array'], $ships));
        }

        $store = static function () use ($scores): void {
            foreach ($scores as $id => $score) {
                $score->store($id);
            }
        };
        // One commit for the whole game instead of one per player; a single player is
        // recalculated inside the caller's transaction (random player generator).
        $userId === null ? Database::transaction($store) : $store();
        return $scores;
    }

    /**
     * Alliance rows hold the sum of their members; their previous ranks are kept.
     */
    private static function refreshAlliances(int $now): void
    {
        $sums = [];
        foreach ([...ScoreCategory::cases(), 'total'] as $category) {
            $prefix = $category instanceof ScoreCategory ? $category->value : $category;
            $sums[] = "COALESCE(SUM(p.{$prefix}_points), 0) AS {$prefix}_points, COALESCE(SUM(p.{$prefix}_count), 0) AS {$prefix}_count";
        }
        $totals = 'SELECT a.id, ' . implode(', ', $sums) . '
            FROM {{table}}alliance AS a
            LEFT JOIN {{table}}statpoints AS p ON p.universe_id = {{universe}} AND p.stat_type = 1 AND p.id_ally = a.id
            WHERE a.universe_id = {{universe}}
            GROUP BY a.id';

        Database::query(
            'DELETE s FROM {{table}}statpoints AS s LEFT JOIN {{table}}alliance AS a ON a.id = s.id_owner
             WHERE s.universe_id = {{universe}} AND s.stat_type = 2 AND a.id IS NULL',
            ''
        );
        Database::query(
            "INSERT INTO {{table}}statpoints (universe_id, id_owner, id_ally, stat_type, stat_code, tech_points, tech_count, build_points, build_count,
                defs_points, defs_count, fleet_points, fleet_count, total_points, total_count, stat_date)
             SELECT {{universe}}, a.id, 0, 2, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?
             FROM {{table}}alliance AS a
             WHERE a.universe_id = {{universe}}
             AND NOT EXISTS (SELECT 1 FROM {{table}}statpoints AS s WHERE s.universe_id = {{universe}} AND s.stat_type = 2 AND s.id_owner = a.id)",
            '',
            [$now]
        );
        $assignments = [];
        foreach ([...ScoreCategory::cases(), 'total'] as $category) {
            $prefix = $category instanceof ScoreCategory ? $category->value : $category;
            $assignments[] = "s.{$prefix}_points = t.{$prefix}_points, s.{$prefix}_count = t.{$prefix}_count";
        }
        Database::query(
            "UPDATE {{table}}statpoints AS s JOIN ({$totals}) AS t ON t.id = s.id_owner
             SET " . implode(', ', $assignments) . ', s.stat_code = 1, s.stat_date = ?
             WHERE s.universe_id = {{universe}} AND s.stat_type = 2',
            '',
            [$now]
        );
    }

    private static function rank(int $statType): void
    {
        Database::query(
            'UPDATE {{table}}statpoints AS s
             JOIN (
                SELECT id_owner,
                    RANK() OVER (ORDER BY tech_points DESC) AS tech_rank,
                    RANK() OVER (ORDER BY build_points DESC) AS build_rank,
                    RANK() OVER (ORDER BY defs_points DESC) AS defs_rank,
                    RANK() OVER (ORDER BY fleet_points DESC) AS fleet_rank,
                    RANK() OVER (ORDER BY total_points DESC) AS total_rank
                FROM {{table}}statpoints WHERE universe_id = {{universe}} AND stat_type = ? AND stat_code = 1
             ) AS r ON r.id_owner = s.id_owner
             SET s.tech_rank = r.tech_rank, s.build_rank = r.build_rank, s.defs_rank = r.defs_rank,
                 s.fleet_rank = r.fleet_rank, s.total_rank = r.total_rank
             WHERE s.universe_id = {{universe}} AND s.stat_type = ? AND s.stat_code = 1',
            '',
            [$statType, $statType]
        );
    }

    /** True for the one request that switches the stored points_version to the current one. */
    private static function claimVersion(): bool
    {
        $updated = Database::query(
            "UPDATE {{table}} SET config_value = ? WHERE universe_id = {{universe}} AND config_name = 'points_version' AND config_value <> ?",
            'config',
            [self::POINTS_VERSION, self::POINTS_VERSION]
        )->rowCount() === 1;
        if (!$updated && Database::fetchColumn("SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND config_name = 'points_version'", 'config') === null) {
            Database::query("INSERT INTO {{table}} (universe_id, config_name, config_value) VALUES ({{universe}}, 'points_version', ?)", 'config', [self::POINTS_VERSION]);
            return true;
        }
        return $updated;
    }

    /**
     * Mark the setting $name with $now if at least $interval seconds passed since its value;
     * true when this call made the change.
     */
    private static function claim(string $name, int $now, int $interval): bool
    {
        $claimed = Database::query(
            'UPDATE {{table}} SET config_value = ? WHERE universe_id = {{universe}} AND config_name = ? AND CAST(config_value AS UNSIGNED) <= ?',
            'config',
            [(string) $now, $name, $now - $interval]
        )->rowCount() === 1;
        if (!$claimed && Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND config_name = ?', 'config', [$name]) === null) {
            Database::query('INSERT INTO {{table}} (universe_id, config_name, config_value) VALUES ({{universe}}, ?, ?)', 'config', [$name, (string) $now]);
            return true;
        }
        return $claimed;
    }
}
