<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Score\ScoreChange;

/** Colonize a free planet slot. */
final class ColonizationMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        global $lang;
        if ($FleetRow['fleet_mess'] != 0) {
            if ($FleetRow['fleet_end_time'] <= time()) {
                FleetArrival::restore($FleetRow, true);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow['fleet_id']]);
            }
            return;
        }
        // A batch or another worker may process a later arrival first. Retry after the earlier flight resolves.
        if (Database::fetch(
            'SELECT fleet_id FROM {{table}} WHERE universe_id = {{universe}} AND fleet_mission = 7 AND fleet_mess = 0
             AND fleet_end_galaxy = ? AND fleet_end_system = ? AND fleet_end_planet = ?
             AND (fleet_start_time < ? OR (fleet_start_time = ? AND fleet_id < ?)) LIMIT 1',
            'fleets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'],
                $FleetRow['fleet_start_time'], $FleetRow['fleet_start_time'], $FleetRow['fleet_id']]
        )) {
            return;
        }
        $iPlanetCount = Database::fetch('SELECT count(*) AS PlanetCount FROM {{table}} WHERE universe_id = {{universe}} AND `id_owner` = ? AND `planet_type` = \'1\'', 'planets', [$FleetRow['fleet_owner']]);
        $ships = FleetArray::ships($FleetRow['fleet_array']);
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
            $report($lang['sys_colo_notfree'], $FleetRow['fleet_start_time']);
            $sendBack();
        } elseif ($iPlanetCount[0] >= MAX_PLAYER_PLANETS) {
            $report($lang['sys_colo_maxcolo'] . MAX_PLAYER_PLANETS . $lang['sys_colo_planet'], $FleetRow['fleet_start_time']);
            $sendBack();
        } elseif (isset($ships[208]) && PlanetFactory::createPlanet($FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_owner'], $lang['sys_colo_defaultname'], false) == true) {
            $used = empty($FleetRow['fleet_dismantle']) ? 1 : $ships[208];
            $ships[208] -= $used;
            (new ScoreChange())->units(208, -$used)->apply((int) $FleetRow['fleet_owner']);

            $price = GameData::prices()[208];
            foreach (['metal', 'crystal', 'deuterium'] as $material) {
                $FleetRow['fleet_resource_' . $material] += intdiv($price[$material] * 30, 100) * $used;
            }
            FleetArrival::storeGoods(['fleet_end_type' => 1] + $FleetRow);
            $remaining = array_sum($ships);
            $report(Language::format($lang['sys_colo_allisok'], ['used' => $used, 'remaining' => $remaining]), $FleetRow['fleet_start_time']);
            if ($remaining === 0) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow['fleet_id']]);
            } else {
                Database::query(
                    'UPDATE {{table}} SET fleet_array = ?, fleet_amount = ?, fleet_mess = 1,
                     fleet_resource_metal = 0, fleet_resource_crystal = 0, fleet_resource_deuterium = 0
                     WHERE universe_id = {{universe}} AND fleet_id = ?',
                    'fleets', [FleetArray::encode($ships), $remaining, $FleetRow['fleet_id']]
                );
            }
        } else {
            $report($lang['sys_colo_badpos'], $FleetRow['fleet_start_time']);
            $sendBack();
        }
    }
}
