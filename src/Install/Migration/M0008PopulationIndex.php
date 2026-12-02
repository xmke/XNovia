<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/**
 * Players and players online of every universe (Lobby\Universes::population(), on every lobby
 * page): "WHERE authlevel < 3 GROUP BY universe_id" with SUM(onlinetime > ...) read every row of
 * the users table. This index holds the three columns, in the GROUP BY order: the count reads
 * the index alone.
 */
final class M0008PopulationIndex extends IndexMigration
{
    protected const array ADD = [
        'users' => ['user_population' => 'universe_id, authlevel, onlinetime'],
    ];

    public function id(): string
    {
        return '0008_population_index';
    }

    public function description(): string
    {
        return 'Performance: covering index of the lobby player counts (users)';
    }
}
