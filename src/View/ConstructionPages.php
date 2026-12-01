<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\CostText;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Shipyard;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Queue\BuildingQueue;
use Xmke\Xnova\View\BuildingQueueView;
use Xmke\Xnova\Game\Queue\ResearchQueue;

/**
 * Buildings, research, shipyard and defense pages.
 */
final class ConstructionPages
{
    public static function buildings(&$CurrentPlanet, $CurrentUser) {
        global $lang, $resource, $reslist, $game_config, $MustacheEngine;

        PlanetFields::refresh( $CurrentPlanet );
        // The queue and the player are saved only when this page changed them.
        $QueueBefore = [(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']];
        $XpBefore    = $CurrentUser['xp_miner'];

        // Available buildings by planet type.
        $Allowed['1'] = array(  1,  2,  3,  4, 12, 14, 15, 21, 22, 23, 24, 31, 33, 34, 44);
        $Allowed['3'] = array( 12, 14, 21, 22, 23, 24, 34, 41, 42, 43);

        // Process requested construction actions.
        if (isset($_POST['cmd'])) {
            // Handle a construction request.
            $bThisIsCheated = false;
            $bDoItNow       = false;
            $TheCommand     = $_POST['cmd'];
            $Element        = isset($_POST['building']) ? $_POST['building'] : "";
            $ListID         = isset($_POST['listid']) ? $_POST['listid'] : "";
            if ( !empty ( $Element )) {
                if ( !strchr ( $Element, " ") ) {
                    if ( !strchr ( $Element, ",") ) {
                    if ( !strchr ( $Element, ";") ) {
                        if (in_array( trim($Element), $Allowed[$CurrentPlanet['planet_type']])) {
                            $bDoItNow = true;
                        } else {
                            $bThisIsCheated = true;
                        }
                    } else {
                        $bThisIsCheated = true;
                    }
                    } else {
                    $bThisIsCheated = true;
                }
                } else {
                    $bThisIsCheated = true;
                }
            } elseif ( isset ( $ListID ) && !empty($ListID)) {
                $bDoItNow = true;
            }
            if ($bDoItNow == true) {
                switch($TheCommand){
                    case 'cancel':
                        // Cancel the first building of the queue
                        BuildingQueue::cancel( $CurrentPlanet, $CurrentUser );
                        break;
                    case 'remove':
                        // Remove a queue entry (not the first one)

                        BuildingQueue::remove( $CurrentPlanet, $CurrentUser, $ListID );
                        break;
                    case 'insert':
                        // Add an item to the queue.
                        BuildingQueue::add( $CurrentPlanet, $CurrentUser, $Element, true );
                        break;
                    case 'destroy':
                        // Tear down a building already present on the planet
                        BuildingQueue::add( $CurrentPlanet, $CurrentUser, $Element, false );
                        break;
                    default:
                        break;
                } // switch
            } elseif ($bThisIsCheated == true) {
                http_response_code(400);
                exit;
            }
        }

        BuildingQueue::startNext( $CurrentPlanet, $CurrentUser );

        $Queue = BuildingQueueView::render( $CurrentPlanet, $CurrentUser );

        if ([(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']] !== $QueueBefore) {
            BuildingQueue::savePlanet( $CurrentPlanet );
        }
        if ($CurrentUser['xp_miner'] != $XpBefore) {
            BuildingQueue::saveUser( $CurrentUser );
        }

        if ($Queue['lenght'] < MAX_BUILDING_QUEUE_SIZE) {
            $CanBuildElement = true;
        } else {
            $CanBuildElement = false;
        }

        $SubTemplate         = Template::get('buildings_builds_row');
        $BuildingPage        = "";
        foreach($lang['tech'] as $Element => $ElementName) {
            if (in_array($Element, $Allowed[$CurrentPlanet['planet_type']])) {
                $CurrentMaxFields      = PlanetFields::max($CurrentPlanet);
                if ($CurrentPlanet["field_current"] < ($CurrentMaxFields - $Queue['lenght'])) {
                    $RoomIsOk = true;
                } else {
                    $RoomIsOk = false;
                }

                if (\Xmke\Xnova\Game\TechTree::isAvailable($CurrentUser, $CurrentPlanet, $Element)) {
                    $HaveResources        = \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $CurrentPlanet, $Element, true, false);
                    $parse                 = array();
                    $parse['i'] = $Element;
                    $parse['csrf_token'] = Csrf::token();
                    $BuildingLevel         = $CurrentPlanet[$resource[$Element]];
                    $parse['nivel']        = ($BuildingLevel == 0) ? "" : " (". $lang['level'] ." ". $BuildingLevel .")";
                    $parse['n']            = $ElementName;
                    $parse['descriptions'] = $lang['res']['descriptions'][$Element];
                    $ElementBuildTime      = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element);
                    $parse['time']         = CostText::buildTime($ElementBuildTime);
                    $parse['price']        = \Xmke\Xnova\View\CostText::price($CurrentUser, $CurrentPlanet, $Element);
                    $parse['rest_price']   = \Xmke\Xnova\View\CostText::remaining($CurrentUser, $CurrentPlanet, $Element);
                    $parse['energy']       = CostText::energy($CurrentUser, $CurrentPlanet, $Element);
                    $NextBuildLevel        = $CurrentPlanet[$resource[$Element]] + 1;

                    $parse["BuildClickLabel"] = $lang['BuildFirstLevel'];
                    $parse["BuildStartOK"]    = false;

                    if ($RoomIsOk && $CanBuildElement) {
                        if ($Queue['lenght'] == 0) {
                            if ($NextBuildLevel == 1) {
                                $parse["BuildClickLabel"] = $lang['BuildFirstLevel'];
                                if ( $HaveResources == true ) {
                                    $parse["BuildStartOK"]    = true;
                                } else {
                                    $parse["BuildStartOK"]    = false;
                                }
                            } else {
                                $parse["BuildClickLabel"] = $lang['BuildNextLevel'] ." ". $NextBuildLevel;
                                if ( $HaveResources == true ) {
                                    $parse["BuildStartOK"]    = true;
                                } else {
                                    $parse["BuildStartOK"]    = false;
                                }
                            }
                        } else {
                            $parse["BuildClickLabel"] = $lang['InBuildQueue'];
                            $parse["BuildStartOK"]    = true;
                        }
                    } elseif ($RoomIsOk && !$CanBuildElement) {
                        if ($NextBuildLevel == 1) {
                            $parse["BuildClickLabel"] = $lang['BuildFirstLevel'];
                            $parse["BuildStartOK"]    = false;
                        } else {
                            $parse["BuildClickLabel"] = $lang['BuildNextLevel'] ." ". $NextBuildLevel;
                            $parse["BuildStartOK"]    = false;
                        }
                    } else {
                        $parse["BuildClickLabel"] = $lang['NoMoreSpace'];
                        $parse["BuildStartOK"]    = false;
                    }
                    // Research lab: not while a research is running (checked last, it wins).
                    if ($Element == 31 && !ResearchQueue::canUpgradeLab($CurrentUser)) {
                        $parse["BuildClickLabel"] = $lang['in_working'];
                        $parse["BuildStartOK"]    = false;
                    }

                    $BuildingPage .= $MustacheEngine->render($SubTemplate, $parse);
                }
            }
        }

        $parse                         = $lang;

        // Show the construction queue when it is not empty
        if ($Queue['lenght'] > 0) {
            $parse['BuildListScript']  = BuildingQueueView::script( "buildings", $lang);
            $parse['BuildList']        = $Queue['buildlist'];
        } else {
            $parse['BuildListScript']  = "";
            $parse['BuildList']        = "";
        }

        $parse['planet_field_current'] = $CurrentPlanet["field_current"];
        $parse['planet_field_max']     = $CurrentPlanet['field_max'] + ($CurrentPlanet[$resource[33]] * 5);
        $parse['field_libre']          = $parse['planet_field_max']  - $CurrentPlanet['field_current'];

        $parse['BuildingsList']        = $BuildingPage;

        $page                          = $MustacheEngine->render(Template::get('buildings_builds'), $parse);

        Page::display($page, $lang['BuildNextLevel']);
    }

    public static function research(&$CurrentPlanet, $CurrentUser, $InResearch, $ThePlanet)
    {
        global $lang, $resource, $reslist, $MustacheEngine;

        $CurrentUser = Player::withTechnology($CurrentUser);

        $NoResearchMessage = "";
        $bContinue         = true;
        // A research lab is required
        if ($CurrentPlanet[$resource[31]] == 0) {
            Page::message($lang['no_laboratory'], $lang['Research']);
        }
        // Is the lab being upgraded?
        if (!ResearchQueue::labAvailable( $CurrentPlanet )) {
            $NoResearchMessage = $lang['labo_on_update'];
            $bContinue         = false;
        }

        // Process requested construction actions.
        if (isset($_POST['cmd'])) {
            $TheCommand = $_POST['cmd'];
            $Techno     = ($_POST['tech'] ?? null);
            if ( is_numeric($Techno) ) {
                if ( in_array($Techno, $reslist['tech']) ) {
                    // The technology has already been validated.
                    if ( is_array ($ThePlanet) ) {
                        $WorkingPlanet = $ThePlanet;
                    } else {
                        $WorkingPlanet = $CurrentPlanet;
                    }
                    switch($TheCommand){
                        case 'cancel':
                            if ($ThePlanet['b_tech_id'] == $Techno) {
                                // Refund what was paid: the discount of the sale when the research started.
                                $paidDiscount                 = \Xmke\Xnova\Game\Sales::clamp($WorkingPlanet['b_tech_discount'] ?? 0);
                                $costs                        = \Xmke\Xnova\Game\ElementCost::price($CurrentUser, $WorkingPlanet, (int) $Techno, true, false, $paidDiscount);
                                $WorkingPlanet['metal']      += $costs['metal'];
                                $WorkingPlanet['crystal']    += $costs['crystal'];
                                $WorkingPlanet['deuterium']  += $costs['deuterium'];
                                $WorkingPlanet['b_tech_id']   = 0;
                                $WorkingPlanet["b_tech"]      = 0;
                                $WorkingPlanet['b_tech_discount'] = 0;
                                $CurrentUser['b_tech_planet'] = 0;
                                $UpdateData                   = true;
                                $InResearch                   = false;
                            }
                            break;
                        case 'search':
                            // $bContinue is false while the research lab of this planet is in the building queue.
                            if ( $bContinue && \Xmke\Xnova\Game\TechTree::isAvailable($CurrentUser, $WorkingPlanet, $Techno) &&
                                 \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $WorkingPlanet, $Techno) ) {
                                $WorkingPlanet['b_tech_discount'] = \Xmke\Xnova\Game\Sales::discount((int) $Techno);
                                $costs                        = \Xmke\Xnova\Game\ElementCost::price($CurrentUser, $WorkingPlanet, (int) $Techno, true, false, $WorkingPlanet['b_tech_discount']);
                                $WorkingPlanet['metal']       = max(0, $WorkingPlanet['metal'] - $costs['metal']);
                                $WorkingPlanet['crystal']     = max(0, $WorkingPlanet['crystal'] - $costs['crystal']);
                                $WorkingPlanet['deuterium']   = max(0, $WorkingPlanet['deuterium'] - $costs['deuterium']);
                                $WorkingPlanet["b_tech_id"]   = $Techno;
                                $WorkingPlanet["b_tech"]      = time() + \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $WorkingPlanet, $Techno);
                                $CurrentUser["b_tech_planet"] = $WorkingPlanet["id"];
                                $UpdateData                   = true;
                                $InResearch                   = true;
                            }
                            break;
                    }
                    if ($UpdateData == true) {
                        $QryUpdatePlanet  = "UPDATE {{table}} SET ";
                        $QryUpdatePlanet .= "`b_tech_id` = ?, ";
                        $QryUpdatePlanet .= "`b_tech` = ?, ";
                        $QryUpdatePlanet .= "`b_tech_discount` = ?, ";
                        $QryUpdatePlanet .= "`metal` = ?, ";
                        $QryUpdatePlanet .= "`crystal` = ?, ";
                        $QryUpdatePlanet .= "`deuterium` = ? ";
                        $QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
                        $QryUpdatePlanet .= "`id` = ?;";
                        Database::query($QryUpdatePlanet, 'planets', [$WorkingPlanet['b_tech_id'], $WorkingPlanet['b_tech'], (int) ($WorkingPlanet['b_tech_discount'] ?? 0), $WorkingPlanet['metal'], $WorkingPlanet['crystal'], $WorkingPlanet['deuterium'], $WorkingPlanet['id']]);

                        $QryUpdateUser  = "UPDATE {{table}} SET ";
                        $QryUpdateUser .= "`b_tech_planet` = ? ";
                        $QryUpdateUser .= "WHERE universe_id = {{universe}} AND ";
                        $QryUpdateUser .= "`id` = ?;";
                        Database::query($QryUpdateUser, 'users', [$CurrentUser['b_tech_planet'], $CurrentUser['id']]);
                    }
                    if ( is_array ($ThePlanet) ) {
                        $ThePlanet     = $WorkingPlanet;
                    } else {
                        $CurrentPlanet = $WorkingPlanet;
                        if ($TheCommand == 'search') {
                            $ThePlanet = $CurrentPlanet;
                        }
                    }
                }
            } else {
                http_response_code(400);
                exit;
                $bContinue = false;
                
            }
        }

        $TechRowTPL = Template::get('buildings_research_row');
        $TechScrTPL = Template::get('buildings_research_script');
        $TechnoList = "";
        foreach($lang['tech'] as $Tech => $TechName) {
            if ($Tech > 105 && $Tech <= 199) {
                if ( \Xmke\Xnova\Game\TechTree::isAvailable($CurrentUser, $CurrentPlanet, $Tech)) {
                    $RowParse                = $lang;
                    $RowParse['tech_id']     = $Tech;
                    $building_level          = $CurrentUser[$resource[$Tech]];
                    $RowParse['tech_level']  = ($building_level == 0) ? "" : "( ". $lang['level']. " ".$building_level." )";
                    $RowParse['tech_name']   = $TechName;
                    $RowParse['tech_descr']  = $lang['res']['descriptions'][$Tech];
                    $RowParse['tech_price']  = \Xmke\Xnova\View\CostText::price($CurrentUser, $CurrentPlanet, $Tech);
                    $SearchTime              = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Tech);
                    $RowParse['search_time'] = CostText::buildTime($SearchTime);
                    $RowParse['tech_restp']  = $lang['Rest_ress'] ." ". \Xmke\Xnova\View\CostText::remaining($CurrentUser, $CurrentPlanet, $Tech, true);
                    $CanBeDone               = \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $CurrentPlanet, $Tech);

                    // Choose the contents of the last cell in the row.
                    if (!$InResearch) {
                        $LevelToDo = 1 + $CurrentUser[$resource[$Tech]];
                        if ($CanBeDone) {
                            if (!ResearchQueue::labAvailable( $CurrentPlanet )) {
                                // The lab is being built or upgraded
                                // The configuration disallows research during
                                // while the lab is being upgraded
                                if ($LevelToDo == 1) {
                                    $TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."</font>";
                                } else {
                                    $TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."<br>".$lang['level']." ".$LevelToDo."</font>";
                                }
                            } else {
                                $TechnoLink = '<form class="xn-link-form" action="index.php?page=buildings&mode=research" method="post">'
                                    . '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">'
                                    . '<input type="hidden" name="tech" value="' . (int) $Tech . '">'
                                    . '<button class="xn-link" type="submit" name="cmd" value="search">';
                                if ($LevelToDo == 1) {
                                    $TechnoLink .= "<font color=#00FF00>". $lang['Rechercher'] ."</font>";
                                } else {
                                    $TechnoLink .= "<font color=#00FF00>". $lang['Rechercher'] ."<br>".$lang['level']." ".$LevelToDo."</font>";
                                }
                                $TechnoLink .= "</button></form>";
                            }
                        } else {
                            if ($LevelToDo == 1) {
                                $TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."</font>";
                            } else {
                                $TechnoLink  = "<font color=#FF0000>". $lang['Rechercher'] ."<br>".$lang['level']." ".$LevelToDo."</font>";
                            }
                        }

                    } else {
                        // Construction is in progress.
                        if ($ThePlanet["b_tech_id"] == $Tech) {
                            // This technology is being researched
                            $bloc = $lang + ['csrf_token' => Csrf::token()];
                            if ($ThePlanet['id'] != $CurrentPlanet['id']) {
                                // Research is taking place on another planet.
                                $bloc['tech_time']  = $ThePlanet["b_tech"] - time();
                                $bloc['tech_name']  = $lang['on'] ."<br />". Html::escape($ThePlanet["name"]);
                                $bloc['tech_home']  = $ThePlanet["id"];
                                $bloc['tech_id']    = $ThePlanet["b_tech_id"];
                            } else {
                                // Research on the current planet
                                $bloc['tech_time']  = $CurrentPlanet["b_tech"] - time();
                                $bloc['tech_name']  = "";
                                $bloc['tech_home']  = $CurrentPlanet["id"];
                                $bloc['tech_id']    = $CurrentPlanet["b_tech_id"];
                            }
                            $TechnoLink  = $MustacheEngine->render($TechScrTPL, $bloc);
                        } else {
                            // Technology not being researched
                            $TechnoLink  = "<center>-</center>";
                        }
                    }
                    $RowParse['tech_link']  = $TechnoLink;
                    $TechnoList            .= $MustacheEngine->render($TechRowTPL, $RowParse);
                }
            }
        }

        $PageParse                = $lang;
        $PageParse['noresearch']  = $NoResearchMessage;
        $PageParse['technolist']  = $TechnoList;
        $Page                     = $MustacheEngine->render(Template::get('buildings_research'), $PageParse);

        Page::display( $Page, $lang['Research'] );
    }

    public static function shipyard(&$currentPlanet, &$currentUser)
    {
        global $lang, $resource, $MustacheEngine;

        // Without a shipyard nothing can be built
        if (!isset($currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]]) || $currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]] == 0) {
            Page::message($lang['need_hangar'], $lang['tech'][Element::ID_BUILDING_SHIPYARD]);
            return;
        }

        $shipyard = Shipyard::factory($currentPlanet, $currentUser);
        if (isset($_POST['fmenge']) && is_array($_POST['fmenge'])) {
            foreach ($_POST['fmenge'] as $shipId => $count) {
                $shipId = intval($shipId);
                if (in_array($shipId, $resource)) {
                    continue;
                }
                $count = intval($count);
                if ($count <= 0) {
                    continue;
                }

                if ($shipId == Element::ID_SHIP_DEATH_STAR && $currentUser['rpg_destroyer'] == 1) { // FIXME: Officers
                    $count = $count * 2;
                }

                $shipyard->appendQueue($shipId, $count);
            }
            $currentPlanet = $shipyard->save();
        }

        // -------------------------------------------------------------------------------------------------------
        // Build the shipyard page.
        $tableIndex = 0;
        $types = \Xmke\Xnova\Game\GameData::types();
        $PageTable = "";
        foreach ($types[Element::TYPE_SHIP] as $shipId) {
            if ($shipyard->checkAvailability($shipId)) {
                // Available to build.
                // Check that at least one unit can be bought
                $CanBuildOne         = \Xmke\Xnova\Game\ElementCost::isBuyable($currentUser, $currentPlanet, $shipId, false);
                // Calculate the build time.
                $BuildOneElementTime = $shipyard->getBuildTime($shipId, 1);
                // Current availability.
                $shipIdCount        = $currentPlanet[$resource[$shipId]];
                // Units owned; the production queue script raises it as units are delivered.
                $shipIdNbre         = '<span data-unit-count="' . (int) $shipId . '" data-base="' . (int) $shipIdCount . '" data-label="' . Html::escape($lang['dispo']) . '"'
                    . ($shipIdCount == 0 ? ' hidden' : '') . '> (' . $lang['dispo'] . ': ' . Format::number($shipIdCount) . ')</span>';
                $shipIdName = $lang["tech"][$shipId];

                // Build the three cells in this item row.
                // Start the row.
                $PageTable .= "\n<tr>";

                // Thumbnail with a link to the information page
                $PageTable .= "<th class=l>";
                $PageTable .= "<a href=index.php?page=infos&gid=".$shipId.">";
                $PageTable .= "<img border=0 src=\"skins/epicblue/gebaeude/".$shipId.".gif\" align=top width=120 height=120></a>";
                $PageTable .= "</th>";

                // Description
                $PageTable .= "<td class=l>";
                $PageTable .= "<a href=index.php?page=infos&gid=".$shipId.">".$shipIdName."</a> ".$shipIdNbre."<br />";
                $PageTable .= "".$lang['res']['descriptions'][$shipId]."<br />";
                // Show the price and any missing resources.
                $PageTable .= \Xmke\Xnova\View\CostText::price($currentUser, $currentPlanet, $shipId, false);
                // Construction time
                $PageTable .= CostText::buildTime($BuildOneElementTime);
                $PageTable .= "</td>";

                // Case nombre d'elements a construire
                $PageTable .= "<th class=k>";
                    // Quantity field, only when the element can be built
                if ($CanBuildOne) {
                   $tableIndex++;
                   $PageTable .= "<input type=text id=\"fmenge:{$shipId}\" name=fmenge[".$shipId."] alt='".$lang['tech'][$shipId]."' value=0 tabindex=".$tableIndex.">";
                }

                $maxElements = $shipyard->getMaximumBuildableElementsCount($shipId);

                if (MAX_FLEET_OR_DEFS_PER_ROW > 0 && $maxElements > MAX_FLEET_OR_DEFS_PER_ROW) {
                    $maxElements = MAX_FLEET_OR_DEFS_PER_ROW;
                }

                if ($CanBuildOne) {
                    //@todo
                    $PageTable .= '<br /><a data-click="set-value" data-args="' . Html::escape(json_encode(['fmenge:' . $shipId, (string) $maxElements])) . '" style="cursor:pointer;">max ('.number_format($maxElements, 0, ',', '.').')</a>';
                }

                // Finish the three-cell row.
                $PageTable .= "</tr>";
            }
        }

        // Production queue (orders, units left, next unit, end times).
        $BuildQueue = ShipyardQueueView::render($shipyard, $currentPlanet, $lang);

        $parse = $lang + ['csrf_token' => Csrf::token()];
        // The page markup is in $PageTable.
        $parse['buildlist']    = $PageTable;
        // The active construction queue is in $BuildQueue.
        $parse['buildinglist'] = $BuildQueue;
        $page = $MustacheEngine->render(Template::get('buildings_fleet'), $parse);

        Page::display($page, $lang['Fleet']);
    }

    public static function defenses( &$currentPlanet, $currentUser ) {
        global $lang, $resource, $MustacheEngine;

        // Without a shipyard nothing can be built
        if (!isset($currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]]) || $currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]] == 0) {
            Page::message($lang['need_hangar'], $lang['tech'][Element::ID_BUILDING_SHIPYARD]);
            return;
        }

        $shipyard = Shipyard::factory($currentPlanet, $currentUser);
        if (isset($_POST['fmenge']) && is_array($_POST['fmenge'])) {
            foreach ($_POST['fmenge'] as $shipId => $count) {
                $shipId = intval($shipId);
                if (in_array($shipId, $resource)) {
                    continue;
                }
                $count = intval($count);

                $shipyard->appendQueue($shipId, $count);
            }
            $currentPlanet = $shipyard->save();
        }

        // -------------------------------------------------------------------------------------------------------
        // Build the shipyard page.
        $TabIndex  = 0;
        $PageTable = "";
        $types = \Xmke\Xnova\Game\GameData::types();
        foreach ($types[Element::TYPE_DEFENSE] as $shipId) {
            if ($shipyard->checkAvailability($shipId)) {
                // Available to build.

                // Calculate the build time.
                $BuildOneElementTime = $shipyard->getBuildTime($shipId, 1);
                // Current availability.
                $shipIdCount        = $currentPlanet[$resource[$shipId]];
                // Units owned; the production queue script raises it as units are delivered.
                $shipIdNbre         = '<span data-unit-count="' . (int) $shipId . '" data-base="' . (int) $shipIdCount . '" data-label="' . Html::escape($lang['dispo']) . '"'
                    . ($shipIdCount == 0 ? ' hidden' : '') . '> (' . $lang['dispo'] . ': ' . Format::number($shipIdCount) . ')</span>';
                $shipIdName = $lang["tech"][$shipId];

                // Build the three cells in this item row.
                // Start the row.
                $PageTable .= "\n<tr>";

                // Thumbnail with a link to the information page
                $PageTable .= "<th class=l>";
                $PageTable .= "<a href=index.php?page=infos&gid=".$shipId.">";
                $PageTable .= "<img border=0 src=\"skins/epicblue/gebaeude/".$shipId.".gif\" align=top width=120 height=120></a>";
                $PageTable .= "</th>";

                // Description
                $PageTable .= "<td class=l>";
                $PageTable .= "<a href=index.php?page=infos&gid=".$shipId.">".$shipIdName."</a> ".$shipIdNbre."<br>";
                $PageTable .= "".$lang['res']['descriptions'][$shipId]."<br>";
                // Show the price and any missing resources.
                $PageTable .= \Xmke\Xnova\View\CostText::price($currentUser, $currentPlanet, $shipId, false);
                // Construction time
                $PageTable .= CostText::buildTime($BuildOneElementTime);
                $PageTable .= "</td>";

                // Case nombre d'elements a construire
                $PageTable .= "<td class=k>";
                // Quantity field, only when the element can be built
                $maxElements = $shipyard->getMaximumBuildableElementsCount($shipId);
                if (bccomp($maxElements, 0) > 0) {
                    $TabIndex++;
                    $PageTable .= "<input type=\"text\" id=\"fmenge:{$shipId}\" name=\"fmenge[".$shipId."]\" alt='".$lang['tech'][$shipId]."' size=5 maxlength=5 value=0 tabindex=".$TabIndex.">";

                    if (MAX_FLEET_OR_DEFS_PER_ROW > 0 && $maxElements > MAX_FLEET_OR_DEFS_PER_ROW) {
                        $maxElements = MAX_FLEET_OR_DEFS_PER_ROW;
                    }
                    //@todo
                    $PageTable .= '<br /><a data-click="set-value" data-args="' . Html::escape(json_encode(['fmenge:' . $shipId, (string) $maxElements])) . '" style="cursor:pointer;">max ('.number_format($maxElements, 0, ',', '.').')</a>';
                } elseif ($shipyard->remainingRoom($shipId) === 0) {
                    // Only when the limit itself is reached (a lack of resources shows no field, as for any unit).
                    $full = in_array($shipId, [Element::ID_DEFENSE_SMALL_SHIELD_DOME, Element::ID_DEFENSE_LARGE_SHIELD_DOME]) ? 'shipyard_limit_reached' : 'shipyard_silo_full';
                    $PageTable .= '<span style="color:red">' . Html::escape($lang[$full] ?? '') . '</span>';
                }
                $PageTable .= '</td>';

                // Finish the three-cell row.
                $PageTable .= "</tr>";
            }
        }

        // Production queue (orders, units left, next unit, end times).
        $BuildQueue = ShipyardQueueView::render($shipyard, $currentPlanet, $lang);
        $parse = $lang + ['csrf_token' => Csrf::token()];
        // The page markup is in $PageTable.
        $parse['buildlist']    = $PageTable;
        // The active construction queue is in $BuildQueue.
        $parse['buildinglist'] = $BuildQueue;
        // fragmento de template
        $page = $MustacheEngine->render(Template::get('buildings_defense'), $parse);

        Page::display($page, $lang['Defense']);

    }
}
