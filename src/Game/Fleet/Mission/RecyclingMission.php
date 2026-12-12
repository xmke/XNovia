<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\View\Links;

/** Collect a debris field. */
final class RecyclingMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        global $pricelist, $lang;
        if ($FleetRow['fleet_mess'] != '0') {
            if ($FleetRow['fleet_end_time'] <= time()) {
                $Message = Language::format($lang['sys_tran_mess_owner'], [
                    'target' => $lang['Debris'] ?? '',
                    'targetLink' => Links::fleetTarget($FleetRow, ''),
                    'metal' => Format::number($FleetRow['fleet_resource_metal']),
                    'metalLabel' => $lang['Metal'],
                    'crystal' => Format::number($FleetRow['fleet_resource_crystal']),
                    'crystalLabel' => $lang['Crystal'],
                    'deuterium' => Format::number($FleetRow['fleet_resource_deuterium']),
                    'deuteriumLabel' => $lang['Deuterium'],
                ]);
                Mailbox::send($FleetRow['fleet_owner'], '', $FleetRow['fleet_end_time'], 4, $lang['sys_mess_spy_control'], $lang['sys_mess_fleetback'], $Message);
                FleetArrival::restore($FleetRow, true);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
            }
            return;
        }
        if ($FleetRow['fleet_start_time'] > time()) {
            return;
        }
        $position = [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']];
        $debris = Database::fetch('SELECT metal, crystal FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', 'galaxy', $position);
        // Recyclers collect; the cargo already carried fills the other ships first.
        $RecyclerCapacity = $OtherFleetCapacity = 0;
        foreach (explode(';', $FleetRow['fleet_array']) as $Group) {
            if ($Group != '') {
                $Class = explode(',', $Group);
                if ($Class[0] == 209) {
                    $RecyclerCapacity += $pricelist[$Class[0]]['capacity'] * $Class[1];
                } else {
                    $OtherFleetCapacity += $pricelist[$Class[0]]['capacity'] * $Class[1];
                }
            }
        }
        $IncomingFleetGoods = $FleetRow['fleet_resource_metal'] + $FleetRow['fleet_resource_crystal'] + $FleetRow['fleet_resource_deuterium'];
        if ($IncomingFleetGoods > $OtherFleetCapacity) {
            $RecyclerCapacity = max(0, $RecyclerCapacity - ($IncomingFleetGoods - $OtherFleetCapacity));
        }
        [$metal, $crystal] = [$debris['metal'], $debris['crystal']];
        if ($metal + $crystal <= $RecyclerCapacity) {
            $Recycled = ['metal' => $metal, 'crystal' => $crystal];
        } elseif ($metal > $RecyclerCapacity / 2 && $crystal > $RecyclerCapacity / 2) {
            $Recycled = ['metal' => $RecyclerCapacity / 2, 'crystal' => $RecyclerCapacity / 2];
        } elseif ($metal > $crystal) {
            $Recycled = ['metal' => $metal > $RecyclerCapacity - $crystal ? $RecyclerCapacity - $crystal : $metal, 'crystal' => $crystal];
        } else {
            $Recycled = ['metal' => $metal, 'crystal' => $crystal > $RecyclerCapacity - $metal ? $RecyclerCapacity - $metal : $crystal];
        }
        Database::query('UPDATE {{table}} SET `metal` = GREATEST(`metal` - ?, 0), `crystal` = GREATEST(`crystal` - ?, 0) WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', 'galaxy', [$Recycled['metal'], $Recycled['crystal'], ...$position]);
        Mailbox::send($FleetRow['fleet_owner'], '', $FleetRow['fleet_start_time'], 4, $lang['sys_mess_spy_control'], $lang['sys_recy_report'],
            Language::format($lang['sys_recy_gotten'], [
                'metal' => Format::number($Recycled['metal']),
                'metalLabel' => $lang['Metal'],
                'crystal' => Format::number($Recycled['crystal']),
                'crystalLabel' => $lang['Crystal'],
            ]));
        Database::query('UPDATE {{table}} SET `mnl_exploit` = `mnl_exploit` + 1 WHERE `player_id` = ?', 'users_mnl', [$FleetRow['fleet_owner']]);
        Database::query("UPDATE {{table}} SET `fleet_resource_metal` = ?, `fleet_resource_crystal` = ?, `fleet_resource_deuterium` = ?, `fleet_mess` = '1' WHERE universe_id = {{universe}} AND `fleet_id` = ? LIMIT 1;", 'fleets',
            [$FleetRow['fleet_resource_metal'] + $Recycled['metal'], $FleetRow['fleet_resource_crystal'] + $Recycled['crystal'], $FleetRow['fleet_resource_deuterium'], $FleetRow['fleet_id']]);
    }
}
