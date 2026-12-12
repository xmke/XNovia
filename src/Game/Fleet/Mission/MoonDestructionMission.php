<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Combat\CombatReport;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Score\ScoreChange;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;

/** Try to destroy a moon with death stars, after a battle like an attack (AttackMission::fight()). */
final class MoonDestructionMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        global $lang, $resource, $CombatCaps;
        $battle = null;
        Language::load('system');
        if ($FleetRow['fleet_start_time'] > time()) {
            return;
        }
        if ($FleetRow['fleet_mess'] == 0) {
            if (!isset($CombatCaps[202]['sd'])) {
                Page::alert($lang['sys_no_vars'], $lang['sys_error'], 'red', 'plain');
                return;
            }
            $DepPlanet = Database::fetch('SELECT name FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_start_type']]);
            $battle = AttackMission::fight($FleetRow);
            ['target' => $TargetPlanet, 'targetId' => $TargetUserID, 'attacker' => $CurrentUser, 'defender' => $TargetUser, 'outcome' => $FleetResult, 'debris' => $debris, 'survivors' => $CurrentSet] = $battle;
            $TargetSet = $battle['result']->defenderSurvivors;
            $end = [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']];
            $moonDestructionChance = $deathStarLossChance = $finalMessage = '';
            if ($FleetResult == 'a') {
                // A supernova counts as four death stars.
                $destructionPower = ($CurrentSet[Element::ID_SHIP_DEATH_STAR] ?? 0) + 4 * ($CurrentSet[Element::ID_SHIP_SUPERNOVA] ?? 0);
                $diameter = max(1.0, (float) $TargetPlanet['diameter']);
                $chances = max(0.0, min(100.0, (100 - sqrt($diameter)) * sqrt($destructionPower)));
                $moonDestructionChance = Language::format($lang['sys_destruc_lune'], ['chance' => (int) $chances]);
                $destroyed = mt_rand(1, 10000) / 100 <= $chances;
                if ($destroyed) {
                    $finalMessage = $lang['sys_destruc_reussi'];
                    // Remove the moon from the planet, moon and galaxy tables in that order.
                    Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$TargetPlanet['id']]);
                    // The defender loses the moon's buildings and whatever survived the battle on it.
                    $remainingMoon = $TargetPlanet;
                    foreach ($TargetSet as $unit => $count) {
                        $remainingMoon[$resource[$unit]] = $count;
                    }
                    (new ScoreChange())->planet($remainingMoon, -1)->apply((int) $TargetUserID);
                    Database::query("UPDATE {{table}} SET `destroyed` = '1' WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1 ;", 'moons', $end);
                    Database::query("UPDATE {{table}} SET `id_moon` = '0' WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1 ;", 'galaxy', $end);
                    // Fleets from or to the moon go to the planet.
                    Database::query("UPDATE {{table}} SET `fleet_start_type` = '1' WHERE universe_id = {{universe}} AND `fleet_start_galaxy` = ? AND `fleet_start_system` = ? AND `fleet_start_planet` = ? ;", 'fleets', $end);
                    Database::query("UPDATE {{table}} SET `fleet_end_type` = '1' WHERE universe_id = {{universe}} AND `fleet_end_galaxy` = ? AND `fleet_end_system` = ? AND `fleet_end_planet` = ? ;", 'fleets', $end);
                    // A defender viewing the destroyed moon is moved to the planet.
                    if ($TargetUser['current_planet'] == $TargetPlanet['id']) {
                        $Planet = Database::fetch("SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = '1';", 'planets', $end);
                        Database::query('UPDATE {{table}} SET `current_planet` = ? WHERE universe_id = {{universe}} AND `id` = ? ;', 'users', [$Planet['id'], $TargetUserID]);
                    }
                } else {
                    // The moon survived: the death stars may be lost.
                    $chance2 = (int) round(min(100.0, sqrt($diameter) / 2));
                    $deathStarLossChance = Language::format($lang['sys_destruc_rip'], ['chance' => $chance2]);
                    if (mt_rand(0, 100) <= $chance2) {
                        (new ScoreChange())->unitSet($CurrentSet, -1)->apply((int) $CurrentUser['id']);
                        $finalMessage = $lang['sys_destruc_echec'];
                        Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
                        // Nothing comes home, even when the fleet is already due back.
                        $battle['lost'] = true;
                    } else {
                        $finalMessage = $lang['sys_destruc_null'];
                    }
                }
            }
            $destructionIntro = Language::format($lang['sys_destruc_mess'], [
                'origin' => Html::escape($DepPlanet['name']),
                'galaxy' => (int) $FleetRow['fleet_start_galaxy'],
                'system' => (int) $FleetRow['fleet_start_system'],
                'planet' => (int) $FleetRow['fleet_start_planet'],
                'targetGalaxy' => (int) $end[0],
                'targetSystem' => (int) $end[1],
                'targetPlanet' => (int) $end[2],
            ]);
            // Moon destruction missions do not plunder.
            AttackMission::updateTarget($battle, ['metal' => 0, 'crystal' => 0, 'deuterium_amount' => 0]);
            // Moon formation from the debris.
            $FleetDebris = $debris['metal'] + $debris['crystal'];
            $DebrisField = [
                Language::format($lang['sys_attacker_lostunits'], ['losses' => $debris['attacker']]), Language::format($lang['sys_defender_lostunits'], ['losses' => $debris['defender']]),
                Language::format($lang['sys_gcdrunits'], [
                    'metal' => $debris['metal'],
                    'metalLabel' => $lang['Metal'],
                    'crystal' => $debris['crystal'],
                    'crystalLabel' => $lang['Crystal'],
                ]),
            ];
            $MoonChance = $FleetDebris > 2000000 ? 20 : $FleetDebris / 100000;
            $UserChance = $FleetDebris < 100000 ? 0 : mt_rand(1, 100);
            if (($UserChance > 0) and ($UserChance <= $MoonChance) and !AttackMission::targetHasMoon($FleetRow)) {
                PlanetFactory::createMoon($FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $TargetUserID, $FleetRow['fleet_start_time'], '', $MoonChance);
            }
            // Lines after the rounds, one per line of the report.
            $lines = match ($FleetResult) {
                'a' => [$lang['sys_attacker_won'], ...$DebrisField, $destructionIntro, $lang['sys_destruc_mess1'] . $finalMessage, $moonDestructionChance, $deathStarLossChance],
                'r' => [$lang['sys_both_won'], ...$DebrisField, $destructionIntro, $lang['sys_destruc_stop']],
                'w' => [$lang['sys_defender_won'], ...$DebrisField, $destructionIntro, $lang['sys_destruc_stop']],
                default => [],
            };
            if ($FleetResult == 'w') {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
            }
            $rid = AttackMission::saveReport($battle, 'sys_destruc_title', $lines);
            // Report summaries for the attacker and the defender.
            $coordinates = implode(':', $end);
            $report = CombatReport::summary($rid, CombatReport::color((string) $FleetResult), $lang['sys_mess_destruc_report'], $coordinates, $battle['result']->lostContact() ? null : [
                'attacker_losses' => $debris['attacker'], 'defender_losses' => $debris['defender'], 'debris_metal' => $debris['metal'],
                'debris_crystal' => $debris['crystal'],
            ]);
            Database::query("UPDATE {{table}} SET `fleet_amount` = ?, `fleet_array` = ?, `fleet_mess` = '1' WHERE universe_id = {{universe}} AND fleet_id = ? LIMIT 1 ;", 'fleets', [$battle['amount'], $battle['array'], $FleetRow['fleet_id']]);
            Mailbox::send($CurrentUser['id'], '', $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_destruc_report'], $report);
            $report2 = CombatReport::summary($rid, CombatReport::color((string) $FleetResult, true), $lang['sys_mess_destruc_report'], $coordinates);
            Mailbox::send($TargetUserID, '', $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_destruc_report'], $report2);
        }
        AttackMission::returnHome($FleetRow, $battle);
    }
}
