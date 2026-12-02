<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/**
 * Statistics pages (StatController: players and alliances, by total, buildings, research, fleet
 * or defense points) and the lobby ranking (Lobby\Universes::ranking()) list one universe
 * "ORDER BY <column> DESC LIMIT n, 100" (total, fleet, build and defs points; research levels,
 * tech_count, for the research page). The single-column indexes on the points
 * ignore the universe (they scan every universe's rows) and the (universe_id, stat_type,
 * stat_code) index needs a sort of the whole universe: each one is replaced by the same column
 * behind the universe and the statistic type, so the page reads its 100 rows in index order.
 * The number of indexes kept up to date by the score updates does not change.
 */
final class M0009RankingIndexes extends IndexMigration
{
    protected const array ADD = [
        'statpoints' => [
            'stat_rank_total' => 'universe_id, stat_type, stat_code, total_points',
            'stat_rank_tech' => 'universe_id, stat_type, stat_code, tech_count', // the research page sorts by levels
            'stat_rank_build' => 'universe_id, stat_type, stat_code, build_points',
            'stat_rank_defs' => 'universe_id, stat_type, stat_code, defs_points',
            'stat_rank_fleet' => 'universe_id, stat_type, stat_code, fleet_points',
        ],
    ];

    protected const array DROP = [
        'statpoints' => ['TOTAL', 'TECH', 'BUILDS', 'DEFS', 'FLEET'],
    ];

    public function id(): string
    {
        return '0009_ranking_indexes';
    }

    public function description(): string
    {
        return 'Performance: ranking indexes per universe (statpoints)';
    }
}
