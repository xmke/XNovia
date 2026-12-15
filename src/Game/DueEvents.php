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

    public static function nextDeadline(): ?int
    {
        $at = Database::fetchColumn(
            'SELECT MIN(at_time) FROM (
                SELECT MIN(fleet_end_stay) AS at_time FROM {{table}}fleets
                  WHERE universe_id = {{universe}} AND fleet_mess = 0 AND fleet_mission = 15
                UNION ALL SELECT MIN(fleet_start_time) FROM {{table}}fleets
                  WHERE universe_id = {{universe}} AND fleet_mess = 0 AND fleet_mission <> 15
                UNION ALL SELECT MIN(fleet_end_time) FROM {{table}}fleets
                  WHERE universe_id = {{universe}} AND fleet_mess <> 0
                UNION ALL SELECT MIN(impact_time) FROM {{table}}missile_attacks WHERE universe_id = {{universe}}
            ) AS deadlines', ''
        );
        return $at === null ? null : (int) $at;
    }

    /** @return array{fleets: list<int>, missiles: list<int>} */
    public static function find(int $now): array
    {
        $rows = Database::fetchAll(
            '(SELECT 0 AS kind, fleet_id AS id FROM {{table}}fleets
              WHERE universe_id = {{universe}} AND fleet_mess = 0 AND fleet_mission = 15 AND fleet_end_stay <= ?
              LIMIT ' . self::LIMIT . ')
             UNION
             (SELECT 0, fleet_id FROM {{table}}fleets
              WHERE universe_id = {{universe}} AND fleet_mess = 0 AND fleet_mission <> 15 AND fleet_start_time <= ?
              ORDER BY fleet_start_time, fleet_id LIMIT ' . self::LIMIT . ')
             UNION
             (SELECT 0, fleet_id FROM {{table}}fleets
              WHERE universe_id = {{universe}} AND fleet_mess <> 0 AND fleet_end_time <= ?
              LIMIT ' . self::LIMIT . ')
             UNION ALL
             (SELECT 1, id FROM {{table}}missile_attacks WHERE universe_id = {{universe}} AND impact_time <= ? ORDER BY impact_time, id LIMIT ' . self::LIMIT . ')',
            '', [$now, $now, $now, $now]
        );
        $events = ['fleets' => [], 'missiles' => []];
        foreach ($rows as $row) {
            $events[(int) $row['kind'] === 0 ? 'fleets' : 'missiles'][] = (int) $row['id'];
        }
        // One branch per time index (universe_id, time); fleets are processed oldest first.
        sort($events['fleets']);
        return $events;
    }
}
