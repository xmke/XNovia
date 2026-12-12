<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Score\ScoreChange;

/** Explore the outer space (position 16). */
final class ExpeditionMission implements FleetMission
{
    /** Point value of each ship type. */
    private const array POINTS = [202 => 1.0, 203 => 1.5, 204 => 0.5, 205 => 1.5, 206 => 2.0, 207 => 2.5, 208 => 0.5, 209 => 1.0, 210 => 0.01, 211 => 3.0, 212 => 0.0, 213 => 3.5, 214 => 5.0, 215 => 3.2];

    /** Ships found by ship of the fleet, for each type. */
    private const array RATIO_GAIN = [202 => 0.1, 203 => 0.1, 204 => 0.1, 205 => 0.5, 206 => 0.25, 207 => 0.125, 208 => 0.5, 209 => 0.1, 210 => 0.1, 211 => 0.0625, 212 => 0.0, 213 => 0.0625, 214 => 0.03125, 215 => 0.0625];

    public function process(array $FleetRow): void
    {
        global $lang, $pricelist;
        $FleetOwner = $FleetRow['fleet_owner'];
        $MessTitle = $lang['sys_expe_report'];
        if ($FleetRow['fleet_mess'] != 0) {
            // The fleet is back home.
            if ($FleetRow['fleet_end_time'] < time()) {
                FleetArrival::restore($FleetRow, true);
                Mailbox::send($FleetOwner, '', $FleetRow['fleet_end_time'], 15, $lang['sys_mess_qg'], $MessTitle, $lang['sys_expe_back_home']);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow['fleet_id']]);
            }
            return;
        }
        if ($FleetRow['fleet_end_stay'] >= time()) {
            return;
        }
        // The fleet has just finished exploring: capacity left and points of the fleet.
        $FleetShips = [];
        $FleetCapacity = $FleetPoints = 0;
        foreach (explode(';', $FleetRow['fleet_array']) as $Group) {
            if ($Group != '') {
                [$ShipType, $ShipCount] = explode(',', $Group);
                $FleetShips[$ShipType] = (int) $ShipCount;
                $FleetCapacity += $pricelist[$ShipType]['capacity'] * (int) $ShipCount;
                $FleetPoints += (int) $ShipCount * self::POINTS[$ShipType];
            }
        }
        $FleetCapacity -= $FleetRow['fleet_resource_metal'] + $FleetRow['fleet_resource_crystal'] + $FleetRow['fleet_resource_deuterium'];

        $RandomRoll = rand(0, 10);
        $report = static fn (string $message) => Mailbox::send($FleetOwner, '', $FleetRow['fleet_end_stay'], 15, $lang['sys_mess_qg'] . '(' . $RandomRoll . ')', $MessTitle, $message);
        $back = static fn (?string $array = null) => $array === null
            ? Database::query('UPDATE {{table}} SET `fleet_mess` = \'1\' WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow['fleet_id']])
            : Database::query("UPDATE {{table}} SET `fleet_array` = ?, `fleet_mess` = '1'  WHERE universe_id = {{universe}} AND `fleet_id` = ?;", 'fleets', [$array, $FleetRow['fleet_id']]);
        if ($RandomRoll < 3) {
            // Black hole: part or all of the fleet is lost.
            $LostAmount = ((($RandomRoll + 1) * 33) + 1) / 100;
            if ($LostAmount >= 1) {
                $report($lang['sys_expe_blackholl_2']);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow['fleet_id']]);
                (new ScoreChange())->unitSet($FleetShips, -1)->apply((int) $FleetOwner);
            } else {
                $NewFleetArray = '';
                $LostShips = [];
                foreach ($FleetShips as $Ship => $Count) {
                    $LostShips[$Ship] = intval($Count * $LostAmount);
                    $NewFleetArray .= $Ship . ',' . ($Count - $LostShips[$Ship]) . ';';
                }
                $back($NewFleetArray);
                (new ScoreChange())->unitSet($LostShips, -1)->apply((int) $FleetOwner);
                $report($lang['sys_expe_blackholl_1']);
            }
        } elseif ($RandomRoll == 3 || $RandomRoll == 7 || ($RandomRoll < 7 && $FleetCapacity <= 5000)) {
            // Nothing found; resources without room for them count as nothing (the roll is not drawn again).
            $back();
            $report($lang[$RandomRoll == 7 ? 'sys_expe_nothing_2' : 'sys_expe_nothing_1']);
        } elseif ($RandomRoll < 7) {
            // Resources found.
            $FoundGoods = rand((int) ($FleetCapacity - 5000), (int) $FleetCapacity);
            [$FoundMetal, $FoundCrystal, $FoundDeuterium] = [intval($FoundGoods / 2), intval($FoundGoods / 4), intval($FoundGoods / 6)];
            Database::query("UPDATE {{table}} SET `fleet_resource_metal` = `fleet_resource_metal` + ?, `fleet_resource_crystal` = `fleet_resource_crystal` + ?, `fleet_resource_deuterium` = `fleet_resource_deuterium` + ?, `fleet_mess` = '1'  WHERE universe_id = {{universe}} AND `fleet_id` = ?;", 'fleets', [$FoundMetal, $FoundCrystal, $FoundDeuterium, $FleetRow['fleet_id']]);
            $report(Language::format($lang['sys_expe_found_goods'], [
                'metal' => Format::number($FoundMetal),
                'metalLabel' => $lang['Metal'],
                'crystal' => Format::number($FoundCrystal),
                'crystalLabel' => $lang['Crystal'],
                'deuterium' => Format::number($FoundDeuterium),
                'deuteriumLabel' => $lang['Deuterium'],
            ]));
        } elseif ($RandomRoll < 11) {
            // Ships found.
            $FoundShip = [];
            foreach (array_keys($FleetShips) as $Ship) {
                if ($FleetShips[$Ship] != 0 && isset(self::RATIO_GAIN[$Ship])) {
                    $FoundShip[$Ship] = round($FleetShips[$Ship] * self::RATIO_GAIN[$Ship]);
                    if ($FoundShip[$Ship] > 0) {
                        $FleetShips[$Ship] += $FoundShip[$Ship];
                    }
                }
            }
            $NewFleetArray = $FoundShipMess = '';
            foreach ($FleetShips as $Ship => $Count) {
                if ($Count > 0) {
                    $NewFleetArray .= $Ship . ',' . $Count . ';';
                }
            }
            foreach ($FoundShip as $Ship => $Count) {
                if ($Count != 0) {
                    $FoundShipMess .= $Count . ' ' . $lang['tech'][$Ship] . ',';
                }
            }
            $back($NewFleetArray);
            (new ScoreChange())->unitSet($FoundShip)->apply((int) $FleetOwner);
            $report($lang['sys_expe_found_ships'] . $FoundShipMess);
        }
    }
}
