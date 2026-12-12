<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Score\ScoreChange;

/** Colonize a free planet slot. */
final class ColonizationMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        global $lang;
        $iPlanetCount = Database::fetch('SELECT count(*) AS PlanetCount FROM {{table}} WHERE universe_id = {{universe}} AND `id_owner` = ? AND `planet_type` = \'1\'', 'planets', [$FleetRow['fleet_owner']]);
        if ($FleetRow['fleet_mess'] != 0) {
            if ($FleetRow['fleet_end_time'] <= time()) {
                FleetArrival::restore($FleetRow, true);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow['fleet_id']]);
            }
            return;
        }
        $report = static fn (string $text, $time) => Mailbox::send($FleetRow['fleet_owner'], 1, $time, 0, $lang['sys_colo_mess_from'], $lang['sys_colo_mess_report'],
            $lang['sys_colo_arrival'] . Language::format($lang['sys_adress_planet'], [
                'galaxy' => $FleetRow['fleet_end_galaxy'],
                'system' => $FleetRow['fleet_end_system'],
                'planet' => $FleetRow['fleet_end_planet'],
            ]) . $text);
        $sendBack = static fn () => Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow['fleet_id']]);
        $iGalaxyPlace = Database::fetch('SELECT count(*) FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'galaxy', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
        if ($iGalaxyPlace[0] != 0) {
            // Another player claimed the slot first: the fleet returns home.
            $report($lang['sys_colo_notfree'], $FleetRow['fleet_end_time']);
            $sendBack();
        } elseif ($iPlanetCount[0] >= MAX_PLAYER_PLANETS) {
            $report($lang['sys_colo_maxcolo'] . MAX_PLAYER_PLANETS . $lang['sys_colo_planet'], $FleetRow['fleet_start_time']);
            $sendBack();
        } elseif (PlanetFactory::createPlanet($FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_owner'], $lang['sys_colo_defaultname'], false) == true) {
            $report($lang['sys_colo_allisok'], $FleetRow['fleet_start_time']);
            // The colony ship (208) stays on the new planet.
            (new ScoreChange())->units(208, -1)->apply((int) $FleetRow['fleet_owner']);
            if ($FleetRow['fleet_amount'] == 1) {
                // No ship left to carry the cargo home: it is unloaded on the new colony.
                FleetArrival::storeGoods(['fleet_end_type' => 1] + $FleetRow, false);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow['fleet_id']]);
            } else {
                $NewFleet = '';
                foreach (explode(';', $FleetRow['fleet_array']) as $Group) {
                    if ($Group != '') {
                        $Class = explode(',', $Group);
                        if ($Class[0] == 208 ? $Class[1] > 1 : $Class[1] <> 0) {
                            $NewFleet .= $Class[0] . ',' . ($Class[0] == 208 ? (int) $Class[1] - 1 : $Class[1]) . ';';
                        }
                    }
                }
                Database::query("UPDATE {{table}} SET `fleet_array` = ?, `fleet_amount` = `fleet_amount` - 1, `fleet_mess` = '1' WHERE universe_id = {{universe}} AND `fleet_id` = ?;", 'fleets', [$NewFleet, $FleetRow['fleet_id']]);
            }
        } else {
            $report($lang['sys_colo_badpos'], $FleetRow['fleet_start_time']);
            $sendBack();
        }
    }
}
