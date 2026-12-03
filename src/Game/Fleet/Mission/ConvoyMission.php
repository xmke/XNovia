<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Game\Market\Convoys;

/**
 * Convoy of the player market reaching its destination (Game\Market\Convoys).
 */
final class ConvoyMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        if ((int) $FleetRow['fleet_start_time'] <= time()) {
            Convoys::deliver($FleetRow);
        }
    }
}
