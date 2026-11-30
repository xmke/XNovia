<?php
/**
 * This file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

function MissionCaseDestruction($FleetRow)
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
         $QryTargetPlanet .= "`galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";
         $QryTargetPlanet .= "`system` = '". $FleetRow['fleet_end_system'] ."' AND ";
         $QryTargetPlanet .= "`planet` = '". $FleetRow['fleet_end_planet'] ."' AND ";
         $QryTargetPlanet .= "`planet_type` = '". $FleetRow['fleet_end_type'] ."';";
         $TargetPlanet     = doquery( $QryTargetPlanet, 'planets', true);

         $TargetUserID     = $TargetPlanet['id_owner'];
         $QryDepPlanet  = "SELECT * FROM {{table}} ";
         $QryDepPlanet .= "WHERE ";
         $QryDepPlanet .= "`galaxy` = '". $FleetRow['fleet_start_galaxy'] ."' AND ";
         $QryDepPlanet .= "`system` = '". $FleetRow['fleet_start_system'] ."' AND ";
         $QryDepPlanet .= "`planet` = '". $FleetRow['fleet_start_planet'] ."' AND ";
         $QryDepPlanet .= "`planet_type` = '". $FleetRow['fleet_start_type'] ."';";
         $DepPlanet     = doquery( $QryDepPlanet, 'planets', true);
         $DepName     = $DepPlanet['name'];

         $QryCurrentUser   = "SELECT * FROM {{table}} ";
         $QryCurrentUser  .= "WHERE ";
         $QryCurrentUser  .= "`id` = '". $FleetRow['fleet_owner'] ."';";
         $CurrentUser      = doquery($QryCurrentUser , 'users', true);
         $CurrentUserID    = $CurrentUser['id'];

         $QryTargetUser    = "SELECT * FROM {{table}} ";
         $QryTargetUser   .= "WHERE ";
         $QryTargetUser   .= "`id` = '". $TargetUserID ."';";
         $TargetUser       = doquery($QryTargetUser, 'users', true);

         $QryTargetTech    = "SELECT ";
         $QryTargetTech   .= "`military_tech`, `defence_tech`, `shield_tech` ";
         $QryTargetTech   .= "FROM {{table}} ";
         $QryTargetTech   .= "WHERE ";
         $QryTargetTech   .= "`uid` = '". $TargetUserID ."';";

         $TargetTechno     = doquery($QryTargetTech, 'users_tech', true);

         $QryCurrentTech   = "SELECT ";
         $QryCurrentTech  .= "`military_tech`, `defence_tech`, `shield_tech` ";
         $QryCurrentTech  .= "FROM {{table}} ";
         $QryCurrentTech  .= "WHERE ";
         $QryCurrentTech  .= "`uid` = '". $CurrentUserID ."';";
         $CurrentTechno    = doquery($QryCurrentTech, 'users_tech', true);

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

         include_once($ugamela_root_path . 'includes/ResolveFleetCombat.php');

         // Start measuring combat processing time.
         $starttime = microtime(true);
         $combatResult        = ResolveFleetCombat($CurrentSet, $TargetSet, $CurrentTechno, $TargetTechno, $CurrentUser, $TargetUser);
         $totaltime    = (microtime(true) - $starttime);

         // Ce qu'il reste de l'attaquant
         $CurrentSet   = $combatResult["attacker"];
         // Ce qu'il reste de l'attaqu�
         $TargetSet    = $combatResult["defender"];
         // Le resultat de la bataille
         $FleetResult  = $combatResult["winner"];
         // Rapport long (rapport de bataille detaill�)
         $combatRounds   = $combatResult["rounds"];
         // Rapport court (cdr + unit�es perdues)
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
         if (!is_null($TargetSet)) {
            foreach($TargetSet as $Ship => $Count) {
               $TargetPlanetUpd .= "`". $resource[$Ship] ."` = '". $Count['count'] ."', ";
            }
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
            if (isset($user[$resource[Legacies_Empire::ID_RESEARCH_GRAVITON_TECHNOLOGY]])) {
                $gravitonLevel = floatval($user[$resource[Legacies_Empire::ID_RESEARCH_GRAVITON_TECHNOLOGY]]);
            }
            $destructionPower = $ripCount + ($supernovaCount * 4);
            $gravitonPower = 1 + pow(1 - $gravitonLevel, 2);

            $rawChances = pow(sqrt(1 / floatval($TargetPlanet['diameter'])) * $destructionPower * $gravitonPower, 2);
            $chances = (1 - (1 / ((2500 / floatval($game_config['game_speed'])) * pow(1 + $rawChances, 2)))) * .5;

            $tirage = mt_rand(0, 100000000);
            $probalune = sprintf($lang['sys_destruc_lune'], (int) ($chances * 100));
            if ($tirage <= ($chance * 1000000)) {
                $resultat = '1';
                $finmess = $lang['sys_destruc_reussi'];

                //Remove the moon from the planet, moon and galaxy tables in that order.
                doquery("DELETE FROM {{table}} WHERE `id` = '". $TargetPlanet['id'] ."';", 'planets');
                $Qrydestructionlune  = "UPDATE {{table}} SET ";
                $Qrydestructionlune .= "`destruyed` = '1' ";
                $Qrydestructionlune .= "WHERE ";
                $Qrydestructionlune .= "`galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";
                $Qrydestructionlune .= "`system` = '". $FleetRow['fleet_end_system'] ."' AND ";
                $Qrydestructionlune .= "`lunapos` = '". $FleetRow['fleet_end_planet'] ."' ";
                $Qrydestructionlune .= "LIMIT 1 ;";
                doquery( $Qrydestructionlune , 'lunas');

                $Qrydestructionlune2  = "UPDATE {{table}} SET ";
                $Qrydestructionlune2 .= "`id_luna` = '0' ";
                $Qrydestructionlune2 .= "WHERE ";
                $Qrydestructionlune2 .= "`galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";
                $Qrydestructionlune2 .= "`system` = '". $FleetRow['fleet_end_system'] ."' AND ";
                $Qrydestructionlune2 .= "`planet` = '". $FleetRow['fleet_end_planet'] ."' ";
                $Qrydestructionlune2 .= "LIMIT 1 ;";
                //$Qrydestructionlune2 .= ";";

                doquery( $Qrydestructionlune2 , 'galaxy');
                //Redirect incoming fleets to the planet after the moon is destroyed.
                $QryDetFleets1  = "UPDATE {{table}} SET ";
                $QryDetFleets1 .= "`fleet_start_type` = '1' ";
                $QryDetFleets1 .= "WHERE ";
                $QryDetFleets1 .= "`fleet_start_galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";
                $QryDetFleets1 .= "`fleet_start_system` = '". $FleetRow['fleet_end_system'] ."' AND ";
                $QryDetFleets1 .= "`fleet_start_planet` = '". $FleetRow['fleet_end_planet'] ."' ";
                $QryDetFleets1 .= ";";
                doquery( $QryDetFleets1 , 'fleets');

                $QryDetFleets2  = "UPDATE {{table}} SET ";
                $QryDetFleets2 .= "`fleet_end_type` = '1' ";
                $QryDetFleets2 .= "WHERE ";
                $QryDetFleets2 .= "`fleet_end_galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";
                $QryDetFleets2 .= "`fleet_end_system` = '". $FleetRow['fleet_end_system'] ."' AND ";
                $QryDetFleets2 .= "`fleet_end_planet` = '". $FleetRow['fleet_end_planet'] ."' ";
                $QryDetFleets2 .= ";";
                doquery( $QryDetFleets2 , 'fleets');

                //maintenant on va verifier si la vue du joueur n est pas calee sur la lune qui est detruite
                if ($TargetUser['current_planet'] == $TargetPlanet['id']){
                $QryPlanet  = "SELECT * FROM {{table}} ";

                $QryPlanet .= "WHERE ";
                $QryPlanet .= "`galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";
                $QryPlanet .= "`system` = '". $FleetRow['fleet_end_system'] ."' AND ";
                $QryPlanet .= "`planet` = '". $FleetRow['fleet_end_planet'] ."' AND ";
                $QryPlanet .= "`planet_type` = '1';";
                $Planet     = doquery( $QryPlanet, 'planets', true);
                $IDPlanet     = $Planet['id'];

                $Qryvue  = "UPDATE {{table}} SET ";
                $Qryvue .= "`current_planet` = '". $IDPlanet ."' ";
                $Qryvue .= "WHERE ";
                $Qryvue .= "`id` = '". $TargetUserID ."' ";
                $Qryvue .= ";";

                doquery( $Qryvue , 'users');
            }
        } else {
            $resultat = '0';
        }// la lune a resisté

        // If the moon survives, calculate the chance that the Deathstars are destroyed.
        $destructionrip = (1 - (1 / pow($TargetPlanet['diameter'], 1 / 4))) * .5;

        //maintenant qu on sait quelle chance tentons la destruction, allez roule croupier
        $chance2 = round($destructionrip * 100); // En pourcentage
        if ($resultat == 0) {
            $tirage2 = mt_rand(0, 100);
            $probarip = sprintf($lang['sys_destruc_rip'], $chance2);

            if ($tirage2 <= $chance2) {
                $resultat2 = ' detruite 1'; // RIP detruite
                $finmess = $lang['sys_destruc_echec'];
                doquery("DELETE FROM {{table}} WHERE `fleet_id` = '". $FleetRow["fleet_id"] ."';", 'fleets');
            }
         else          {
                      $resultat2 = 'sauvees 0'; // les RIP sont saines et sauves
            $finmess = $lang['sys_destruc_null'];
            }}
         //fin
         }

         $introdestruc       = sprintf ($lang['sys_destruc_mess'], $DepName , $FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);

         // Update the attacked planet.

         $QryUpdateTarget  = "UPDATE {{table}} SET ";

         $QryUpdateTarget .= $TargetPlanetUpd;

         $QryUpdateTarget .= "`metal` = `metal` - '". $Mining['metal'] ."', ";

         $QryUpdateTarget .= "`crystal` = `crystal` - '". $Mining['crystal'] ."', ";

         $QryUpdateTarget .= "`deuterium` = `deuterium` - '". $Mining['deuter'] ."' ";

         $QryUpdateTarget .= "WHERE ";

         $QryUpdateTarget .= "`galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";

         $QryUpdateTarget .= "`system` = '". $FleetRow['fleet_end_system'] ."' AND ";

         $QryUpdateTarget .= "`planet` = '". $FleetRow['fleet_end_planet'] ."' AND ";

         $QryUpdateTarget .= "`planet_type` = '". $FleetRow['fleet_end_type'] ."' ";

         $QryUpdateTarget .= "LIMIT 1;";

         doquery( $QryUpdateTarget , 'planets');



         // Update the debris field at the attacked planet.

         $QryUpdateGalaxy  = "UPDATE {{table}} SET ";

         $QryUpdateGalaxy .= "`metal` = `metal` + '". $debris['metal'] ."', ";

         $QryUpdateGalaxy .= "`crystal` = `crystal` + '". $debris['crystal'] ."' ";

         $QryUpdateGalaxy .= "WHERE ";

         $QryUpdateGalaxy .= "`galaxy` = '". $FleetRow['fleet_end_galaxy'] ."' AND ";

         $QryUpdateGalaxy .= "`system` = '". $FleetRow['fleet_end_system'] ."' AND ";

         $QryUpdateGalaxy .= "`planet` = '". $FleetRow['fleet_end_planet'] ."' ";

         $QryUpdateGalaxy .= "LIMIT 1;";

         doquery( $QryUpdateGalaxy , 'galaxy');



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



         if (($UserChance > 0) and ($UserChance <= $MoonChance) and $galenemyrow['id_luna'] == 0) {

            $TargetPlanetName = CreateOneMoonRecord ( $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $TargetUserID, $FleetRow['fleet_start_time'], '', $MoonChance );

            $GottenMoon       = sprintf ($lang['sys_moonbuilt'], $TargetPlanetName, $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']);

         } elseif ($UserChance = 0 or $UserChance > $MoonChance) {

            $GottenMoon = "";

         }



         $AttackDate        = date("r", $FleetRow["fleet_start_time"]);

         $title             = sprintf ($lang['sys_destruc_title'], $AttackDate);

         $report            = "<center><table><tr><td>". $title ."<br />";

         $zniszczony        = false;

         $a_zestrzelona     = 0;

         $AttackTechon['A'] = $CurrentTechno["military_tech"] * 10;

         $AttackTechon['B'] = $CurrentTechno["defence_tech"] * 10;

         $AttackTechon['C'] = $CurrentTechno["shield_tech"] * 10;

         $AttackerData      = sprintf ($lang['sys_attack_attacker_pos'], $CurrentUser["username"], $FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'] );

         $AttackerTech      = sprintf ($lang['sys_attack_techologies'], $AttackTechon['A'], $AttackTechon['B'], $AttackTechon['C']);



         $DefendTechon['A'] = $TargetTechno["military_tech"] * 10;

         $DefendTechon['B'] = $TargetTechno["defence_tech"] * 10;

         $DefendTechon['C'] = $TargetTechno["shield_tech"] * 10;

         $DefenderData      = sprintf ($lang['sys_attack_defender_pos'], $TargetUser["username"], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'] );

         $DefenderTech      = sprintf ($lang['sys_attack_techologies'], $DefendTechon['A'], $DefendTechon['B'], $DefendTechon['C']);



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

                  $a_zestrzelona = 1;

               }

               $zniszczony = true;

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

               $zniszczony = true;

               $report .= "<br />". $lang['sys_destroyed'];

            }
            $report .= "</table></center></th></tr></table>";



            if (($zniszczony == false) and !($a == 8)) {
               $AttackWaveStat    = sprintf ($lang['sys_attack_attack_wave'], floor($b["attacker"]["attack"]), floor($b["defender"]["shield"]));
               $DefendWavaStat    = sprintf ($lang['sys_attack_defend_wave'], floor($b["defender"]["attack"]), floor($b["attacker"]["shield"]));
               $report           .= "<br /><center>".$AttackWaveStat."<br />".$DefendWavaStat."</center>";
            }
         }

         switch ($FleetResult) {
            case "a":
               $report           .= $lang['sys_attacker_won'] ."<br />";
               $report           .= $DebrisField ."<br />";
               $report           .= $introdestruc ."<br />";
               $report           .= $lang['sys_destruc_mess1'];
               $report           .= $finmess ."<br />";
               $report           .= $probalune ."<br />";
               $report           .= $probarip ."<br />";
               break;

            case "r":
               $report           .= $lang['sys_both_won'] ."<br />";
               $report           .= $DebrisField ."<br />";
               $report           .= $introdestruc ."<br />";
               $report           .= $lang['sys_destruc_stop'] ."<br />";
               break;

            case "w":
               $report           .= $lang['sys_defender_won'] ."<br />";
               $report           .= $DebrisField ."<br />";
               $report           .= $introdestruc ."<br />";
               $report           .= $lang['sys_destruc_stop'] ."<br />";
               doquery("DELETE FROM {{table}} WHERE `fleet_id` = '". $FleetRow["fleet_id"] ."';", 'fleets');
               break;

            default:
               break;
         }

         $SimMessage        = sprintf($lang['sys_rapport_build_time'], $totaltime);
         $report           .= $SimMessage ."</table>";

         $rid = md5($report);
         $QryInsertRapport  = "INSERT INTO {{table}} SET ";
         $QryInsertRapport .= "`time` = UNIX_TIMESTAMP(), ";
         $QryInsertRapport .= "`id_owner1` = '". $FleetRow['fleet_owner'] ."', ";
         $QryInsertRapport .= "`id_owner2` = '". $TargetUserID ."', ";
         $QryInsertRapport .= "`rid` = '". $rid ."', ";
         $QryInsertRapport .= "`a_zestrzelona` = '". $a_zestrzelona ."', ";
         $QryInsertRapport .= "`raport` = '". addslashes ( $report ) ."';";
         doquery( $QryInsertRapport , 'rw');



         // Set the report summary colors for the attacker.
         $report  = "<a href # OnClick=\"f( 'rw.php?raport=". $rid ."', '');\" >";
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
         $report .= "<font color=\"green\">   ". $lang['sys_perte_defenseur'] .":". $debris["defender"] ."</font><br />" ;
         $report .= $lang['sys_debris'] ." ". $lang['Metal'] .":<font color=\"#adaead\">". $debris['metal'] ."</font>   ". $lang['Crystal'] .":<font color=\"#ef51ef\">". $debris['crystal'] ."</font><br /></center>";

         $QryUpdateFleet  = "UPDATE {{table}} SET ";
         $QryUpdateFleet .= "`fleet_amount` = '". $FleetAmount ."', ";
         $QryUpdateFleet .= "`fleet_array` = '". $FleetArray ."', ";
         $QryUpdateFleet .= "`fleet_mess` = '1' ";
         $QryUpdateFleet .= "WHERE fleet_id = '". $FleetRow['fleet_id'] ."' ";
         $QryUpdateFleet .= "LIMIT 1 ;";

         doquery( $QryUpdateFleet , 'fleets');
         SendSimpleMessage ( $CurrentUserID, '', $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_destruc_report'], $report );
         // Set the report summary colors for the defender.
         $report2  = "<a href # OnClick=\"f( 'rw.php?raport=". $rid ."', '');\" >";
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

      // Retour de flotte (s'il en reste)
      $fquery = "";
      if ($FleetRow['fleet_end_time'] <= time()) {
         if (!is_null($CurrentSet)) {
            foreach($CurrentSet as $Ship => $Count) {
               $fquery .= "`". $resource[$Ship] ."` = `". $resource[$Ship] ."` + '". $Count['count'] ."', ";
            }
         } else {
            $fleet = explode(";", $FleetRow['fleet_array']);
            foreach($fleet as $a => $b) {
               if ($b != '') {
                  $a = explode(",", $b);
                  $fquery .= "{$resource[$a[0]]}={$resource[$a[0]]} + {$a[1]}, \n";
               }
            }
         }
         doquery ("DELETE FROM {{table}} WHERE `fleet_id` = " . $FleetRow["fleet_id"], 'fleets');

         if (!($FleetResult == "w")) {
            $QryUpdatePlanet  = "UPDATE {{table}} SET ";
            $QryUpdatePlanet .= $fquery;
            $QryUpdatePlanet .= "`metal` = `metal` + ". $FleetRow['fleet_resource_metal'] .", ";
            $QryUpdatePlanet .= "`crystal` = `crystal` + ". $FleetRow['fleet_resource_crystal'] .", ";
            $QryUpdatePlanet .= "`deuterium` = `deuterium` + ". $FleetRow['fleet_resource_deuterium'] ." ";
            $QryUpdatePlanet .= "WHERE ";
            $QryUpdatePlanet .= "`galaxy` = ".$FleetRow['fleet_start_galaxy']." AND ";
            $QryUpdatePlanet .= "`system` = ".$FleetRow['fleet_start_system']." AND ";
            $QryUpdatePlanet .= "`planet` = ".$FleetRow['fleet_start_planet']." AND ";
            $QryUpdatePlanet .= "`planet_type` = ".$FleetRow['fleet_start_type']." LIMIT 1 ;";

            doquery( $QryUpdatePlanet, 'planets' );
         }
      }
   }
}
