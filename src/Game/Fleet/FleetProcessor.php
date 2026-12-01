<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Game\Fleet\Mission\MissionDispatcher;

/**
 * Runs the fleets whose arrival or return time has come.
 */
final class FleetProcessor
{
    /**
     * @param list<int> $fleetIds due fleets found by \Xmke\Xnova\Game\DueEvents::find()
     */
    public static function processDue(array $fleetIds, ?int $now = null): void
    {
        if ($fleetIds !== []) {
            (new MissionDispatcher())->processDueFleets($now ?? time(), $fleetIds);
        }
    }
}
