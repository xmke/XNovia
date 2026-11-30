<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Database;
use PDO;
use Xmke\Xnova\Game\Element;

/**
 * Try to destroy a moon with death stars.
 */
final class MoonDestructionMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
       global $user, $pricelist, $lang, $resource, $CombatCaps, $game_config;

       includeLang('system');

       if ($FleetRow['fleet_start_time'] <= time()) {
          if ($FleetRow['fleet_mess'] == 0) {
             if (!isset($CombatCaps[202]['sd'])) {
                message("<font color=\"red\">". $lang['sys_no_vars'] ."</font>", $lang['sys_error'], "fleet.php", 2);
                return;
             }

             $QryTargetPlanet  = "SELECT * FROM {{table}} ";
             $QryTargetPlanet .= "WHERE ";
             $QryTargetPlanet .= "`galaxy` = ? AND ";
             $QryTargetPlanet .= "`system` = ? AND ";
             $QryTargetPlanet .= "`planet` = ? AND ";
             $QryTargetPlanet .= "`planet_type` = ?;";
             $TargetPlanet     = Database::fetch($QryTargetPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);

             $TargetUserID     = $TargetPlanet['id_owner'];
             $QryDepPlanet  = "SELECT * FROM {{table}} ";
             $QryDepPlanet .= "WHERE ";
             $QryDepPlanet .= "`galaxy` = ? AND ";
             $QryDepPlanet .= "`system` = ? AND ";
             $QryDepPlanet .= "`planet` = ? AND ";
             $QryDepPlanet .= "`planet_type` = ?;";
             $DepPlanet     = Database::fetch($QryDepPlanet, 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_start_type']]);
             $DepName     = $DepPlanet['name'];

             $QryCurrentUser   = "SELECT * FROM {{table}} ";
             $QryCurrentUser  .= "WHERE ";
             $QryCurrentUser  .= "`id` = ?;";
             $CurrentUser      = Database::fetch($QryCurrentUser, 'users', [$FleetRow['fleet_owner']]);
             $CurrentUserID    = $CurrentUser['id'];

             $QryTargetUser    = "SELECT * FROM {{table}} ";
             $QryTargetUser   .= "WHERE ";
             $QryTargetUser   .= "`id` = ?;";
             $TargetUser       = Database::fetch($QryTargetUser, 'users', [$TargetUserID]);

             $QryTargetTech    = "SELECT ";
             $QryTargetTech   .= "`military_tech`, `defence_tech`, `shield_tech` ";
             $QryTargetTech   .= "FROM {{table}} ";
             $QryTargetTech   .= "WHERE ";
             $QryTargetTech   .= "`uid` = ?;";

             $TargetTechno     = Database::fetch($QryTargetTech, 'users_tech', [$TargetUserID]);

             $QryCurrentTech   = "SELECT ";
             $QryCurrentTech  .= "`military_tech`, `defence_tech`, `shield_tech` ";
             $QryCurrentTech  .= "FROM {{table}} ";
             $QryCurrentTech  .= "WHERE ";
             $QryCurrentTech  .= "`uid` = ?;";
             $CurrentTechno    = Database::fetch($QryCurrentTech, 'users_tech', [$CurrentUserID]);

             for ($SetItem = 200; $SetItem < 500; $SetItem++) {
                if ($TargetPlanet[$resource[$SetItem]] > 0) {
                   $TargetSet[$SetItem]['count'] = $TargetPlanet[$resource[$SetItem]];
                }
             }

             $TheFleet = explode(";", $FleetRow['fleet_array']);
             foreach($TheFleet as $a => $b) {
                if ($b != '') {
                   $a = explode(",", $b);
                   $CurrentSet[$a[0]]['count'] = $a[1];
                }
             }

             require_once(ROOT_PATH . 'includes/ResolveFleetCombat.php');

             // Start measuring combat processing time.
             $starttime = microtime(true);
             $combatResult        = ResolveFleetCombat($CurrentSet, $TargetSet, $CurrentTechno, $TargetTechno, $CurrentUser, $TargetUser);
             $totaltime    = (microtime(true) - $starttime);

             // Surviving attacker units
             $CurrentSet   = $combatResult["attacker"];
             // Surviving defender units
             $TargetSet    = $combatResult["defender"];
             // Battle result
             $FleetResult  = $combatResult["winner"];
             // Detailed combat report
             $combatRounds   = $combatResult["rounds"];
             // Short report (debris and lost units)
             $debris         = $combatResult["debris"];

             $FleetArray   = "";
             $FleetAmount  = 0;
             $FleetStorage = 0;

             foreach ($CurrentSet as $Ship => $Count) {
                $FleetStorage += $pricelist[$Ship]["capacity"] * $Count['count'];
                $FleetArray   .= $Ship.",".$Count['count'].";";
                $FleetAmount  += $Count['count'];
             }

             $TargetPlanetUpd = "";
             $TargetPlanetParams = [];
             foreach ($TargetSet ?? [] as $Ship => $Count) {
             	$TargetPlanetUpd .= Database::identifier($resource[$Ship]) . " = ?, ";
             	$TargetPlanetParams[] = $Count['count'];
             }

            if ($FleetResult == "a") {
                $ripCount = 0.;
                $supernovaCount = 0.;
                $gravitonLevel = 0.;
                if (isset($CurrentSet['214']) && isset($CurrentSet['214']['count'])) {
                    $ripCount = floatval($CurrentSet['214']['count']);
                }
                if (isset($CurrentSet['216']) && isset($CurrentSet['216']['count'])) {
                    $supernovaCount = floatval($CurrentSet['216']['count']);
                }
                if (isset($user[$resource[Element::ID_RESEARCH_GRAVITON_TECHNOLOGY]])) {
                    $gravitonLevel = floatval($user[$resource[Element::ID_RESEARCH_GRAVITON_TECHNOLOGY]]);
                }
                $destructionPower = $ripCount + ($supernovaCount * 4);
                $gravitonPower = 1 + pow(1 - $gravitonLevel, 2);

                $rawChances = pow(sqrt(1 / floatval($TargetPlanet['diameter'])) * $destructionPower * $gravitonPower, 2);
                $chances = (1 - (1 / ((2500 / floatval($game_config['game_speed'])) * pow(1 + $rawChances, 2)))) * .5;

                $roll = mt_rand(0, 100000000);
                $moonDestructionChance = sprintf($lang['sys_destruc_lune'], (int) ($chances * 100));
                if ($roll <= ($chance * 1000000)) {
                    $outcome = '1';
                    $finalMessage = $lang['sys_destruc_reussi'];

                    //Remove the moon from the planet, moon and galaxy tables in that order.
                    Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'planets', [$TargetPlanet['id']]);
                    $QryDeleteMoonRecord  = "UPDATE {{table}} SET ";
                    $QryDeleteMoonRecord .= "`destroyed` = '1' ";
                    $QryDeleteMoonRecord .= "WHERE ";
                    $QryDeleteMoonRecord .= "`galaxy` = ? AND ";
                    $QryDeleteMoonRecord .= "`system` = ? AND ";
                    $QryDeleteMoonRecord .= "`planet` = ? ";
                    $QryDeleteMoonRecord .= "LIMIT 1 ;";
                    Database::query($QryDeleteMoonRecord, 'moons', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

                    $QryResetGalaxyMoon  = "UPDATE {{table}} SET ";
                    $QryResetGalaxyMoon .= "`id_moon` = '0' ";
                    $QryResetGalaxyMoon .= "WHERE ";
                    $QryResetGalaxyMoon .= "`galaxy` = ? AND ";
                    $QryResetGalaxyMoon .= "`system` = ? AND ";
                    $QryResetGalaxyMoon .= "`planet` = ? ";
                    $QryResetGalaxyMoon .= "LIMIT 1 ;";
                    //$Qrydestructionlune2 .= ";";

                    Database::query($QryResetGalaxyMoon, 'galaxy', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
                    //Redirect incoming fleets to the planet after the moon is destroyed.
                    $QryDetFleets1  = "UPDATE {{table}} SET ";
                    $QryDetFleets1 .= "`fleet_start_type` = '1' ";
                    $QryDetFleets1 .= "WHERE ";
                    $QryDetFleets1 .= "`fleet_start_galaxy` = ? AND ";
                    $QryDetFleets1 .= "`fleet_start_system` = ? AND ";
                    $QryDetFleets1 .= "`fleet_start_planet` = ? ";
                    $QryDetFleets1 .= ";";
                    Database::query($QryDetFleets1, 'fleets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

                    $QryDetFleets2  = "UPDATE {{table}} SET ";
                    $QryDetFleets2 .= "`fleet_end_type` = '1' ";
                    $QryDetFleets2 .= "WHERE ";
                    $QryDetFleets2 .= "`fleet_end_galaxy` = ? AND ";
                    $QryDetFleets2 .= "`fleet_end_system` = ? AND ";
                    $QryDetFleets2 .= "`fleet_end_planet` = ? ";
                    $QryDetFleets2 .= ";";
                    Database::query($QryDetFleets2, 'fleets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);

                    // If the defender is viewing the destroyed moon, switch the view to the planet
                    if ($TargetUser['current_planet'] == $TargetPlanet['id']){
                    $QryPlanet  = "SELECT * FROM {{table}} ";

                    $QryPlanet .= "WHERE ";
                    $QryPlanet .= "`galaxy` = ? AND ";
                    $QryPlanet .= "`system` = ? AND ";
                    $QryPlanet .= "`planet` = ? AND ";
                    $QryPlanet .= "`planet_type` = '1';";
                    $Planet     = Database::fetch($QryPlanet, 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
                    $IDPlanet     = $Planet['id'];

                    $QryResetCurrentPlanet  = "UPDATE {{table}} SET ";
                    $QryResetCurrentPlanet .= "`current_planet` = ? ";
                    $QryResetCurrentPlanet .= "WHERE ";
                    $QryResetCurrentPlanet .= "`id` = ? ";
                    $QryResetCurrentPlanet .= ";";

                    Database::query($QryResetCurrentPlanet, 'users', [$IDPlanet, $TargetUserID]);
                }
            } else {
                $outcome = '0';
            }// The moon survived

            // If the moon survives, calculate the chance that the Deathstars are destroyed.
            $destructionrip = (1 - (1 / pow($TargetPlanet['diameter'], 1 / 4))) * .5;

            // Roll for the moon destruction
            $chance2 = round($destructionrip * 100); // In percent
            if ($outcome == 0) {
                $roll2 = mt_rand(0, 100);
                $deathStarLossChance = sprintf($lang['sys_destruc_rip'], $chance2);

                if ($roll2 <= $chance2) {
                    $outcome2 = ' detruite 1'; // RIP detruite
                    $finalMessage = $lang['sys_destruc_echec'];
                    Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?;', 'fleets', [$FleetRow["fleet_id"]]);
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

             $QryUpdateTarget .= "`metal` = `metal` - ?, ";

             $QryUpdateTarget .= "`crystal` = `crystal` - ?, ";

             $QryUpdateTarget .= "`deuterium` = `deuterium` - ? ";

             $QryUpdateTarget .= "WHERE ";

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

             $QryUpdateGalaxy .= "WHERE ";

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

                $TargetPlanetName = CreateOneMoonRecord ( $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $TargetUserID, $FleetRow['fleet_start_time'], '', $MoonChance );

                $GottenMoon       = sprintf ($lang['sys_moonbuilt'], $TargetPlanetName, $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);

             } elseif ($UserChance = 0 or $UserChance > $MoonChance) {

                $GottenMoon = "";

             }

             $AttackDate        = date("r", $FleetRow["fleet_start_time"]);

             $title             = sprintf ($lang['sys_destruc_title'], $AttackDate);

             $report            = "<center><table><tr><td>". $title ."<br />";

             $defenderDestroyed        = false;

             $attackerDestroyed     = 0;

             $AttackTechnology['A'] = $CurrentTechno["military_tech"] * 10;

             $AttackTechnology['B'] = $CurrentTechno["defence_tech"] * 10;

             $AttackTechnology['C'] = $CurrentTechno["shield_tech"] * 10;

             $AttackerData      = sprintf ($lang['sys_attack_attacker_pos'], $CurrentUser["username"], $FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'] );

             $AttackerTech      = sprintf ($lang['sys_attack_techologies'], $AttackTechnology['A'], $AttackTechnology['B'], $AttackTechnology['C']);

             $DefendTechnology['A'] = $TargetTechno["military_tech"] * 10;

             $DefendTechnology['B'] = $TargetTechno["defence_tech"] * 10;

             $DefendTechnology['C'] = $TargetTechno["shield_tech"] * 10;

             $DefenderData      = sprintf ($lang['sys_attack_defender_pos'], $TargetUser["username"], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'] );

             $DefenderTech      = sprintf ($lang['sys_attack_techologies'], $DefendTechnology['A'], $DefendTechnology['B'], $DefendTechnology['C']);

             foreach ($combatRounds as $a => $b) {

                $report .= "<table border=1 width=100%><tr><th><br /><center>".$AttackerData."<br />".$AttackerTech."<table border=1>";

                if ($b["attacker"]['count'] > 0) {

                   $report1 = "<tr><th>".$lang['sys_ship_type']."</th>";

                   $report2 = "<tr><th>".$lang['sys_ship_count']."</th>";

                   $report3 = "<tr><th>".$lang['sys_ship_weapon']."</th>";

                   $report4 = "<tr><th>".$lang['sys_ship_shield']."</th>";

                   $report5 = "<tr><th>".$lang['sys_ship_armour']."</th>";

                   foreach ($b["attacker"] as $Ship => $Data) {

                      if (is_numeric($Ship)) {

                         if ($Data['count'] > 0) {

                            $report1 .= "<th>". $lang["tech_rc"][$Ship] ."</th>";

                            $report2 .= "<th>". $Data['count'] ."</th>";

                            $report3 .= "<th>". round($Data["attack"]   / $Data['count']) ."</th>";

                            $report4 .= "<th>". round($Data["shield"] / $Data['count']) ."</th>";

                            $report5 .= "<th>". round($Data["armor"] / $Data['count']) ."</th>";

                         }

                      }

                   }

                   $report1 .= "</tr>";

                   $report2 .= "</tr>";

                   $report3 .= "</tr>";

                   $report4 .= "</tr>";

                   $report5 .= "</tr>";

                   $report .= $report1 . $report2 . $report3 . $report4 . $report5;

                } else {

                   if ($a == 2) {

                      $attackerDestroyed = 1;

                   }

                   $defenderDestroyed = true;

                   $report .= "<br />". $lang['sys_destroyed'];

                }

                $report .= "</table></center></th></tr></table>";

                $report .= "<table border=1 width=100%><tr><th><br /><center>".$DefenderData."<br />".$DefenderTech."<table border=1>";

                if ($b["defender"]['count'] > 0) {

                   $report1 = "<tr><th>".$lang['sys_ship_type']."</th>";

                   $report2 = "<tr><th>".$lang['sys_ship_count']."</th>";

                   $report3 = "<tr><th>".$lang['sys_ship_weapon']."</th>";

                   $report4 = "<tr><th>".$lang['sys_ship_shield']."</th>";

                   $report5 = "<tr><th>".$lang['sys_ship_armour']."</th>";

                   foreach ($b["defender"] as $Ship => $Data) {

                      if (is_numeric($Ship)) {

                         if ($Data['count'] > 0) {

                            $report1 .= "<th>". $lang["tech_rc"][$Ship] ."</th>";

                            $report2 .= "<th>". $Data['count'] ."</th>";

                            $report3 .= "<th>". round($Data["attack"]   / $Data['count']) ."</th>";

                            $report4 .= "<th>". round($Data["shield"] / $Data['count']) ."</th>";

                            $report5 .= "<th>". round($Data["armor"] / $Data['count']) ."</th>";

                         }

                      }

                   }

                   $report1 .= "</tr>";

                   $report2 .= "</tr>";

                   $report3 .= "</tr>";

                   $report4 .= "</tr>";

                   $report5 .= "</tr>";

                   $report .= $report1 . $report2 . $report3 . $report4 . $report5;

                } else {

                   $defenderDestroyed = true;

                   $report .= "<br />". $lang['sys_destroyed'];

                }
                $report .= "</table></center></th></tr></table>";

                if (($defenderDestroyed == false) and !($a == 8)) {
                   $AttackWaveStat    = sprintf ($lang['sys_attack_attack_wave'], floor($b["attacker"]["attack"]), floor($b["defender"]["shield"]));
                   $DefendWaveStat    = sprintf ($lang['sys_attack_defend_wave'], floor($b["defender"]["attack"]), floor($b["attacker"]["shield"]));
                   $report           .= "<br /><center>".$AttackWaveStat."<br />".$DefendWaveStat."</center>";
                }
             }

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
                   Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?;', 'fleets', [$FleetRow["fleet_id"]]);
                   break;

                default:
                   break;
             }

             $SimMessage        = sprintf($lang['sys_rapport_build_time'], $totaltime);
             $report           .= $SimMessage ."</table>";

             $rid = md5($report);
             $QryInsertRapport  = "INSERT INTO {{table}} SET ";
             $QryInsertRapport .= "`time` = UNIX_TIMESTAMP(), ";
             $QryInsertRapport .= "`id_owner1` = ?, ";
             $QryInsertRapport .= "`id_owner2` = ?, ";
             $QryInsertRapport .= "`rid` = ?, ";
             $QryInsertRapport .= "`attacker_destroyed` = ?, ";
             $QryInsertRapport .= "`report` = ?;";
             Database::query($QryInsertRapport, 'combat_reports', [$FleetRow['fleet_owner'], $TargetUserID, $rid, $attackerDestroyed, addslashes ( $report )]);

             // Set the report summary colors for the attacker.
             $report  = "<a href # OnClick=\"f( 'combat_report.php?report=". $rid ."', '');\" >";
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
             $QryUpdateFleet .= "WHERE fleet_id = ? ";
             $QryUpdateFleet .= "LIMIT 1 ;";

             Database::query($QryUpdateFleet, 'fleets', [$FleetAmount, $FleetArray, $FleetRow['fleet_id']]);
             SendSimpleMessage ( $CurrentUserID, '', $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_destruc_report'], $report );
             // Set the report summary colors for the defender.
             $report2  = "<a href # OnClick=\"f( 'combat_report.php?report=". $rid ."', '');\" >";
             $report2 .= "<center>";

             if ($FleetResult == "a") {
                $report2 .= "<font color=\"red\">";
             } elseif ($FleetResult == "r") {
                $report2 .= "<font color=\"orange\">";
             } elseif ($FleetResult == "w") {
                $report2 .= "<font color=\"green\">";
             }

             $report2 .= $lang['sys_mess_destruc_report'] ." [". $FleetRow['fleet_end_galaxy'] .":". $FleetRow['fleet_end_system'] .":". $FleetRow['fleet_end_planet'] ."] </font></a><br /><br />";
             SendSimpleMessage ( $TargetUserID, '', $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_destruc_report'], $report2 );
          }

    			// Fleet return (whatever survived)
    			if ($FleetRow['fleet_end_time'] <= time()) {
    				Database::query('DELETE FROM {{table}} WHERE `fleet_id` = ?', 'fleets', [$FleetRow["fleet_id"]]);
    				if (!($FleetResult == "w")) {
    					if (!is_null($CurrentSet)) {
    						$FleetRow['fleet_array'] = BuildFleetArray(array_map(static fn ($unit) => $unit['count'], $CurrentSet));
    					}
    					RestoreFleetToPlanet($FleetRow, true);
    				}
    			}
       }
    }
}
