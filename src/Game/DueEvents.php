<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;

/**
 * Fleet and missile events whose time has come, found with a single query
 * on every request (both parts use the time indexes).
 */
final class DueEvents
{
    public const LIMIT = 100;

    /**
     * @return array{fleets: list<int>, missiles: list<int>}
     */
    public static function find(int $now): array
    {
        $rows = Database::fetchAll(
            '(SELECT 0 AS kind, fleet_id AS id FROM {{table}}fleets
              WHERE (fleet_mess = 0 AND fleet_mission = 15 AND fleet_end_stay <= ?)
                 OR (fleet_mess = 0 AND fleet_mission <> 15 AND fleet_start_time <= ?)
                 OR (fleet_mess <> 0 AND fleet_end_time <= ?)
              LIMIT ' . self::LIMIT . ')
             UNION ALL
             (SELECT 1, id FROM {{table}}missile_attacks WHERE impact_time <= ? ORDER BY impact_time, id LIMIT ' . self::LIMIT . ')',
            '', [$now, $now, $now, $now]
        );
        $events = ['fleets' => [], 'missiles' => []];
        foreach ($rows as $row) {
            $events[(int) $row['kind'] === 0 ? 'fleets' : 'missiles'][] = (int) $row['id'];
        }
        // No ORDER BY in SQL so that MySQL can merge the three time indexes;
        // fleets are processed oldest first.
        sort($events['fleets']);
        return $events;
    }
}
