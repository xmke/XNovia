<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Score\ScoreChange;
use Xmke\Xnova\Game\Combat\BattleEngine;
use Xmke\Xnova\Game\Combat\CombatReport;
use Xmke\Xnova\Game\Combat\CombatTechnology;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Fleet\FleetArrival;

/**
 * Try to destroy a moon with death stars.
 */
final class MoonDestructionMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
       global $pricelist, $lang, $resource, $CombatCaps, $game_config;

       $FleetResult = null;
       $CurrentSet = null;

       Language::load('system');

       if ($FleetRow['fleet_start_time'] <= time()) {
          if ($FleetRow['fleet_mess'] == 0) {
             if (!isset($CombatCaps[202]['sd'])) {
                Page::message("<font color=\"red\">". $lang['sys_no_vars'] ."</font>", $lang['sys_error']);
                return;
             }

             $QryTargetPlanet  = "SELECT * FROM {{table}} ";
             $QryTargetPlanet .= "WHERE universe_id = {{universe}} AND ";
             $QryTargetPlanet .= "`galaxy` = ? AND ";
             $QryTargetPlanet .= "`system` = ? AND ";
             $QryTargetPlanet .= "`planet` = ? AND ";
             $QryTargetPlanet .= "`planet_type` = ?;";
             $TargetPlanet     = Database::fetch($QryTargetPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);

             $TargetUserID     = $TargetPlanet['id_owner'];
             $QryDepPlanet  = "SELECT * FROM {{table}} ";
             $QryDepPlanet .= "WHERE universe_id = {{universe}} AND ";
             $QryDepPlanet .= "`galaxy` = ? AND ";
             $QryDepPlanet .= "`system` = ? AND ";
             $QryDepPlanet .= "`planet` = ? AND ";
             $QryDepPlanet .= "`planet_type` = ?;";
             $DepPlanet     = Database::fetch($QryDepPlanet, 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_start_type']]);
             $DepName     = Html::escape($DepPlanet['name']);

             $QryCurrentUser   = "SELECT * FROM {{table}} ";
             $QryCurrentUser  .= "WHERE universe_id = {{universe}} AND ";
             $QryCurrentUser  .= "`id` = ?;";
             $CurrentUser      = Database::fetch($QryCurrentUser, 'users', [$FleetRow['fleet_owner']]);
             $CurrentUserID    = $CurrentUser['id'];

             $QryTargetUser    = "SELECT * FROM {{table}} ";
             $QryTargetUser   .= "WHERE universe_id = {{universe}} AND ";
             $QryTargetUser   .= "`id` = ?;";
             $TargetUser       = Database::fetch($QryTargetUser, 'users', [$TargetUserID]);

             $QryTargetTech    = "SELECT ";
             $QryTargetTech   .= "`military_tech`, `defence_tech`, `shield_tech` ";
             $QryTargetTech   .= "FROM {{table}} ";
             $QryTargetTech   .= "WHERE universe_id = {{universe}} AND ";
             $QryTargetTech   .= "`uid` = ?;";

             $TargetTechno     = Database::fetch($QryTargetTech, 'users_tech', [$TargetUserID]);

             $QryCurrentTech   = "SELECT ";
             $QryCurrentTech  .= "`military_tech`, `defence_tech`, `shield_tech` ";
             $QryCurrentTech  .= "FROM {{table}} ";
             $QryCurrentTech  .= "WHERE universe_id = {{universe}} AND ";
             $QryCurrentTech  .= "`uid` = ?;";
             $CurrentTechno    = Database::fetch($QryCurrentTech, 'users_tech', [$CurrentUserID]);

             $defenderUnits = [];
             for ($SetItem = 200; $SetItem < 500; $SetItem++) {
                if (isset($resource[$SetItem]) && ($TargetPlanet[$resource[$SetItem]] ?? 0) > 0) {
                   $defenderUnits[$SetItem] = (int) $TargetPlanet[$resource[$SetItem]];
                }
             }
             $attackerUnits = FleetArray::decode($FleetRow['fleet_array'], GameData::elementsOfType(Element::TYPE_SHIP));

             $starttime = microtime(true);
             $combatResult = (new BattleEngine((float) $game_config['fleet_debris_percentage'] / 100, (float) $game_config['defense_debris_percentage'] / 100))->fight(
                $attackerUnits,
                CombatTechnology::fromPlayer($CurrentTechno, $CurrentUser)
                        ->withAttackBonus(\Xmke\Xnova\Game\Fleet\FleetCommanders::bonus(\Xmke\Xnova\Game\Fleet\FleetCommanders::forFleet((int) $FleetRow['fleet_id']))['attack']),
                $defenderUnits,
                CombatTechnology::fromPlayer($TargetTechno, $TargetUser),
             );
             $totaltime    = (microtime(true) - $starttime);
             $CurrentSet   = array_filter($combatResult->attackerSurvivors);
             $TargetSet    = $combatResult->defenderSurvivors;
             $FleetResult  = $combatResult->outcome->value;
             // Units destroyed in the battle (defenses repaired afterwards are not lost).
             (new ScoreChange())->losses($attackerUnits, $combatResult->attackerSurvivors)->apply((int) $CurrentUserID);
             // Insured fleet: part of the ships destroyed is refunded.
             \Xmke\Xnova\Game\Fleet\FleetInsurance::claim($FleetRow, $attackerUnits, $combatResult->attackerSurvivors, (int) $FleetRow['fleet_start_time']);
             // Commander of the fleet: experience, or death or capture with the fleet.
             \Xmke\Xnova\Game\Fleet\FleetCommanders::afterCombat($FleetRow, $combatResult->attackerSurvivors, (string) $FleetResult, (float) $combatResult->defenderLosses, (int) $TargetUserID, (int) $FleetRow['fleet_start_time']);
             (new ScoreChange())->losses($defenderUnits, $combatResult->defenderSurvivors)->apply((int) $TargetUserID);
             $debris       = [
                'metal' => $combatResult->debrisMetal,
                'crystal' => $combatResult->debrisCrystal,
                'attacker' => $combatResult->attackerLosses,
                'defender' => $combatResult->defenderLosses,
             ];
             // Moon destruction missions do not plunder.
             $Mining = ['metal' => 0, 'crystal' => 0, 'deuterium_amount' => 0];
             $moonDestructionChance = $deathStarLossChance = $finalMessage = '';

             $FleetArray   = "";
             $FleetAmount  = 0;
             $FleetStorage = 0;

             foreach ($CurrentSet as $Ship => $Count) {
                $FleetStorage += $pricelist[$Ship]["capacity"] * $Count;
                $FleetArray   .= $Ship.",".$Count.";";
                $FleetAmount  += $Count;
             }

             $TargetPlanetUpd = "";
             $TargetPlanetParams = [];
             foreach ($TargetSet as $Ship => $Count) {
                $TargetPlanetUpd .= Database::identifier($resource[$Ship]) . " = ?, ";
                // Shield domes are ENUM('0', '1') columns.
                $TargetPlanetParams[] = (string) $Count;
             }

            if ($FleetResult == "a") {
                // A supernova counts as four death stars.
                $destructionPower = ($CurrentSet[Element::ID_SHIP_DEATH_STAR] ?? 0) + 4 * ($CurrentSet[Element::ID_SHIP_SUPERNOVA] ?? 0);
                $diameter = max(1.0, (float) $TargetPlanet['diameter']);
                $chances = max(0.0, min(100.0, (100 - sqrt($diameter)) * sqrt($destructionPower)));
                $moonDestructionChance = sprintf($lang['sys_destruc_lune'], (int) $chances);
                $roll = mt_rand(1, 10000) / 100;
                if ($roll <= $chances) {
                    $outcome = '1';
                    $finalMessage = $lang['sys_destruc_reussi'];

                    //Remove the moon from the planet, moon and galaxy tables in that order.
                    Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$TargetPlanet['id']]);
                    // The defender loses the moon's buildings and whatever survived the battle on it.
                    $remainingMoon = $TargetPlanet;
                    foreach ($TargetSet as $unit => $count) {
                        $remainingMoon[$resource[$unit]] = $count;
                    }
                    (new ScoreChange())->planet($remainingMoon, -1)->apply((int) $TargetUserID);
                    $QryDeleteMoonRecord  = "UPDATE {{table}} SET ";
                    $QryDeleteMoonRecord .= "`destroyed` = '1' ";
                    $QryDeleteMoonRecord .= "WHERE universe_id = {{universe}} AND ";
                    $QryDeleteMoonRecord .= "`galaxy` = ? AND ";
                    $QryDeleteMoonRecord .= "`system` = ? AND ";
                    $QryDeleteMoonRecord .= "`planet` = ? ";
                    $QryDeleteMoonRecord .= "LIMIT 1 ;";
                    Database::query($QryDeleteMoonRecord, 'moons', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

                    $QryResetGalaxyMoon  = "UPDATE {{table}} SET ";
                    $QryResetGalaxyMoon .= "`id_moon` = '0' ";
                    $QryResetGalaxyMoon .= "WHERE universe_id = {{universe}} AND ";
                    $QryResetGalaxyMoon .= "`galaxy` = ? AND ";
                    $QryResetGalaxyMoon .= "`system` = ? AND ";
                    $QryResetGalaxyMoon .= "`planet` = ? ";
                    $QryResetGalaxyMoon .= "LIMIT 1 ;";
                    //$Qrydestructionlune2 .= ";";

                    Database::query($QryResetGalaxyMoon, 'galaxy', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
                    //Redirect incoming fleets to the planet after the moon is destroyed.
                    $QryDetFleets1  = "UPDATE {{table}} SET ";
                    $QryDetFleets1 .= "`fleet_start_type` = '1' ";
                    $QryDetFleets1 .= "WHERE universe_id = {{universe}} AND ";
                    $QryDetFleets1 .= "`fleet_start_galaxy` = ? AND ";
                    $QryDetFleets1 .= "`fleet_start_system` = ? AND ";
                    $QryDetFleets1 .= "`fleet_start_planet` = ? ";
                    $QryDetFleets1 .= ";";
                    Database::query($QryDetFleets1, 'fleets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

                    $QryDetFleets2  = "UPDATE {{table}} SET ";
                    $QryDetFleets2 .= "`fleet_end_type` = '1' ";
                    $QryDetFleets2 .= "WHERE universe_id = {{universe}} AND ";
                    $QryDetFleets2 .= "`fleet_end_galaxy` = ? AND ";
                    $QryDetFleets2 .= "`fleet_end_system` = ? AND ";
                    $QryDetFleets2 .= "`fleet_end_planet` = ? ";
                    $QryDetFleets2 .= ";";
                    Database::query($QryDetFleets2, 'fleets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

                    // If the defender is viewing the destroyed moon, switch the view to the planet
                    if ($TargetUser['current_planet'] == $TargetPlanet['id']){
                    $QryPlanet  = "SELECT * FROM {{table}} ";

                    $QryPlanet .= "WHERE universe_id = {{universe}} AND ";
                    $QryPlanet .= "`galaxy` = ? AND ";
                    $QryPlanet .= "`system` = ? AND ";
                    $QryPlanet .= "`planet` = ? AND ";
                    $QryPlanet .= "`planet_type` = '1';";
                    $Planet     = Database::fetch($QryPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
                    $IDPlanet     = $Planet['id'];

                    $QryResetCurrentPlanet  = "UPDATE {{table}} SET ";
                    $QryResetCurrentPlanet .= "`current_planet` = ? ";
                    $QryResetCurrentPlanet .= "WHERE universe_id = {{universe}} AND ";
                    $QryResetCurrentPlanet .= "`id` = ? ";
                    $QryResetCurrentPlanet .= ";";

                    Database::query($QryResetCurrentPlanet, 'users', [$IDPlanet, $TargetUserID]);
                }
            } else {
                $outcome = '0';
            }// The moon survived

            // If the moon survives, calculate the chance that the Deathstars are destroyed.
            $chance2 = (int) round(min(100.0, sqrt($diameter) / 2)); // In percent
            if ($outcome == 0) {
                $roll2 = mt_rand(0, 100);
                $deathStarLossChance = sprintf($lang['sys_destruc_rip'], $chance2);

                if ($roll2 <= $chance2) {
                    $outcome2 = ' detruite 1'; // RIP detruite
                    (new ScoreChange())->unitSet($CurrentSet, -1)->apply((int) $CurrentUserID);
                    $finalMessage = $lang['sys_destruc_echec'];
                    Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow["fleet_id"]]);
                }
             else          {
                          $outcome2 = 'sauvees 0'; // The death stars survived
                $finalMessage = $lang['sys_destruc_null'];
                }}
             //fin
             }

             $destructionIntro       = sprintf ($lang['sys_destruc_mess'], $DepName , $FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);

             // Update the attacked planet.

             $QryUpdateTarget  = "UPDATE {{table}} SET ";

             $QryUpdateTarget .= $TargetPlanetUpd;

             $QryUpdateTarget .= "`metal` = GREATEST(`metal` - ?, 0), ";

             $QryUpdateTarget .= "`crystal` = GREATEST(`crystal` - ?, 0), ";

             $QryUpdateTarget .= "`deuterium` = GREATEST(`deuterium` - ?, 0) ";

             $QryUpdateTarget .= "WHERE universe_id = {{universe}} AND ";

             $QryUpdateTarget .= "`galaxy` = ? AND ";

             $QryUpdateTarget .= "`system` = ? AND ";

             $QryUpdateTarget .= "`planet` = ? AND ";

             $QryUpdateTarget .= "`planet_type` = ? ";

             $QryUpdateTarget .= "LIMIT 1;";

             Database::query($QryUpdateTarget, 'planets', [...$TargetPlanetParams, $Mining['metal'], $Mining['crystal'], $Mining['deuterium_amount'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);

             // Update the debris field at the attacked planet.

             $QryUpdateGalaxy  = "UPDATE {{table}} SET ";

             $QryUpdateGalaxy .= "`metal` = `metal` + ?, ";

             $QryUpdateGalaxy .= "`crystal` = `crystal` + ? ";

             $QryUpdateGalaxy .= "WHERE universe_id = {{universe}} AND ";

             $QryUpdateGalaxy .= "`galaxy` = ? AND ";

             $QryUpdateGalaxy .= "`system` = ? AND ";

             $QryUpdateGalaxy .= "`planet` = ? ";

             $QryUpdateGalaxy .= "LIMIT 1;";

             Database::query($QryUpdateGalaxy, 'galaxy', [$debris['metal'], $debris['crystal'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

             // Calculate the chance of moon formation.

             $FleetDebris      = $debris['metal'] + $debris['crystal'];

             $StrAttackerUnits = sprintf ($lang['sys_attacker_lostunits'], $debris["attacker"]);

             $StrDefenderUnits = sprintf ($lang['sys_defender_lostunits'], $debris["defender"]);

             $StrRuins         = sprintf ($lang['sys_gcdrunits'], $debris["metal"], $lang['Metal'], $debris['crystal'], $lang['Crystal']);

             $DebrisField      = $StrAttackerUnits ."<br />". $StrDefenderUnits ."<br />". $StrRuins;

             $MoonChance       = $FleetDebris / 100000;

             if ($FleetDebris > 2000000) {

                $MoonChance = 20;

             }

             if ($FleetDebris < 100000) {

                $UserChance = 0;

                $ChanceMoon = "";

             } elseif ($FleetDebris >= 100000) {

                $UserChance = mt_rand(1, 100);

                $ChanceMoon       = sprintf ($lang['sys_moonproba'], $MoonChance);

             }

             if (($UserChance > 0) and ($UserChance <= $MoonChance) and $galenemyrow['id_moon'] == 0) {

                $TargetPlanetName = PlanetFactory::createMoon( $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $TargetUserID, $FleetRow['fleet_start_time'], '', $MoonChance );

                $GottenMoon       = sprintf ($lang['sys_moonbuilt'], $TargetPlanetName, $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);

             } elseif ($UserChance = 0 or $UserChance > $MoonChance) {

                $GottenMoon = "";

             }

             $AttackDate        = date("r", $FleetRow["fleet_start_time"]);
             $title             = sprintf ($lang['sys_destruc_title'], $AttackDate);
             $report            = "<center><table><tr><td>". $title ."<br />";
             $attackerDestroyed = (int) (array_sum($combatResult->attackerSurvivors) === 0 && count($combatResult->rounds) <= 2);
             $AttackerData      = sprintf ($lang['sys_attack_attacker_pos'], Html::escape($CurrentUser["username"]), $FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'] );
             $DefenderData      = sprintf ($lang['sys_attack_defender_pos'], Html::escape($TargetUser["username"]), $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'] );
             $report           .= (new CombatReport($combatResult, $AttackerData, $DefenderData))->rounds();

             switch ($FleetResult) {
                case "a":
                   $report           .= $lang['sys_attacker_won'] ."<br />";
                   $report           .= $DebrisField ."<br />";
                   $report           .= $destructionIntro ."<br />";
                   $report           .= $lang['sys_destruc_mess1'];
                   $report           .= $finalMessage ."<br />";
                   $report           .= $moonDestructionChance ."<br />";
                   $report           .= $deathStarLossChance ."<br />";
                   break;

                case "r":
                   $report           .= $lang['sys_both_won'] ."<br />";
                   $report           .= $DebrisField ."<br />";
                   $report           .= $destructionIntro ."<br />";
                   $report           .= $lang['sys_destruc_stop'] ."<br />";
                   break;

                case "w":
                   $report           .= $lang['sys_defender_won'] ."<br />";
                   $report           .= $DebrisField ."<br />";
                   $report           .= $destructionIntro ."<br />";
                   $report           .= $lang['sys_destruc_stop'] ."<br />";
                   Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow["fleet_id"]]);
                   break;

                default:
                   break;
             }

             $SimMessage        = sprintf($lang['sys_rapport_build_time'], $totaltime);
             $report           .= $SimMessage ."</table>";

             $rid = md5($report);
             $QryInsertRapport  = "INSERT INTO {{table}} SET universe_id = {{universe}}, ";
             $QryInsertRapport .= "`time` = UNIX_TIMESTAMP(), ";
             $QryInsertRapport .= "`id_owner1` = ?, ";
             $QryInsertRapport .= "`id_owner2` = ?, ";
             $QryInsertRapport .= "`rid` = ?, ";
             $QryInsertRapport .= "`attacker_destroyed` = ?, ";
             $QryInsertRapport .= "`report` = ?;";
             Database::query($QryInsertRapport, 'combat_reports', [$FleetRow['fleet_owner'], $TargetUserID, $rid, $attackerDestroyed, addslashes ( $report )]);

             // Set the report summary colors for the attacker.
             $report  = "<a href=\"index.php?page=combat_report&report=". $rid ."\" data-click=\"popup\">";
             $report .= "<center>";

             if ($FleetResult == "a") {
                 $report .= "<font color=\"green\">";
             } elseif ($FleetResult == "r") {
                 $report .= "<font color=\"orange\">";
             } elseif ($FleetResult == "w") {
                 $report .= "<font color=\"red\">";
             }

             $report .= $lang['sys_mess_destruc_report'] ." [". $FleetRow['fleet_end_galaxy'] .":". $FleetRow['fleet_end_system'] .":". $FleetRow['fleet_end_planet'] ."] </font></a><br /><br />";
             $report .= "<font color=\"red\">". $lang['sys_perte_attaquant'] .": ". $debris["attacker"] ."</font>";
             $report .= "<font color=\"green\">   ". $lang['sys_defender_losses'] .":". $debris["defender"] ."</font><br />" ;
             $report .= $lang['sys_debris'] ." ". $lang['Metal'] .":<font color=\"#adaead\">". $debris['metal'] ."</font>   ". $lang['Crystal'] .":<font color=\"#ef51ef\">". $debris['crystal'] ."</font><br /></center>";

             $QryUpdateFleet  = "UPDATE {{table}} SET ";
             $QryUpdateFleet .= "`fleet_amount` = ?, ";
             $QryUpdateFleet .= "`fleet_array` = ?, ";
             $QryUpdateFleet .= "`fleet_mess` = '1' ";
             $QryUpdateFleet .= "WHERE universe_id = {{universe}} AND fleet_id = ? ";
             $QryUpdateFleet .= "LIMIT 1 ;";

             Database::query($QryUpdateFleet, 'fleets', [$FleetAmount, $FleetArray, $FleetRow['fleet_id']]);
             Mailbox::send( $CurrentUserID, '', $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_destruc_report'], $report );
             // Set the report summary colors for the defender.
             $report2  = "<a href=\"index.php?page=combat_report&report=". $rid ."\" data-click=\"popup\">";
             $report2 .= "<center>";

             if ($FleetResult == "a") {
                $report2 .= "<font color=\"red\">";
             } elseif ($FleetResult == "r") {
                $report2 .= "<font color=\"orange\">";
             } elseif ($FleetResult == "w") {
                $report2 .= "<font color=\"green\">";
             }

             $report2 .= $lang['sys_mess_destruc_report'] ." [". $FleetRow['fleet_end_galaxy'] .":". $FleetRow['fleet_end_system'] .":". $FleetRow['fleet_end_planet'] ."] </font></a><br /><br />";
             Mailbox::send( $TargetUserID, '', $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_destruc_report'], $report2 );
          }

    			// Fleet return (whatever survived)
    			if ($FleetRow['fleet_end_time'] <= time()) {
    				Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    				if (!($FleetResult == "w")) {
    					if (!is_null($CurrentSet)) {
    						$FleetRow['fleet_array'] = FleetArray::encode($CurrentSet);
    					}
    					FleetArrival::restore($FleetRow, true);
    				}
    			}
       }
    }
}
