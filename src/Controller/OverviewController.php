<?php

// Page code moved from overview.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Game\PlayerPlanets;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\UserText;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Planet\Colony;
use Xmke\Xnova\View\FleetEvents;
use Xmke\Xnova\View\Countdown;
use Xmke\Xnova\Game\Queue\BuildingQueue;
use Xmke\Xnova\View\BuildingQueueView;

final class OverviewController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $game_config, $MustacheEngine, $resource;

        // Moon of the current planet, from the planets loaded by the front controller.
        $moonRecord = (int) $planetrow['planet_type'] === 1 ? PlayerPlanets::moonOf($planetrow) : null;

        $mode = isset($_GET['mode']) ? $_GET['mode'] : '';
        $_POST['deleteid'] = isset($_POST['deleteid']) ? intval($_POST['deleteid']) : 0;
        $pl = isset($_GET['pl']) ? $_GET['pl'] : 0;
        $page = '';
        $action = (string) ($_POST['action'] ?? '');

        // Texts of the shipyard queue first: the overview texts keep priority.
        Language::load('buildings');
        Language::load('resources');
        Language::load('overview');

        switch ($mode) {
            case 'renameplanet':
                // -----------------------------------------------------------------------------------------------
                if ($action === $lang['namer']) {
                    // Planet rename
                    $newname = is_string($_POST['newname'] ?? null) ? trim($_POST['newname']) : '';
                    // Same names as the home planet chosen when joining a universe.
                    if (preg_match(\Xmke\Xnova\Lobby\PlayerFactory::PLANET_PATTERN, $newname) !== 1) {
                        Language::load('lobby');
                        Page::message($lang['lobby_error_planet'], $lang['rename_and_abandon_planet']);
                    }
                    $newname = UserText::sanitize($newname);
                    if ($newname != "") {
                        // Update the name on the in-memory planet first.
                        $planetrow['name'] = $newname;
                        // Save the change to the database.
                        Database::query('UPDATE {{table}} SET `name` = ? WHERE universe_id = {{universe}} AND `id` = ? LIMIT 1;', "planets", [$newname, $user['current_planet']]);
                        // Check whether this is a moon.
                        if ($planetrow['planet_type'] == 3) {
                            // Also update the name in the moons table.
                            Database::query('UPDATE {{table}} SET `name` = ? WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', "moons", [mb_substr($newname, 0, 11), $planetrow['galaxy'], $planetrow['system'], $planetrow['planet']]);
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

                    $page .= $MustacheEngine->render(Template::get('overview_deleteplanet'), $parse);
                    // Display the colony abandonment form.
                    Page::display($page, $lang['rename_and_abandon_planet']);
                } elseif (($_POST['kolonieloeschen'] ?? 0) == 1 && $_POST['deleteid'] == $user['current_planet']) {
                        // Verify the password before abandoning the colony.
                        if (is_string($_POST['pw'] ?? null) && \Xmke\Xnova\Common\Authentication::verify($_POST['pw'], \Xmke\Xnova\Lobby\Account::current()['password']) && $user['id_planet'] != $user['current_planet']) {

                        if (\Xmke\Xnova\Game\StockExchange::hasAccount((int) $planetrow['id'])) {
                           Language::load('stockexchange');
                           Page::message($lang['stock_abandon_refused'], $lang['colony_abandon']);
                        }

                        if (Colony::hasFleets($planetrow)){
                           $strMessage = $lang['colony_fleet_in_flight'];
                           Page::message($strMessage, $lang['colony_abandon']);
                        }

                        Colony::abandon($user,$planetrow);

                            $QryUpdateUser = "UPDATE {{table}} SET ";
                            $QryUpdateUser .= "`current_planet` = `id_planet` ";
                            $QryUpdateUser .= "WHERE universe_id = {{universe}} AND ";
                            $QryUpdateUser .= "`id` = ? LIMIT 1";
                            Database::query($QryUpdateUser, "users", [$user['id']]);
                            // The colony has been abandoned
                            Page::message($lang['deletemessage_ok'], $lang['colony_abandon']);

                        } elseif ($user['id_planet'] == $user["current_planet"]) {
                            // The player cannot abandon their home planet.
                            // Only colonies established later can be abandoned.
                            Page::message($lang['deletemessage_wrong'], $lang['colony_abandon']);

                        } else {
                            // Wrong password: nothing is deleted
                            Page::message($lang['deletemessage_fail'], $lang['colony_abandon']);

                        }
                    }

                $parse = $lang;

                $parse['planet_id'] = $planetrow['id'];
                $parse['galaxy_galaxy'] = $planetrow['galaxy'];
                $parse['galaxy_system'] = $planetrow['system'];
                $parse['galaxy_planet'] = $planetrow['planet'];
                $parse['planet_name'] = $planetrow['name'];

                $page .= $MustacheEngine->render(Template::get('overview_renameplanet'), $parse);
                // Display the page for abandoning or renaming a colony or planet.
                Page::display($page, $lang['rename_and_abandon_planet']);
                break;

            default:
                if ($user['id'] != '') {
                    // --- Messages ----------------------------------------------------------------------
                    $parse["user_unreadMails"] = $user['new_message'] != 0;
                    $m = Format::number($user['new_message']);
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
                            $QryUpdateUser .= "WHERE universe_id = {{universe}} AND ";
                            // Concurrent requests award the point once.
                            $QryUpdateUser .= "`id` = ? AND `lvl_miner` = ?;";
                            Database::query($QryUpdateUser, 'users', [$LvlUpMiner, $user['id'], $user['lvl_miner']]);
                            $HaveNewLevelMiner .= "<tr>";
                            $HaveNewLevelMiner .= "<th colspan=\"4\"><a href=\"index.php?page=officers\">" . $lang['Have_new_level_miner'] . "</a></th>";
                        }
                        if ($XPRaid >= $XpRaidUp) {
                            $QryUpdateUser = "UPDATE {{table}} SET ";
                            $QryUpdateUser .= "`lvl_raid` = ?, ";
                            $QryUpdateUser .= "`rpg_points` = `rpg_points` + 1 ";
                            $QryUpdateUser .= "WHERE universe_id = {{universe}} AND ";
                            $QryUpdateUser .= "`id` = ? AND `lvl_raid` = ?;";
                            Database::query($QryUpdateUser, 'users', [$LvlUpRaid, $user['id'], $user['lvl_raid']]);
                            $HaveNewLevelRaid  .= "<tr>";
                            $HaveNewLevelRaid  .= "<th colspan=\"4\"><a href=\"index.php?page=officers\">" . $lang['Have_new_level_raid'] . "</a></th>";
                        }
                    }
                    // -----------------------------------------------------------------------------------------------
                    // --- Player fleets ---------------------------------------------------------
                    // Toutes de vert vetues
                    $now = time();
                    // Fleets and missiles in one query.
                    $fleetEvents = FleetEvents::overview((int) $user['id'], $now);

                    $Record = 0;
                    $hostileRecord = 2000;
                    $missileRecord = 4000;
                    while ($FleetRow = $fleetEvents->fetch(PDO::FETCH_ASSOC)) {
                        if ($FleetRow['is_missile']) {
                            $missileRecord++;
                            $impactTime = (int) $FleetRow['fleet_start_time'];
                            $time = $impactTime - $now;
                            $target = '[' . $FleetRow['fleet_end_galaxy'] . ':' . $FleetRow['fleet_end_system'] . ':' . $FleetRow['fleet_end_planet'] . ']';
                            $origin = '[' . $FleetRow['fleet_start_galaxy'] . ':' . $FleetRow['fleet_start_system'] . ':' . $FleetRow['fleet_start_planet'] . ']';
                            $fpage[$impactTime] = Countdown::script("fm", $missileRecord, $time, true)
                                . "<tr><th><div id=\"bxxfm{$missileRecord}\" class=\"z\"></div><font color=\"lime\">" . gmdate("H:i:s", $impactTime + 3600) . "</font> </th><th colspan=\"3\"><font color=\"#0099FF\">"
                                . sprintf($lang['ov_missile_attack'], (int) $FleetRow['fleet_array'], Html::escape($FleetRow['origin_name'] ?? '')) . ' '
                                . '<a href="index.php?page=galaxy&mode=3&galaxy=' . $FleetRow['fleet_start_galaxy'] . '&system=' . $FleetRow['fleet_start_system'] . '&planet=' . $FleetRow['fleet_start_planet'] . '">' . $origin . '</a>'
                                . $lang['ov_missiles_arrive'] . Html::escape($FleetRow['target_name'] ?? '') . ' '
                                . '<a href="index.php?page=galaxy&mode=3&galaxy=' . $FleetRow['fleet_end_galaxy'] . '&system=' . $FleetRow['fleet_end_system'] . '&planet=' . $FleetRow['fleet_end_planet'] . '">' . $target . '</a>'
                                . '</font>' . Countdown::script("fm", $missileRecord, $time, false) . "</th>";
                            continue;
                        }
                        if ($FleetRow['fleet_owner'] != $user['id']) {
                            $hostileRecord++;
                            $StartTime = $FleetRow['fleet_start_time'];
                            $StayTime = $FleetRow['fleet_end_stay'];
                            if ($StartTime > $now) {
                                $fpage[$StartTime] = FleetEvents::row($FleetRow, 0, false, 'ofs', $hostileRecord);
                            }
                            if ($FleetRow['fleet_mission'] == 5 && $StayTime > $now) {
                                $fpage[$StayTime] = FleetEvents::row($FleetRow, 1, false, 'oft', $hostileRecord);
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
                            $fpage[$StartTime] = FleetEvents::row($FleetRow, 0, true, $Label, $Record);
                        }

                        if ($FleetRow['fleet_mission'] <> 4) {
                            // Holding fleet
                            $Label = "ft";
                            if ($StayTime > time()) {
                                $fpage[$StayTime] = FleetEvents::row($FleetRow, 1, true, $Label, $Record);
                            }
                            // Returning fleet
                            $Label = "fe";
                            if ($EndTime > time() && $FleetRow['fleet_mission'] <> 7) {
                                $fpage[$EndTime] = FleetEvents::row($FleetRow, 2, true, $Label, $Record);
                            }
                        }
                    } // End While
                    // -----------------------------------------------------------------------------------------------
                    // --- Planet list ----------------------------------------------------------
                    // Planetes ...
                    // Other planets (no moons), in the order chosen in the options.
                    $Column = 1;
                    $AllPlanets = "<tr>";
                    foreach (PlayerPlanets::sorted($user) as $UserPlanet) {
                        //PlanetResourceUpdate ($user, $UserPlanet, time());
                        //TODO: Avoid updating every planet when rendering the list.
                        if ($UserPlanet["id"] != $user["current_planet"] && $UserPlanet['planet_type'] != 3) {
                            $AllPlanets .= "<th>" . Html::escape($UserPlanet['name']) . "<br>";
                            $AllPlanets .= "<a href=\"index.php?page=overview&cp=" . $UserPlanet['id'] . "&re=0\" title=\"" . Html::escape($UserPlanet['name']) . "\"><img src=\"" . DEFAULT_SKINPATH . "planeten/small/s_" . $UserPlanet['image'] . ".jpg\" height=\"50\" width=\"50\"></a><br>";
                            $AllPlanets .= "<center>";

                            if ($UserPlanet['b_building'] != 0) {
                                BuildingQueue::update($UserPlanet, $user);
                                if ($UserPlanet['b_building'] != 0) {
                                    $BuildQueue = $UserPlanet['b_building_id'];
                                    $QueueArray = explode (";", $BuildQueue);
                                    $CurrentBuild = explode (",", $QueueArray[0]);
                                    $BuildElement = $CurrentBuild[0];
                                    $BuildLevel = $CurrentBuild[1];
                                    $BuildRestTime = Format::duration((int) $CurrentBuild[3] - time());
                                    $AllPlanets .= '' . $lang['tech'][$BuildElement] . ' (' . $BuildLevel . ')';
                                    $AllPlanets .= "<br><font color=\"#7f7f7f\">(" . $BuildRestTime . ")</font>";
                                } else {
                                    PlanetFields::refresh($UserPlanet);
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

                        // Absolute address of the banner, for forum signatures.
                        $directory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
                        $BannerURL = ($_SERVER['REQUEST_SCHEME'] ?? 'http') . '://' . $_SERVER['HTTP_HOST'] . $directory . '/index.php?page=banner&universe=' . \Xmke\Xnova\Core\Universe::id() . '&id=' . (int) $user['id'];
                        $parse['bannerframe'] = "<th colspan=\"4\"><img src=\"index.php?page=banner&amp;universe=" . \Xmke\Xnova\Core\Universe::id() . "&amp;id=".(int) $user['id']."\"><br>".$lang['InfoBanner']."<br><input name=\"bannerlink\" type=\"text\" id=\"bannerlink\" value=\"[img]".Html::escape($BannerURL)."[/img]\" size=\"62\"></th></tr>";
                    }else{
                        $parse['bannerframe'] = "";
                    }
                    // --- Moon display ---------------------------------------------------------
                    if ($moonRecord !== null) {
                        $parse['moon_img'] = "<a href=\"index.php?page=overview&cp=" . $moonRecord['id'] . "&re=0\" title=\"" . Html::escape($moonRecord['name']) . "\"><img src=\"" . DEFAULT_SKINPATH . "planeten/" . $moonRecord['image'] . ".jpg\" height=\"50\" width=\"50\"></a>";
                        $parse['moon'] = $moonRecord['name'];
                    } else {
                        $parse['moon_img'] = "";
                        $parse['moon'] = "";
                    }
                    // Moon END
                    $parse['planet_name'] = $planetrow['name'];
                    $parse['planet_diameter'] = Format::number($planetrow['diameter']);
                    $parse['planet_field_current'] = $planetrow['field_current'];
                    $parse['planet_field_max'] = PlanetFields::max($planetrow);
                    $parse['planet_temp_min'] = $planetrow['temp_min'];
                    $parse['planet_temp_max'] = $planetrow['temp_max'];
                    $parse['galaxy_galaxy'] = $planetrow['galaxy'];
                    $parse['galaxy_planet'] = $planetrow['planet'];
                    $parse['galaxy_system'] = $planetrow['system'];
                    // Player statistics and number of players online in one query.
                    $StatRecord = Database::fetch(
                        'SELECT s.build_points, s.fleet_points, s.tech_points, s.total_points, s.total_rank, s.total_old_rank,
                        (SELECT COUNT(*) FROM {{table}}users WHERE universe_id = {{universe}} AND onlinetime > ?) AS online_players
                 FROM (SELECT 1) AS one
                 LEFT JOIN {{table}}statpoints AS s ON s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1 AND s.id_owner = ?',
                        '', [time() - 900, $user['id']]
                    );

                    $parse['user_points'] = isset($StatRecord) && isset($StatRecord['build_points']) ? Format::number($StatRecord['build_points']) : 0;
                    $parse['user_fleet'] = isset($StatRecord) && isset($StatRecord['fleet_points']) ? Format::number($StatRecord['fleet_points']) : 0;
                    $parse['player_points_tech'] = isset($StatRecord) && isset($StatRecord['tech_points']) ? Format::number($StatRecord['tech_points']) : 0;
                    $parse['total_points'] = isset($StatRecord) && isset($StatRecord['total_points']) ? Format::number($StatRecord['total_points']) : 0;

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

                    $parse['metal_debris'] = Format::number($planetrow['metal_debris']);
                    $parse['crystal_debris'] = Format::number($planetrow['crystal_debris']);
                    $parse['has_debrisField'] = ($planetrow['metal_debris'] != 0 || $planetrow['crystal_debris'] != 0) && $planetrow[$resource[209]] != 0;
                    $parse['recycle_csrf'] = Csrf::token();
                    $parse['recycle_string'] = $lang['type_mission'][8];


                    if ($planetrow['b_building'] != 0) {
                        BuildingQueue::update($planetrow, $user);
                        if ($planetrow['b_building'] != 0) {
                            $BuildQueue = explode (";", $planetrow['b_building_id']);
                            $CurrBuild = explode (",", $BuildQueue[0]);
                            $RestTime = $planetrow['b_building'] - time();
                            $PlanetID = $planetrow['id'];
                            $Build = BuildingQueueView::script("overview", $lang);
                            $Build .= $lang['tech'][$CurrBuild[0]] . ' (' . ($CurrBuild[1]) . ')';
                            $Build .= "<br /><div id=\"blc\" class=\"z\"><span id=\"blc-time\">" . Format::duration($RestTime) . "</span><br>"
                                . BuildingQueueView::actionForm('cancel', 1, $lang['DelFirstQueue'], 'blc-cancel') . "</div>"
                                . "<script nonce=\"" . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . "\">startBuildCountdown(" . (int) $RestTime . ");</script>\n";

                            $parse['building'] = $Build;
                        } else {
                            $parse['building'] = $lang['Free'];
                        }
                    } else {
                        $parse['building'] = $lang['Free'];
                    }
                    $parse['NumberMembersOnline'] = max(1, (int) ($StatRecord['online_players'] ?? 1));


                    $parse['users_amount'] = $game_config['users_amount'];
                    // Add a percentage bar.
                    // Calculate the percentage of fields in use.
                    $parse['case_pourcentage'] = floor($planetrow["field_current"] / PlanetFields::max($planetrow) * 100) . $lang['o/o'];
                    // Barre de remplissage
                    $parse['case_barre'] = floor($planetrow["field_current"] / PlanetFields::max($planetrow) * 100) * 4.0;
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

                    // Shipyard and defense production of the planet, as on the shipyard page.
                    $parse['shipyard_queue_block'] = \Xmke\Xnova\View\ShipyardQueueView::render(\Xmke\Xnova\Game\Shipyard::factory($planetrow, $user), $planetrow, $lang, 519);
                    $page = $MustacheEngine->render(Template::get('overview_body'), $parse);

                    Page::display($page, $lang['Planet_menu']);
                    break;
                }
        }
    }
}
