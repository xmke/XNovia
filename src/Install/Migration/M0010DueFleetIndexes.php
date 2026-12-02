<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/**
 * Due fleets are looked up on every request (Game\DueEvents::find()). Two of its three parts
 * read more than the due fleets with the (universe_id, time) indexes:
 *  - "fleet_mess = 0 AND fleet_mission <> 15 AND fleet_start_time <= now": every returning fleet
 *    (fleet_mess = 1) has a past start time, so all of them were read on every request;
 *  - "fleet_mess = 0 AND fleet_mission = 15 AND fleet_end_stay <= now": every fleet that never
 *    stays has fleet_end_stay = 0, so all of them were read on every request.
 * With fleet_mess (and fleet_mission) between the universe and the time, each part reads only
 * the fleets it returns.
 */
final class M0010DueFleetIndexes extends IndexMigration
{
    protected const array ADD = [
        'fleets' => [
            'fleet_due_start' => 'universe_id, fleet_mess, fleet_start_time',
            'fleet_due_stay' => 'universe_id, fleet_mess, fleet_mission, fleet_end_stay',
        ],
    ];

    public function id(): string
    {
        return '0010_due_fleet_indexes';
    }

    public function description(): string
    {
        return 'Performance: indexes of the due fleet lookup (fleets)';
    }
}
