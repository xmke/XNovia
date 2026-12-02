<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/**
 * The ranking pages (StatController, Lobby\Universes::ranking()) order players or alliances with
 * the same points by id_owner, lowest first ("ORDER BY <column> DESC, s.id_owner LIMIT n, 100"):
 * the order of ties no longer depends on the plan the database picks. Each index of migration
 * 0009 is replaced by the same columns followed by id_owner, the points descending, so the page
 * still reads its 100 rows in index order. MariaDB before 10.8 ignores DESC in an index: it then
 * sorts the rows of the universe, as it did before migration 0009.
 */
final class M0011RankingTieIndexes extends IndexMigration
{
    protected const array ADD = [
        'statpoints' => [
            'stat_order_total' => 'universe_id, stat_type, stat_code, total_points DESC, id_owner',
            'stat_order_tech' => 'universe_id, stat_type, stat_code, tech_count DESC, id_owner',
            'stat_order_build' => 'universe_id, stat_type, stat_code, build_points DESC, id_owner',
            'stat_order_defs' => 'universe_id, stat_type, stat_code, defs_points DESC, id_owner',
            'stat_order_fleet' => 'universe_id, stat_type, stat_code, fleet_points DESC, id_owner',
        ],
    ];

    protected const array DROP = [
        'statpoints' => ['stat_rank_total', 'stat_rank_tech', 'stat_rank_build', 'stat_rank_defs', 'stat_rank_fleet'],
    ];

    public function id(): string
    {
        return '0011_ranking_tie_indexes';
    }

    public function description(): string
    {
        return 'Ranking indexes with the tie order (statpoints)';
    }
}
