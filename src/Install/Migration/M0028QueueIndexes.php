<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/**
 * The queue worker (install/queue-worker.php) looks every second for the planets whose building
 * entry is due or waiting, whose research is due, and whose shipyard has a queue: one index
 * range each instead of reading every planet.
 */
final class M0028QueueIndexes extends IndexMigration
{
    protected const array ADD = [
        'planets' => [
            'planet_building_queue' => 'universe_id, b_building, b_building_id(1)',
            'planet_research_queue' => 'universe_id, b_tech',
            'planet_shipyard_queue' => 'universe_id, b_hangar_id(1)',
        ],
    ];

    public function id(): string
    {
        return '0028_queue_indexes';
    }

    public function description(): string
    {
        return 'Queue worker: indexes of the building, research and shipyard queues (planets)';
    }
}
