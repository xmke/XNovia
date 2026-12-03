<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\FleetArrival;

/**
 * Fleet lying in wait for a market convoy (Game\Market\Interception). On arrival it waits
 * (fleet_mess 2); the fight happens when the convoy arrives (Market\Convoys::deliver), which
 * sends the fleet home. At fleet_end_time the fleet lands with its loot.
 */
final class InterceptMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        $now = time();
        if ((int) $FleetRow['fleet_mess'] === 0) {
            if ((int) $FleetRow['fleet_start_time'] <= $now) {
                Database::query('UPDATE {{table}} SET fleet_mess = 2 WHERE universe_id = {{universe}} AND fleet_id = ?', 'fleets', [$FleetRow['fleet_id']]);
            }
            return;
        }
        if ((int) $FleetRow['fleet_end_time'] <= $now) {
            FleetArrival::restore($FleetRow, true);
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ?', 'fleets', [$FleetRow['fleet_id']]);
        }
    }
}
