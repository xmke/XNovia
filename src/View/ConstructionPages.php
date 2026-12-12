<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\CostText;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Player;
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
        global $lang, $resource, $reslist, $game_config;

        PlanetFields::refresh( $CurrentPlanet );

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
                // The queue worker completes and starts the entries at the same time: the action
                // is saved only on the queue it was made on, otherwise read again and made again.
                for ($attempt = 0; $attempt < 3; $attempt++) {
                    $before = [(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']];
                    switch($TheCommand){
                        case 'cancel':
                            // Cancel the first building of the queue (refund and queue saved together).
                            BuildingQueue::cancel( $CurrentPlanet, $CurrentUser );
                            break;
                        case 'remove':
                            // Remove a queue entry (not the first one)
                            BuildingQueue::remove( $CurrentPlanet, $CurrentUser, $ListID );
                            break;
                        case 'insert':
                            // Add an item to the queue (paid and started by the queue worker).
                            BuildingQueue::add( $CurrentPlanet, $CurrentUser, $Element, true );
                            break;
                        case 'destroy':
                            // Tear down a building already present on the planet
                            BuildingQueue::add( $CurrentPlanet, $CurrentUser, $Element, false );
                            break;
                        default:
                            break;
                    } // switch
                    $after = [(string) $CurrentPlanet['b_building_id'], (string) $CurrentPlanet['b_building']];
                    if ($after !== $before && ($TheCommand === 'cancel' || BuildingQueue::savePlanet($CurrentPlanet, $before))) {
                        break; // saved
                    }
                    if ($after === $before && $TheCommand !== 'cancel') {
                        break; // nothing to do (queue full, no such entry)
                    }
                    self::reload($CurrentPlanet);
                }
            } elseif ($bThisIsCheated == true) {
                http_response_code(400);
                exit;
            }
        }

        $Queue = BuildingQueueView::render( $CurrentPlanet, $CurrentUser );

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
                    $parse['sale'] = \Xmke\Xnova\Game\Sales::discount((int) $Element);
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

                    $BuildingPage .= Template::renderString($SubTemplate, $parse);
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

        $page                          = Template::render('buildings_builds', $parse);

        Page::display($page, $lang['BuildNextLevel']);
    }

    public static function research(&$CurrentPlanet, $CurrentUser, $InResearch, $ThePlanet)
    {
        global $lang, $resource, $reslist;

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
                        // The resources move by difference (the background worker adds the
                        // production to the same row), and only once: the research must still be
                        // the one read above, and a start must find the resources it pays.
                        $sign  = $TheCommand == 'cancel' ? 1 : -1;
                        try {
                        $saved = Database::transaction(static function () use ($WorkingPlanet, $CurrentUser, $costs, $sign, $ThePlanet): bool {
                            $planetGuard = $sign > 0
                                ? ' AND `b_tech_id` = ?'
                                : ' AND `b_tech_id` = 0 AND `metal` >= ? AND `crystal` >= ? AND `deuterium` >= ?';
                            $guardValues = $sign > 0
                                ? [$ThePlanet['b_tech_id']]
                                : [$costs['metal'], $costs['crystal'], $costs['deuterium']];
                            $planet = Database::query(
                                'UPDATE {{table}} SET `b_tech_id` = ?, `b_tech` = ?, `b_tech_discount` = ?, '
                                . '`metal` = GREATEST(`metal` + ?, 0), `crystal` = GREATEST(`crystal` + ?, 0), `deuterium` = GREATEST(`deuterium` + ?, 0) '
                                . 'WHERE universe_id = {{universe}} AND `id` = ?' . $planetGuard,
                                'planets',
                                [$WorkingPlanet['b_tech_id'], $WorkingPlanet['b_tech'], (int) ($WorkingPlanet['b_tech_discount'] ?? 0),
                                 $sign * $costs['metal'], $sign * $costs['crystal'], $sign * $costs['deuterium'], $WorkingPlanet['id'], ...$guardValues]
                            );
                            if ($planet->rowCount() !== 1) {
                                return false;
                            }
                            // One research at a time for the player.
                            $user = Database::query(
                                'UPDATE {{table}} SET `b_tech_planet` = ? WHERE universe_id = {{universe}} AND `id` = ?' . ($sign > 0 ? '' : ' AND `b_tech_planet` = 0'),
                                'users', [$CurrentUser['b_tech_planet'], $CurrentUser['id']]
                            );
                            if ($user->rowCount() !== 1 && $sign < 0) {
                                throw new \UnexpectedValueException('research already running', 409);
                            }
                            return true;
                        });
                        } catch (\UnexpectedValueException $refused) {
                            if ($refused->getCode() !== 409) {
                                throw $refused;
                            }
                            $saved = false;
                        }
                        if (!$saved) {
                            // Changed by another request: the page shows the stored state.
                            $WorkingPlanet = array_merge($WorkingPlanet, Database::fetch(
                                'SELECT `b_tech_id`, `b_tech`, `b_tech_discount`, `metal`, `crystal`, `deuterium` FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?',
                                'planets', [$WorkingPlanet['id']]
                            ) ?? []);
                            $InResearch = $WorkingPlanet['b_tech_id'] != 0;
                        }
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
                    $RowParse['sale']        = \Xmke\Xnova\Game\Sales::discount((int) $Tech);
                    $RowParse['tech_price']  = \Xmke\Xnova\View\CostText::price($CurrentUser, $CurrentPlanet, $Tech);
                    $SearchTime              = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Tech);
                    $RowParse['search_time'] = CostText::buildTime($SearchTime);
                    $RowParse['tech_restp']  = $lang['Rest_ress'] ." ". \Xmke\Xnova\View\CostText::remaining($CurrentUser, $CurrentPlanet, $Tech, true);
                    $CanBeDone               = \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $CurrentPlanet, $Tech);

                    // Choose the contents of the last cell in the row.
                    $RowParse += ['link_locked' => false, 'link_form' => false, 'link_script' => '', 'link_none' => false, 'next_level' => false];
                    if (!$InResearch) {
                        $LevelToDo = 1 + $CurrentUser[$resource[$Tech]];
                        $RowParse['next_level'] = $LevelToDo == 1 ? false : $LevelToDo;
                        // The lab being built or upgraded blocks research (configuration).
                        if ($CanBeDone && ResearchQueue::labAvailable( $CurrentPlanet )) {
                            $RowParse['link_form'] = true;
                        } else {
                            $RowParse['link_locked'] = true;
                        }
                    } elseif ($ThePlanet["b_tech_id"] == $Tech) {
                        // This technology is being researched
                        $bloc = $lang + ['csrf_token' => Csrf::token()];
                        if ($ThePlanet['id'] != $CurrentPlanet['id']) {
                            // Research is taking place on another planet.
                            $bloc['tech_time']   = $ThePlanet["b_tech"] - time();
                            $bloc['tech_planet'] = $ThePlanet["name"];
                            $bloc['tech_home']   = $ThePlanet["id"];
                            $bloc['tech_id']     = $ThePlanet["b_tech_id"];
                        } else {
                            // Research on the current planet
                            $bloc['tech_time']   = $CurrentPlanet["b_tech"] - time();
                            $bloc['tech_planet'] = false;
                            $bloc['tech_home']   = $CurrentPlanet["id"];
                            $bloc['tech_id']     = $CurrentPlanet["b_tech_id"];
                        }
                        $RowParse['link_script'] = Template::renderString($TechScrTPL, $bloc);
                    } else {
                        // Technology not being researched
                        $RowParse['link_none'] = true;
                    }
                    $TechnoList            .= Template::renderString($TechRowTPL, $RowParse);
                }
            }
        }

        $PageParse                = $lang;
        $PageParse['noresearch']  = $NoResearchMessage;
        $PageParse['technolist']  = $TechnoList;
        $Page                     = Template::render('buildings_research', $PageParse);

        Page::display( $Page, $lang['Research'] );
    }

    /** Reads the planet again (queues, levels, units, resources) after another request changed it. */
    private static function reload(array &$planet): void
    {
        $fresh = Database::fetch('SELECT ' . \Xmke\Xnova\Game\PlayerPlanets::columns() . ' FROM ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN . ' WHERE p.universe_id = {{universe}} AND p.id = ?', '', [$planet['id']]);
        if ($fresh !== null) {
            $planet = array_merge($planet, $fresh);
        }
    }

    /**
     * Puts the orders in the shipyard queue and saves them. The queue worker delivers units at
     * the same time: an order saved on a queue that changed meanwhile is made again on the queue
     * read again.
     * @param array<int, int> $orders element => count
     */
    private static function order(array &$planet, array $user, array $orders): Shipyard
    {
        for ($attempt = 0; ; $attempt++) {
            $shipyard = Shipyard::reload($planet, $user);
            foreach ($orders as $shipId => $count) {
                $shipyard->appendQueue($shipId, $count);
            }
            $saved = $shipyard->save();
            if ($shipyard->saved) {
                $planet = $saved;
                return $shipyard;
            }
            self::reload($planet);
            if ($attempt >= 2) {
                return Shipyard::reload($planet, $user); // not saved: the page shows the stored queue
            }
        }
    }

    public static function shipyard(&$currentPlanet, &$currentUser)
    {
        global $lang, $resource;

        // Without a shipyard nothing can be built
        if (!isset($currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]]) || $currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]] == 0) {
            Page::message($lang['need_hangar'], $lang['tech'][Element::ID_BUILDING_SHIPYARD]);
            return;
        }

        $shipyard = Shipyard::factory($currentPlanet, $currentUser);
        if (isset($_POST['fmenge']) && is_array($_POST['fmenge'])) {
            $orders = [];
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

                $orders[$shipId] = $count;
            }
            $shipyard = self::order($currentPlanet, $currentUser, $orders);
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
                // Quantity field, only when the element can be built
                $maxElements = $shipyard->getMaximumBuildableElementsCount($shipId);
                if (MAX_FLEET_OR_DEFS_PER_ROW > 0 && $maxElements > MAX_FLEET_OR_DEFS_PER_ROW) {
                    $maxElements = MAX_FLEET_OR_DEFS_PER_ROW;
                }
                $PageTable .= Template::render('buildings_unit_row', self::unitRow($currentUser, $currentPlanet, (int) $shipId, $BuildOneElementTime, $CanBuildOne ? ++$tableIndex : false, $maxElements, false));
            }
        }

        // Production queue (orders, units left, next unit, end times).
        $BuildQueue = ShipyardQueueView::render($shipyard, $currentPlanet, $lang);

        $parse = $lang + ['csrf_token' => Csrf::token()];
        // The page markup is in $PageTable.
        $parse['buildlist']    = $PageTable;
        // The active construction queue is in $BuildQueue.
        $parse['buildinglist'] = $BuildQueue;
        $page = Template::render('buildings_fleet', $parse);

        Page::display($page, $lang['Fleet']);
    }

    public static function defenses( &$currentPlanet, $currentUser ) {
        global $lang, $resource;

        // Without a shipyard nothing can be built
        if (!isset($currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]]) || $currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]] == 0) {
            Page::message($lang['need_hangar'], $lang['tech'][Element::ID_BUILDING_SHIPYARD]);
            return;
        }

        $shipyard = Shipyard::factory($currentPlanet, $currentUser);
        if (isset($_POST['fmenge']) && is_array($_POST['fmenge'])) {
            $orders = self::quantities($_POST['fmenge']);
            if ($orders === null) {
                // Nothing is ordered: stock, resources and queue stay as they are.
                http_response_code(400);
                Page::message($lang['shipyard_invalid_quantity'], $lang['Defense']);
            }
            $shipyard = self::order($currentPlanet, $currentUser, $orders);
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
                // Quantity field, only when the element can be built
                $maxElements = $shipyard->getMaximumBuildableElementsCount($shipId);
                $tab = false;
                $full = '';
                if (bccomp($maxElements, 0) > 0) {
                    $tab = ++$TabIndex;
                    if (MAX_FLEET_OR_DEFS_PER_ROW > 0 && $maxElements > MAX_FLEET_OR_DEFS_PER_ROW) {
                        $maxElements = MAX_FLEET_OR_DEFS_PER_ROW;
                    }
                } elseif ($shipyard->remainingRoom($shipId) === 0) {
                    // Only when the limit itself is reached (a lack of resources shows no field, as for any unit).
                    $full = $lang[in_array($shipId, [Element::ID_DEFENSE_SMALL_SHIELD_DOME, Element::ID_DEFENSE_LARGE_SHIELD_DOME]) ? 'shipyard_limit_reached' : 'shipyard_silo_full'] ?? '';
                }
                $PageTable .= Template::render('buildings_unit_row', self::unitRow($currentUser, $currentPlanet, (int) $shipId, $BuildOneElementTime, $tab, $maxElements, true, $full));
            }
        }

        // Production queue (orders, units left, next unit, end times).
        $BuildQueue = ShipyardQueueView::render($shipyard, $currentPlanet, $lang);
        $parse = $lang + ['csrf_token' => Csrf::token(), 'silo_status' => self::siloStatus($shipyard)];
        // The page markup is in $PageTable.
        $parse['buildlist']    = $PageTable;
        // The active construction queue is in $BuildQueue.
        $parse['buildinglist'] = $BuildQueue;
        // fragmento de template
        $page = Template::render('buildings_defense', $parse);

        Page::display($page, $lang['Defense']);

    }

    /**
     * Quantities of a defense order (fmenge: element => count), each a whole number, zero or more
     * (an empty field is 0); null when one is not: the order is refused as a whole.
     * @return array<int, int>|null element => count, zeros left out
     */
    public static function quantities(mixed $input): ?array
    {
        if (!is_array($input)) {
            return null;
        }
        $orders = [];
        foreach ($input as $shipId => $count) {
            $count = is_string($count) ? trim($count) : $count;
            if ($count === '' || $count === null) {
                continue;
            }
            $count = filter_var($count, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($count === false || filter_var($shipId, FILTER_VALIDATE_INT) === false) {
                return null;
            }
            if ($count > 0) {
                $orders[(int) $shipId] = $count;
            }
        }
        return $orders;
    }

    /** Capacity, slots taken (queue included), free slots and missiles of each type still possible. */
    private static function siloStatus(Shipyard $shipyard): string
    {
        global $lang;
        $silo = $shipyard->missileSilo();
        if ($silo['capacity'] === 0 && $silo['used'] === 0) {
            return '';
        }
        return Language::format($lang['shipyard_silo_status'] ?? '', [
            'used' => Format::number($silo['used']), 'capacity' => Format::number($silo['capacity']), 'free' => Format::number($silo['free']),
            'abm' => Format::number($silo['max'][Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE]),
            'ipm' => Format::number($silo['max'][Element::ID_SPECIAL_INTERPLANETARY_MISSILE]),
        ]);
    }

    /**
     * Data of a shipyard or defense row (template buildings_unit_row): $tab is the tab index of
     * the quantity field (false: no field), $full the message shown instead of it.
     */
    private static function unitRow(array $user, array $planet, int $shipId, $buildTime, $tab, $maxElements, bool $defense, string $full = ''): array
    {
        global $lang, $resource;

        $count = (int) $planet[$resource[$shipId]];
        return [
            'id' => $shipId,
            'name' => $lang['tech'][$shipId],
            'description' => $lang['res']['descriptions'][$shipId],
            'dispo' => $lang['dispo'],
            // Units owned; the production queue script raises it as units are delivered.
            'count' => $count,
            'count_label' => Format::number($count),
            'thumbnail' => \Xmke\Xnova\View\SaleRibbon::thumbnail($shipId),
            'price' => \Xmke\Xnova\View\CostText::price($user, $planet, $shipId, false),
            'time' => CostText::buildTime($buildTime),
            'defense' => $defense,
            'buildable' => $tab !== false,
            'tab' => $tab,
            'max_args' => json_encode(['fmenge:' . $shipId, (string) $maxElements]),
            'max_label' => number_format((float) $maxElements, 0, ',', '.'),
            'full' => $full,
        ];
    }
}
