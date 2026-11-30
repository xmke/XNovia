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

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

$moonRow = Database::fetch('SELECT id FROM {{table}} WHERE `id_owner` = ? AND `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'moons', [$planetrow['id_owner'], $planetrow['galaxy'], $planetrow['system'], $planetrow['planet']]);

//CheckPlanetUsedFields ($lunarow);

$mode = isset($_GET['mode']) ? $_GET['mode'] : '';
$_POST['deleteid'] = isset($_POST['deleteid']) ? intval($_POST['deleteid']) : 0;
$pl = isset($_GET['pl']) ? $_GET['pl'] : 0;
$page = '';
$action = (string) ($_POST['action'] ?? '');

includeLang('resources');
includeLang('overview');

switch ($mode) {
    case 'renameplanet':
        // -----------------------------------------------------------------------------------------------
        if ($action === $lang['namer']) {
            // Planet rename
            $UserPlanet = CheckInputStrings($_POST['newname']);
            $newname = trim($UserPlanet);
            if ($newname != "") {
                // Update the name on the in-memory planet first.
                $planetrow['name'] = $newname;
                // Save the change to the database.
                Database::query('UPDATE {{table}} SET `name` = ? WHERE `id` = ? LIMIT 1;', "planets", [$newname, $user['current_planet']]);
                // Check whether this is a moon.
                if ($planetrow['planet_type'] == 3) {
                    // Also update the name in the moons table.
                    Database::query('UPDATE {{table}} SET `name` = ? WHERE `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', "moons", [$newname, $planetrow['galaxy'], $planetrow['system'], $planetrow['planet']]);
                }
            }
        } elseif ($action === $lang['colony_abandon']) {
            // Handle colony abandonment.
            // Colony abandonment form
            $parse = $lang;
            $parse['planet_id'] = $planetrow['id'];
            $parse['galaxy_galaxy'] = $planetrow['galaxy'];
            $parse['galaxy_system'] = $planetrow['system'];
            $parse['galaxy_planet'] = $planetrow['planet'];
            $parse['planet_name'] = $planetrow['name'];

            $page .= $MustacheEngine->render(gettemplate('overview_deleteplanet'), $parse);
            // Display the colony abandonment form.
            display($page, $lang['rename_and_abandon_planet']);
        } elseif (($_POST['kolonieloeschen'] ?? 0) == 1 && $_POST['deleteid'] == $user['current_planet']) {
                // Verify the password before abandoning the colony.
                if (is_string($_POST['pw'] ?? null) && \Xmke\Xnova\Common\Authentication::verify($_POST['pw'], $user['password']) && $user['id_planet'] != $user['current_planet']) {

                include_once(ROOT_PATH . 'includes/functions/AbandonColony.php');
                if (CheckFleets($planetrow)){
                   $strMessage = $lang['colony_fleet_in_flight'];
                   message($strMessage, $lang['colony_abandon'], 'overview.php?mode=renameplanet',3);
                }

                AbandonColony($user,$planetrow);

                    $QryUpdateUser = "UPDATE {{table}} SET ";
                    $QryUpdateUser .= "`current_planet` = `id_planet` ";
                    $QryUpdateUser .= "WHERE ";
                    $QryUpdateUser .= "`id` = ? LIMIT 1";
                    Database::query($QryUpdateUser, "users", [$user['id']]);
                    // The colony has been abandoned
                    message($lang['deletemessage_ok'] , $lang['colony_abandon'], 'overview.php',3);

                } elseif ($user['id_planet'] == $user["current_planet"]) {
                    // The player cannot abandon their home planet.
                    // Only colonies established later can be abandoned.
                    message($lang['deletemessage_wrong'], $lang['colony_abandon'], 'overview.php?mode=renameplanet');

                } else {
                    // Wrong password: nothing is deleted
                    message($lang['deletemessage_fail'] , $lang['colony_abandon'], 'overview.php?mode=renameplanet');

                }
            }

        $parse = $lang;

        $parse['planet_id'] = $planetrow['id'];
        $parse['galaxy_galaxy'] = $planetrow['galaxy'];
        $parse['galaxy_system'] = $planetrow['system'];
        $parse['galaxy_planet'] = $planetrow['planet'];
        $parse['planet_name'] = $planetrow['name'];

        $page .= $MustacheEngine->render(gettemplate('overview_renameplanet'), $parse);
        // Display the page for abandoning or renaming a colony or planet.
        display($page, $lang['rename_and_abandon_planet']);
        break;

    default:
        if ($user['id'] != '') {
            // --- Messages ----------------------------------------------------------------------
            $parse["user_unreadMails"] = $user['new_message'] != 0;
            $m = pretty_number($user['new_message']);
            $parse["user_unreadMails_label"] = $user['new_message'] == 1 ? $lang['Have_new_message'] : str_replace('%m', $m, $lang['Have_new_messages']);


           
            // -----------------------------------------------------------------------------------------------
            // --- Gestion Officiers -------------------------------------------------------------------------
            // Advance the level, award a skill point and show the level-up message.
            $XpMinerUp = $user['lvl_miner'] * 5000;
            $XpRaidUp = $user['lvl_raid'] * 10;
            $XpMiner = $user['xp_miner'];
            $XPRaid = $user['xp_raid'];

            $LvlUpMiner = $user['lvl_miner'] + 1;
            $LvlUpRaid = $user['lvl_raid'] + 1;
            $HaveNewLevelMiner = "";
            $HaveNewLevelRaid = "";
            if (($LvlUpMiner + $LvlUpRaid) <= 100) {
                if ($XpMiner >= $XpMinerUp) {
                    $QryUpdateUser = "UPDATE {{table}} SET ";
                    $QryUpdateUser .= "`lvl_miner` = ?, ";
                    $QryUpdateUser .= "`rpg_points` = `rpg_points` + 1 ";
                    $QryUpdateUser .= "WHERE ";
                    $QryUpdateUser .= "`id` = ?;";
                    Database::query($QryUpdateUser, 'users', [$LvlUpMiner, $user['id']]);
                    $HaveNewLevelMiner .= "<tr>";
                    $HaveNewLevelMiner .= "<th colspan=\"4\"><a href=\"officers.php\">" . $lang['Have_new_level_miner'] . "</a></th>";
                }
                if ($XPRaid >= $XpRaidUp) {
                    $QryUpdateUser = "UPDATE {{table}} SET ";
                    $QryUpdateUser .= "`lvl_raid` = ?, ";
                    $QryUpdateUser .= "`rpg_points` = `rpg_points` + 1 ";
                    $QryUpdateUser .= "WHERE ";
                    $QryUpdateUser .= "`id` = ?;";
                    Database::query($QryUpdateUser, 'users', [$LvlUpRaid, $user['id']]);
                    $HaveNewLevelRaid  .= "<tr>";
                    $HaveNewLevelRaid  .= "<th colspan=\"4\"><a href=\"officers.php\">" . $lang['Have_new_level_raid'] . "</a></th>";
                }
            }
            // -----------------------------------------------------------------------------------------------
            // --- Player fleets ---------------------------------------------------------
            // Toutes de vert vetues
            $now = time();
            $fleetEvents = QueryFleetEvents(
                '(f.fleet_owner = ? AND (f.fleet_start_time > ? OR f.fleet_end_stay > ? OR f.fleet_end_time > ?))
                 OR (f.fleet_target_owner = ? AND f.fleet_owner <> ? AND f.fleet_mission <> 8
                     AND (f.fleet_start_time > ? OR (f.fleet_mission = 5 AND f.fleet_end_stay > ?)))
                 ORDER BY (f.fleet_owner = ?) DESC, f.fleet_id',
                [$user['id'], $now, $now, $now, $user['id'], $user['id'], $now, $now, $user['id']]
            );
            
            $Record = 0;
            $hostileRecord = 2000;
            while ($FleetRow = $fleetEvents->fetch(PDO::FETCH_ASSOC)) {
                if ($FleetRow['fleet_owner'] != $user['id']) {
                    $hostileRecord++;
                    $StartTime = $FleetRow['fleet_start_time'];
                    $StayTime = $FleetRow['fleet_end_stay'];
                    if ($StartTime > $now) {
                        $fpage[$StartTime] = BuildFleetEventTable($FleetRow, 0, false, 'ofs', $hostileRecord);
                    }
                    if ($FleetRow['fleet_mission'] == 5 && $StayTime > $now) {
                        $fpage[$StayTime] = BuildFleetEventTable($FleetRow, 1, false, 'oft', $hostileRecord);
                    }
                    continue;
                }
                $Record++;

                $StartTime = $FleetRow['fleet_start_time'];
                $StayTime = $FleetRow['fleet_end_stay'];
                $EndTime = $FleetRow['fleet_end_time'];
                // Outbound fleet
                $Label = "fs";
                if ($StartTime > time()) {
                    $fpage[$StartTime] = BuildFleetEventTable ($FleetRow, 0, true, $Label, $Record);
                }

                if ($FleetRow['fleet_mission'] <> 4) {
                    // Holding fleet
                    $Label = "ft";
                    if ($StayTime > time()) {
                        $fpage[$StayTime] = BuildFleetEventTable ($FleetRow, 1, true, $Label, $Record);
                    }
                    // Returning fleet
                    $Label = "fe";
                    if ($EndTime > time() && $FleetRow['fleet_mission'] <> 7) {
                        $fpage[$EndTime] = BuildFleetEventTable ($FleetRow, 2, true, $Label, $Record);
                    }
                }
            } // End While
            // -----------------------------------------------------------------------------------------------
            // --- Planet list ----------------------------------------------------------
            // Planetes ...
            $Order = ($user['planet_sort_order'] == 1) ? "DESC" : "ASC" ;
            $Sort = $user['planet_sort'];

            $QryPlanets = "SELECT * FROM {{table}} WHERE `id_owner` = ? AND `id` <> ? AND `planet_type` <> 3 ORDER BY ";
            if ($Sort == 0) {
                $QryPlanets .= "`id` " . $Order;
            } elseif ($Sort == 1) {
                $QryPlanets .= "`galaxy`, `system`, `planet`, `planet_type` " . $Order;
            } elseif ($Sort == 2) {
                $QryPlanets .= "`name` " . $Order;
            }
            $planets_query = Database::query($QryPlanets, 'planets', [$user['id'], $user['current_planet']]);
            $Column = 1;
            $AllPlanets = "<tr>";
            while ($UserPlanet = $planets_query->fetch(PDO::FETCH_BOTH)) {
                //PlanetResourceUpdate ($user, $UserPlanet, time());
                //TODO: Avoid updating every planet when rendering the list.
                if ($UserPlanet["id"] != $user["current_planet"] && $UserPlanet['planet_type'] != 3) {
                    $AllPlanets .= "<th>" . e($UserPlanet['name']) . "<br>";
                    $AllPlanets .= "<a href=\"?cp=" . $UserPlanet['id'] . "&re=0\" title=\"" . e($UserPlanet['name']) . "\"><img src=\"skins/epicblue/planeten/small/s_" . $UserPlanet['image'] . ".jpg\" height=\"50\" width=\"50\"></a><br>";
                    $AllPlanets .= "<center>";

                    if ($UserPlanet['b_building'] != 0) {
                        UpdatePlanetBuildingQueue ($UserPlanet, $user);
                        if ($UserPlanet['b_building'] != 0) {
                            $BuildQueue = $UserPlanet['b_building_id'];
                            $QueueArray = explode (";", $BuildQueue);
                            $CurrentBuild = explode (",", $QueueArray[0]);
                            $BuildElement = $CurrentBuild[0];
                            $BuildLevel = $CurrentBuild[1];
                            $BuildRestTime = pretty_time((int) $CurrentBuild[3] - time());
                            $AllPlanets .= '' . $lang['tech'][$BuildElement] . ' (' . $BuildLevel . ')';
                            $AllPlanets .= "<br><font color=\"#7f7f7f\">(" . $BuildRestTime . ")</font>";
                        } else {
                            CheckPlanetUsedFields ($UserPlanet);
                            $AllPlanets .= $lang['Free'];
                        }
                    } else {
                        $AllPlanets .= $lang['Free'];
                    }

                    $AllPlanets .= "</center></th>";
                    if ($Column <= 1) {
                        $Column++;
                    } else {
                        $AllPlanets .= "</tr><tr>";
                        $Column = 1;
                    }
                }
            }
            // -----------------------------------------------------------------------------------------------
            // --- Missile attacks -------------------------------------------------------------
            $iraks_query = Database::query(
                'SELECT i.impact_time, i.missile_count, i.galaxy, i.system, i.planet, i.attacker_galaxy, i.attacker_system, i.attacker_planet,
                        (SELECT p.name FROM {{table}}planets AS p
                         WHERE p.galaxy = i.galaxy AND p.system = i.system AND p.planet = i.planet AND p.planet_type = 1 LIMIT 1) AS target_name,
                        (SELECT p.name FROM {{table}}planets AS p
                         WHERE p.galaxy = i.attacker_galaxy AND p.system = i.attacker_system
                           AND p.planet = i.attacker_planet AND p.planet_type = 1 LIMIT 1) AS origin_name
                 FROM {{table}}iraks AS i WHERE i.owner = ? AND i.impact_time > ?',
                '', [$user['id'], time()]
            );
            $Record = 4000;
            while ($irak = $iraks_query->fetch(PDO::FETCH_BOTH)) {
                $Record++;
                $fpage[$irak['impact_time']] = '';

                if ($irak['impact_time'] > time()) {
                    $time = $irak['impact_time'] - time();

                    $fpage[$irak['impact_time']] .= InsertJavaScriptChronoApplet ("fm", $Record, $time, true);

                    $fpage[$irak['impact_time']] .= "<tr><th><div id=\"bxxfm{$Record}\" class=\"z\"></div><font color=\"lime\">" . gmdate("H:i:s", $irak['impact_time'] + 1 * 60 * 60) . "</font> </th><th colspan=\"3\"><font color=\"#0099FF\">Une attaque de missiles (" . $irak['missile_count'] . ") de " . ($irak['origin_name'] ?? '') . " ";
                    $fpage[$irak['impact_time']] .= '<a href="galaxy.php?mode=3&galaxy=' . $irak["attacker_galaxy"] . '&system=' . $irak["attacker_system"] . '&planet=' . $irak["attacker_planet"] . '">[' . $irak["attacker_galaxy"] . ':' . $irak["attacker_system"] . ':' . $irak["attacker_planet"] . ']</a>';
                    $fpage[$irak['impact_time']] .= $lang['ov_missiles_arrive'] . e($irak['target_name'] ?? '') . ' ';
                    $fpage[$irak['impact_time']] .= '<a href="galaxy.php?mode=3&galaxy=' . $irak["galaxy"] . '&system=' . $irak["system"] . '&planet=' . $irak["planet"] . '">[' . $irak["galaxy"] . ':' . $irak["system"] . ':' . $irak["planet"] . ']</a>';
                    $fpage[$irak['impact_time']] .= '</font>';
                    $fpage[$irak['impact_time']] .= InsertJavaScriptChronoApplet ("fm", $Record, $time, false);
                    $fpage[$irak['impact_time']] .= "</th>";
                }
            }
            // -----------------------------------------------------------------------------------------------
            $parse = $lang;
            // -----------------------------------------------------------------------------------------------
            // News Frame ...
            // Advertising banner
            $parse["OverviewNewsFrame_Enabled"] = $game_config['OverviewNewsFrame'] == '1';
            if($parse["OverviewNewsFrame_Enabled"]){
                $parse["OverviewNewsFrame"] = stripslashes($game_config['OverviewNewsText']);
            }else{
                $parse["OverviewNewsFrame"] = "";
            }
            if ($game_config['OverviewClickBanner'] != '') {
                $parse['ClickBanner'] = stripslashes($game_config['OverviewClickBanner']);
            }else{
                $parse['ClickBanner'] = "";
            }
            if ($game_config['ForumBannerFrame'] == '1') {
                
                $BannerURL = $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
                $BannerURL = explode("/", $BannerURL);
                array_pop($BannerURL);
                $BannerURL = array_splice($BannerURL, -1);
                $BannerURL = implode("/", $BannerURL);
                $BannerURL = $_SERVER['REQUEST_SCHEME']."://".$BannerURL."/scripts/createbanner.php?id=".$user['id'];
                $parse['bannerframe'] = "<th colspan=\"4\"><img src=\"scripts/createbanner.php?id=".$user['id']."\"><br>".$lang['InfoBanner']."<br><input name=\"bannerlink\" type=\"text\" id=\"bannerlink\" value=\"[img]".$BannerURL."[/img]\" size=\"62\"></th></tr>";
            }else{
                $parse['bannerframe'] = "";
            }
            // --- Moon display ---------------------------------------------------------
            if (isset($moonRow) && isset($moonRow['id']) && $moonRow['id'] <> 0) {
                if ($planetrow['planet_type'] == 1) {
                    $moonRecord = Database::fetch('SELECT `id`, `name`, `image` FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = \'3\'', 'planets', [$planetrow['galaxy'], $planetrow['system'], $planetrow['planet']]);
                    $parse['moon_img'] = "<a href=\"?cp=" . $moonRecord['id'] . "&re=0\" title=\"" . e($moonRecord['name']) . "\"><img src=\"skins/epicblue/planeten/" . $moonRecord['image'] . ".jpg\" height=\"50\" width=\"50\"></a>";
                    $parse['moon'] = $moonRecord['name'];
                } else {
                    $parse['moon_img'] = "";
                    $parse['moon'] = "";
                }
            } else {
                $parse['moon_img'] = "";
                $parse['moon'] = "";
            }
            // Moon END
            $parse['planet_name'] = $planetrow['name'];
            $parse['planet_diameter'] = pretty_number($planetrow['diameter']);
            $parse['planet_field_current'] = $planetrow['field_current'];
            $parse['planet_field_max'] = CalculateMaxPlanetFields($planetrow);
            $parse['planet_temp_min'] = $planetrow['temp_min'];
            $parse['planet_temp_max'] = $planetrow['temp_max'];
            $parse['galaxy_galaxy'] = $planetrow['galaxy'];
            $parse['galaxy_planet'] = $planetrow['planet'];
            $parse['galaxy_system'] = $planetrow['system'];
            $StatRecord = Database::fetch('SELECT `build_points`, `fleet_points`, `tech_points`, `total_points`, `total_rank`, `total_old_rank` FROM {{table}} WHERE `stat_type` = \'1\' AND `stat_code` = \'1\' AND `id_owner` = ?;', 'statpoints', [$user['id']]);
            
            $parse['user_points'] = isset($StatRecord) && isset($StatRecord['build_points']) ? pretty_number($StatRecord['build_points']) : 0;
            $parse['user_fleet'] = isset($StatRecord) && isset($StatRecord['fleet_points']) ? pretty_number($StatRecord['fleet_points']) : 0;
            $parse['player_points_tech'] = isset($StatRecord) && isset($StatRecord['tech_points']) ? pretty_number($StatRecord['tech_points']) : 0;
            $parse['total_points'] = isset($StatRecord) && isset($StatRecord['total_points']) ? pretty_number($StatRecord['total_points']) : 0;

            //TODO: Review this branch.
            $parse['user_rank'] = isset($StatRecord) && isset($StatRecord['total_rank']) ? $StatRecord['total_rank'] : 1;
            if(isset($StatRecord) && isset($StatRecord['total_old_rank']) && isset($StatRecord['total_rank'])){
                $rankChange = $StatRecord['total_old_rank'] - $StatRecord['total_rank'];
                if ($rankChange >= 1) {
                    $parse['ile'] = "<font color=lime>+" . $rankChange . "</font>";
                } elseif ($rankChange < 0) {
                    $parse['ile'] = "<font color=red>-" . $rankChange . "</font>";
                } elseif ($rankChange == 0) {
                    $parse['ile'] = "<font color=lightblue>" . $rankChange . "</font>";
                }
                $parse['u_user_rank'] = $StatRecord['total_rank'];
            }else{
                $parse['ile'] = 0;
                $parse['u_user_rank'] = 1;
            }
           
            
            $parse['user_username'] = $user['username'];

            if (isset($fpage) && count($fpage) > 0) {
                ksort($fpage);
                $groupFleets = "";
                foreach ($fpage as $time => $content) {
                    $groupFleets .= $content . "\n";
                }
                $parse['fleet_list'] = $groupFleets;
            }else{
                $parse['fleet_list'] = "";
            }

            
            $parse['energy_used'] = $planetrow["energy_max"] - $planetrow["energy_used"];
            $parse['Have_new_level_miner'] = $HaveNewLevelMiner;
            $parse['Have_new_level_raid'] = $HaveNewLevelRaid;
            $parse['time'] = "<div id=\"dateheure\"></div>";
            $parse['planet_image'] = $planetrow['image'];
            $parse['anothers_planets'] = $AllPlanets;
            $parse['max_users'] = $game_config['users_amount'];

            $parse['metal_debris'] = pretty_number($planetrow['metal_debris']);
            $parse['crystal_debris'] = pretty_number($planetrow['crystal_debris']);
            $parse['has_debrisField'] = ($planetrow['metal_debris'] != 0 || $planetrow['crystal_debris'] != 0) && $planetrow[$resource[209]] != 0;
            $parse['recycle_csrf'] = csrfToken();
            $parse['recycle_string'] = $lang['type_mission'][8];
     

            if ($planetrow['b_building'] != 0) {
                UpdatePlanetBuildingQueue ($planetrow, $user);
                if ($planetrow['b_building'] != 0) {
                    $BuildQueue = explode (";", $planetrow['b_building_id']);
                    $CurrBuild = explode (",", $BuildQueue[0]);
                    $RestTime = $planetrow['b_building'] - time();
                    $PlanetID = $planetrow['id'];
                    $Build = InsertBuildListScript ("overview", $lang);
                    $Build .= $lang['tech'][$CurrBuild[0]] . ' (' . ($CurrBuild[1]) . ')';
                    $Build .= "<br /><div id=\"blc\" class=\"z\">" . pretty_time($RestTime) . "</div>";
                    $Build .= "\n<script language=\"JavaScript\">";
                    $Build .= "\n	pp = \"" . $RestTime . "\";\n"; // remaining time (from now, without time())
                    $Build .= "\n	pk = \"" . 1 . "\";\n"; // queue index
                    $Build .= "\n	pm = \"cancel\";\n"; // mot de controle
                    $Build .= "\n	pl = \"" . $PlanetID . "\";\n"; // planet id
                    $Build .= "\n	t();\n";
                    $Build .= "\n</script>\n";

                    $parse['building'] = $Build;
                } else {
                    $parse['building'] = $lang['Free'];
                }
            } else {
                $parse['building'] = $lang['Free'];
            }
            $query = Database::fetch('SELECT COUNT(DISTINCT(id)) AS connectedPlayers FROM {{table}} WHERE onlinetime>?', 'users', [(time()-900)]);
            $parse['NumberMembersOnline'] = isset($query["connectedPlayers"]) ? $query["connectedPlayers"] : 1;


            $parse['users_amount'] = $game_config['users_amount'];
            // Add a percentage bar.
            // Calculate the percentage of fields in use.
            $parse['case_pourcentage'] = floor($planetrow["field_current"] / CalculateMaxPlanetFields($planetrow) * 100) . $lang['o/o'];
            // Barre de remplissage
            $parse['case_barre'] = floor($planetrow["field_current"] / CalculateMaxPlanetFields($planetrow) * 100) * 4.0;
            // Fill bar colour
            if ($parse['case_barre'] > (100 * 4.0)) {
                $parse['case_barre'] = 400;
                $parse['case_barre_barcolor'] = '#C00000';
            } elseif ($parse['case_barre'] > (80 * 4.0)) {
                $parse['case_barre_barcolor'] = '#C0C000';
            } else {
                $parse['case_barre_barcolor'] = '#00C000';
            }
            // Upgrades view.
            $parse['xp_miner'] = $user['xp_miner'];
            $parse['xp_raid'] = $user['xp_raid'];
            $parse['lvl_miner'] = $user['lvl_miner'];
            $parse['lvl_raid'] = $user['lvl_raid'];

            $LvlMiner = $user['lvl_miner'];
            $LvlRaid = $user['lvl_raid'];

            $parse['lvl_up_miner'] = $LvlMiner * 5000;
            $parse['lvl_up_raid'] = $LvlRaid * 10;
            // Nombre de raids, pertes, etc ...
            $parse['Raids'] = $lang['Raids'];
            $parse['NumberOfRaids'] = $lang['NumberOfRaids'];
            $parse['RaidsWin'] = $lang['RaidsWin'];
            $parse['RaidsLoose'] = $lang['RaidsLoose'];

            
            $parse['raids'] = isset($user['raids']) ? $user['raids'] : 0;
            $parse['raids_won'] = isset($user['raids_won']) ? $user['raids_won'] : 0;
            $parse['raids_lost'] = isset($user['raids_lost']) ? $user['raids_lost'] : 0;

            $page = $MustacheEngine->render(gettemplate('overview_body'), $parse);
            
            display($page, $lang['Planet_menu']);
            break;
        }
}