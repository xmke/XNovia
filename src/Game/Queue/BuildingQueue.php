<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Queue;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;

/**
 * Building queue of a planet: adding, cancelling, removing, starting and completing levels.
 */
final class BuildingQueue
{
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
    public static function add( &$CurrentPlanet, $CurrentUser, $Element, $AddMode = true) {
        global $lang, $resource;

        // No work on the research lab while a research is running (ResearchQueue::labRuleApplies()).
        if ((int) $Element === 31 && !ResearchQueue::canUpgradeLab($CurrentUser)) {
            return false;
        }

        $CurrentQueue  = $CurrentPlanet['b_building_id'];
        $QueueArray = array();
        $ActualCount = 0;
        if ($CurrentQueue != 0) {
            $QueueArray    = explode ( ";", $CurrentQueue );
            $ActualCount   = count ( $QueueArray );
        } 
        
        if ($AddMode == true) {
            $BuildMode = 'build';
        } else {
            $BuildMode = 'destroy';
        }
        
        if ( $ActualCount < MAX_BUILDING_QUEUE_SIZE ) {
            $QueueID      = $ActualCount + 1;
        } else {
            $QueueID      = false;
        }

        if ( $QueueID != false ) {
            // Check whether the item is already in the queue.
            if ($QueueID > 1) {
                $InArray = 0;
                for ( $QueueElement = 0; $QueueElement < $ActualCount; $QueueElement++ ) {
                    $QueueSubArray = explode ( ",", $QueueArray[$QueueElement] );
                    if ($QueueSubArray[0] == $Element) {
                        $InArray++;
                    }
                }
            } else {
                $InArray = 0;
            }
            if ($InArray != 0) {
                $ActualLevel  = $CurrentPlanet[$resource[$Element]];
                if ($AddMode == true) {
                    $BuildLevel   = $ActualLevel + 1 + $InArray;
                    $CurrentPlanet[$resource[$Element]] += $InArray;
                    $BuildTime    = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element);
                    $CurrentPlanet[$resource[$Element]] -= $InArray;
                } else {
                    $BuildLevel   = $ActualLevel - 1 + $InArray;
                    $CurrentPlanet[$resource[$Element]] -= $InArray;
                    $BuildTime    = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element) / 2;
                    $CurrentPlanet[$resource[$Element]] += $InArray;
                }
            } else {
                $ActualLevel  = $CurrentPlanet[$resource[$Element]];
                if ($AddMode == true) {
                    $BuildLevel   = $ActualLevel + 1;
                    $BuildTime    = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element);
                } else {
                    $BuildLevel   = $ActualLevel - 1;
                    $BuildTime    = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $Element) / 2;
                }
            }

            if ($QueueID == 1) {
                $BuildEndTime = time() + $BuildTime;
            } else {
                $PrevBuild = explode (",", $QueueArray[$ActualCount - 1]);
                $BuildEndTime = $PrevBuild[3] + $BuildTime;
            }
            $QueueArray[$ActualCount]       = $Element .",". $BuildLevel .",". $BuildTime .",". $BuildEndTime .",". $BuildMode;
            $NewQueue                       = implode ( ";", $QueueArray );

            $CurrentPlanet['b_building_id'] = $NewQueue;
        }
        return $QueueID;
    }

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
    public static function cancel( &$CurrentPlanet, &$CurrentUser ) {

        $CurrentQueue  = $CurrentPlanet['b_building_id'];
        if ($CurrentQueue != 0) {
            // Split the construction queue
            $QueueArray          = explode ( ";", $CurrentQueue );
            // Count the queue entries.
            $ActualCount         = count ( $QueueArray );

            // Stockage de l'element a 'interrompre'
            $CanceledIDArray     = explode ( ",", $QueueArray[0] );
            $Element             = $CanceledIDArray[0];
            $BuildMode           = $CanceledIDArray[4]; // build or destroy

            $nb_item = $Element;
            // Later entries of the same element move one level down (cancelled
            // construction) or up (cancelled demolition).
            $LevelShift = $BuildMode === 'destroy' ? 1 : -1;

            if ($ActualCount > 1) {
                array_shift( $QueueArray );
                $NewCount        = count( $QueueArray );
                // Update the building's expected completion time.
                $BuildEndTime        = time();

                for ($ID = 0; $ID < $NewCount ; $ID++ ) {
                    $ListIDArray          = explode ( ",", $QueueArray[$ID] );

                    // Decrease the level and construction time
                    // When the canceled building appears more than once in the queue,
                    // Exemple de queue de construction :
                    // Metal mine (Level 40) | Missile silo (Level 30) | Missile silo (Level 31) | Metal mine (Level 41)

                    // Canceling the first building gives this construction queue:
                    // Missile silo (Level 30) | Missile silo (Level 31) | Metal mine (Level 40)
                    if ( $nb_item == $ListIDArray[0])
                    {
                        $ListIDArray[1]          = (int) $ListIDArray[1] + $LevelShift;
                        $ListIDArray[2]          = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $ListIDArray[0], $ListIDArray[1]);
                    }
                    $BuildEndTime        += $ListIDArray[2];
                    $ListIDArray[3]       = $BuildEndTime;
                    $QueueArray[$ID]      = implode ( ",", $ListIDArray );
                }
                $NewQueue        = implode(";", $QueueArray );
                $ReturnValue     = true;
                $BuildEndTime    = '0';
            } else {
                $NewQueue        = '0';
                $ReturnValue     = false;
                $BuildEndTime    = '0';
            }

            // Refund the resources already spent.
            // Check the mode first because demolition costs half the construction price.
            if ($BuildMode == 'destroy') {
                $ForDestroy = true;
            } else {
                $ForDestroy = false;
            }

            if ( $Element != false ) {
                // Discount paid when the construction started (entries older than the sales: none).
                $paidDiscount                  = \Xmke\Xnova\Game\Sales::clamp($CanceledIDArray[5] ?? 0);
                $Needed                        = \Xmke\Xnova\Game\ElementCost::price($CurrentUser, $CurrentPlanet, (int) $Element, true, $ForDestroy, $paidDiscount);
                $CurrentPlanet['metal']       += $Needed['metal'];
                $CurrentPlanet['crystal']     += $Needed['crystal'];
                $CurrentPlanet['deuterium']   += $Needed['deuterium'];
            }

        } else {
            $NewQueue          = '0';
            $BuildEndTime      = '0';
            $ReturnValue       = false;
        }

        $CurrentPlanet['b_building_id']  = $NewQueue;
        $CurrentPlanet['b_building']     = $BuildEndTime;

        return $ReturnValue;
    }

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
    public static function remove( &$CurrentPlanet, $CurrentUser, $QueueID ) {

        $QueueID = (int) $QueueID;
        $CurrentQueue = (string) $CurrentPlanet['b_building_id'];
        $QueueArray = $CurrentQueue !== '0' && $CurrentQueue !== '' ? explode(";", $CurrentQueue) : [];
        // Entry 1 is the building in progress (cancelled with CancelBuildingFromQueue).
        if ($QueueID > 1 && $QueueID <= count($QueueArray)) {
            {
                $ActualCount   = count ( $QueueArray );
                $ListIDArray   = explode ( ",", $QueueArray[$QueueID - 2] );
                $BuildEndTime  = (int) $ListIDArray[3];
                $ListIDArray   = explode ( ",", $QueueArray[$QueueID - 1] );
                $Element = $ListIDArray[0];
                // Later entries of the same element move one level down (removed
                // construction) or up (removed demolition).
                $LevelShift = ($ListIDArray[4] ?? 'build') === 'destroy' ? 1 : -1;
                for ($ID = $QueueID; $ID < $ActualCount; $ID++ ) {
                    $ListIDArray          = explode ( ",", $QueueArray[$ID] );
                    if ($Element == $ListIDArray[0])
                    {
                        $ListIDArray[1]          = (int) $ListIDArray[1] + $LevelShift;
                        $ListIDArray[2]          = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $ListIDArray[0], $ListIDArray[1]);
                    }
                    $BuildEndTime        += $ListIDArray[2];
                    $ListIDArray[3]       = $BuildEndTime;
                    $QueueArray[$ID - 1]  = implode ( ",", $ListIDArray );
                }
                unset ($QueueArray[$ActualCount - 1]);
                $NewQueue     = implode ( ";", $QueueArray );
            }
            $CurrentPlanet['b_building_id'] = $NewQueue;
        }

        return $QueueID;

    }

    public static function startNext( &$CurrentPlanet, $CurrentUser ) {
        global $lang, $resource;

        // Nothing to do while a construction is running, or when the queue is empty
        // (this used to write the planet on every page).
        if ($CurrentPlanet['b_building'] == 0 && (string) $CurrentPlanet['b_building_id'] !== '0' && (string) $CurrentPlanet['b_building_id'] !== '') {
            $CurrentQueue  = $CurrentPlanet['b_building_id'];
            if ($CurrentQueue != 0) {
                $QueueArray = explode ( ";", $CurrentQueue );
                $Loop       = true;
                while ($Loop == true) {
                    $ListIDArray         = explode ( ",", $QueueArray[0] );
                    $Element             = $ListIDArray[0];
                    $Level               = $ListIDArray[1];
                    $BuildTime           = $ListIDArray[2];
                    $BuildEndTime        = $ListIDArray[3];
                    $BuildMode           = $ListIDArray[4]; // build or destroy
                    $HaveNoMoreLevel     = false;

                    if ($BuildMode == 'destroy') {
                        $ForDestroy = true;
                    } else {
                        $ForDestroy = false;
                    }
                    $HaveResources = \Xmke\Xnova\Game\ElementCost::isBuyable($CurrentUser, $CurrentPlanet, $Element, true, $ForDestroy);
                    if ($ForDestroy) {
                        if ($CurrentPlanet[$resource[$Element]] == 0) {
                            $HaveResources  = false;
                            $HaveNoMoreLevel = true;
                        }
                    }
                    if ( $HaveResources == true ) {
                        // The discount paid goes with the entry (6th field): a cancellation refunds what was paid.
                        $paidDiscount                  = $ForDestroy ? 0 : \Xmke\Xnova\Game\Sales::discount((int) $Element);
                        $ListIDArray[5]                = $paidDiscount;
                        $QueueArray[0]                 = implode(",", array_slice($ListIDArray, 0, 6));
                        $Needed                        = \Xmke\Xnova\Game\ElementCost::price($CurrentUser, $CurrentPlanet, (int) $Element, true, $ForDestroy, $paidDiscount);
                        // Affordable (isBuyable above); the floor guards against rounding.
                        $CurrentPlanet['metal']        = max(0, $CurrentPlanet['metal'] - $Needed['metal']);
                        $CurrentPlanet['crystal']      = max(0, $CurrentPlanet['crystal'] - $Needed['crystal']);
                        $CurrentPlanet['deuterium']    = max(0, $CurrentPlanet['deuterium'] - $Needed['deuterium']);
                        $CurrentTime                   = time();
                        $BuildEndTime                  = $BuildEndTime;
                        $NewQueue                      = implode ( ";", $QueueArray );
                        if ($NewQueue == "") {
                            $NewQueue                      = '0';
                        }
                        $Loop                          = false;
                    } else {
                        $ElementName = $lang['tech'][$Element];
                        if ($HaveNoMoreLevel == true) {
                            $Message     = sprintf ($lang['sys_nomore_level'], $ElementName );
                        } else {
                            $Needed      = \Xmke\Xnova\Game\ElementCost::cost($CurrentUser, $CurrentPlanet, $Element, true, $ForDestroy);
                            $Message     = sprintf ($lang['sys_notenough_money'], $ElementName,
                                                    Format::number($CurrentPlanet['metal']), $lang['Metal'],
                                                    Format::number($CurrentPlanet['crystal']), $lang['Crystal'],
                                                    Format::number($CurrentPlanet['deuterium']), $lang['Deuterium'],
                                                    Format::number($Needed['metal']), $lang['Metal'],
                                                    Format::number($Needed['crystal']), $lang['Crystal'],
                                                    Format::number($Needed['deuterium']), $lang['Deuterium']);
                        }

                        Mailbox::send( $CurrentUser['id'], 1, time(), 99, $lang['sys_buildlist'], $lang['sys_buildlist_fail'], $Message);

                        array_shift( $QueueArray );
                        $ActualCount         = count ( $QueueArray );
                        if ( $ActualCount == 0 ) {
                            $BuildEndTime  = '0';
                            $NewQueue      = '0';
                            $Loop          = false;
                        }
                    }
                } // while
            } else {
                $BuildEndTime  = '0';
                $NewQueue      = '0';
            }

            // Save the update to the database.
            $CurrentPlanet['b_building']    = $BuildEndTime;
            $CurrentPlanet['b_building_id'] = $NewQueue;

            $QryUpdatePlanet  = "UPDATE {{table}} SET ";
            $QryUpdatePlanet .= "`metal` = ? , ";
            $QryUpdatePlanet .= "`crystal` = ? , ";
            $QryUpdatePlanet .= "`deuterium` = ? , ";
            $QryUpdatePlanet .= "`b_building` = ? , ";
            $QryUpdatePlanet .= "`b_building_id` = ? ";
            $QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
            $QryUpdatePlanet .= "`id` = ?;";
            Database::query($QryUpdatePlanet, 'planets', [$CurrentPlanet['metal'], $CurrentPlanet['crystal'], $CurrentPlanet['deuterium'], $CurrentPlanet['b_building'], $CurrentPlanet['b_building_id'], $CurrentPlanet['id']]);

        }

        return;
    }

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
    public static function complete( &$CurrentPlanet, &$CurrentUser ) {
        global $lang, $resource;

        // Buildings that award mining experience.
        $XPBuildings  = array(  1,  2,  3, 22, 23, 24);

        $RetValue     = false;
        if ($CurrentPlanet['b_building_id'] != 0) {
            $CurrentQueue  = $CurrentPlanet['b_building_id'];
            if ($CurrentQueue != 0) {
                $QueueArray    = explode ( ";", $CurrentQueue );
                $ActualCount   = count ( $QueueArray );
            }

            $BuildArray   = explode (",", $QueueArray[0]);
            $BuildEndTime = floor($BuildArray[3]);
            $BuildMode    = $BuildArray[4];
            $Element      = $BuildArray[0];
            array_shift ( $QueueArray );

            if ($BuildMode == 'destroy') {
                $ForDestroy = true;
            } else {
                $ForDestroy = false;
            }

            if ($BuildEndTime <= time()) {
                // Update points.
                $Needed                        = \Xmke\Xnova\Game\ElementCost::cost($CurrentUser, $CurrentPlanet, $Element, true, $ForDestroy);
                $Units                         = $Needed['metal'] + $Needed['crystal'] + $Needed['deuterium'];
                if ($ForDestroy == false) {
                    // Update mining experience.
                    if (in_array($Element, $XPBuildings)) {
                        $AddedXp                        = $Units / 1000;
                        $CurrentUser['xp_miner']       += $AddedXp;
                    }
                } else {
                    // Update mining experience.
                    if (in_array($Element, $XPBuildings)) {
                        $AddedXp                        = ($Units * 3) / 1000;
                        $CurrentUser['xp_miner']       -= $AddedXp;
                    }
                }

                $current = intval($CurrentPlanet['field_current']);
                $max     = intval($CurrentPlanet['field_max']);
                // Handle a moon.
                if ($CurrentPlanet['planet_type'] == 3) {
                    if ($Element == 41) {
                        // Base Lunaire
                        $current += 1;
                        $max     += FIELDS_BY_MOONBASIS_LEVEL;
                        $CurrentPlanet[$resource[$Element]]++;
                    } elseif ($Element != 0) {
                        if ($ForDestroy == false) {
                            $current += 1;
                            $CurrentPlanet[$resource[$Element]]++;
                        } else {
                            $current -= 1;
                            $CurrentPlanet[$resource[$Element]]--;
                        }
                    }
                } elseif ($CurrentPlanet['planet_type'] == 1) {
                    if ($ForDestroy == false) {
                        $current += 1;
                        $CurrentPlanet[$resource[$Element]]++;
                    } else {
                        $current -= 1;
                        $CurrentPlanet[$resource[$Element]]--;
                    }
                }
                if (count ( $QueueArray ) == 0) {
                    $NewQueue = 0;
                } else {
                    $NewQueue = implode (";", $QueueArray );
                }
                $CurrentPlanet['b_building']    = 0;
                $CurrentPlanet['b_building_id'] = $NewQueue;
                $CurrentPlanet['field_current'] = $current;
                $CurrentPlanet['field_max']     = $max;

                $QryUpdatePlanet  = "UPDATE {{table}} SET ";
                $QryUpdatePlanet .= Database::identifier($resource[$Element]) . ' = ?, ';
                // Reset the completion time.
                // This starts the next building in the queue.
                $QryUpdatePlanet .= "`b_building` = ? , ";
                $QryUpdatePlanet .= "`b_building_id` = ? , ";
                $QryUpdatePlanet .= "`field_current` = ?, ";
                $QryUpdatePlanet .= "`field_max` = ? ";
                $QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
                // Only the request that completes this queue entry applies it (no double level or points).
                $QryUpdatePlanet .= "`id` = ? AND `b_building_id` = ?;";
                $completed = Database::query($QryUpdatePlanet, 'planets', [$CurrentPlanet[$resource[$Element]], $CurrentPlanet['b_building'], $CurrentPlanet['b_building_id'], $CurrentPlanet['field_current'], $CurrentPlanet['field_max'], $CurrentPlanet['id'], $CurrentQueue])->rowCount() === 1;
                if (!$completed) {
                    return false;
                }
                $newLevel = (int) $CurrentPlanet[$resource[$Element]];
                $oldLevel = $ForDestroy && $Element != 41 ? $newLevel + 1 : $newLevel - 1;
                (new \Xmke\Xnova\Game\Score\ScoreChange())->levels((int) $Element, $oldLevel, $newLevel)->apply((int) $CurrentUser['id']);

                $QryUpdateUser    = "UPDATE {{table}} SET ";
                $QryUpdateUser   .= "`xp_miner` = ? ";
                $QryUpdateUser   .= "WHERE universe_id = {{universe}} AND ";
                $QryUpdateUser   .= "`id` = ?;";
                Database::query($QryUpdateUser, 'users', [$CurrentUser['xp_miner'], $CurrentUser['id']]);

                $RetValue = true;
            } else {
                $RetValue = false;
            }
        } else {
            $CurrentPlanet['b_building']    = 0;
            $CurrentPlanet['b_building_id'] = 0;

            $QryUpdatePlanet  = "UPDATE {{table}} SET ";
            $QryUpdatePlanet .= "`b_building` = ? , ";
            $QryUpdatePlanet .= "`b_building_id` = ? ";
            $QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
            $QryUpdatePlanet .= "`id` = ?;";
            Database::query($QryUpdatePlanet, 'planets', [$CurrentPlanet['b_building'], $CurrentPlanet['b_building_id'], $CurrentPlanet['id']]);

            $RetValue = false;
        }

        return $RetValue;
    }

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
    public static function update( &$CurrentPlanet, &$CurrentUser ) {
        $RetValue = false;
        if ( $CurrentPlanet['b_building_id'] != 0 ) {
            while ( $CurrentPlanet['b_building_id'] != 0 ) {
                if ( $CurrentPlanet['b_building'] <= time() ) {
                    $IsDone = BuildingQueue::complete( $CurrentPlanet, $CurrentUser );
                    if ( $IsDone == true ) {
                        BuildingQueue::startNext( $CurrentPlanet, $CurrentUser );
                    }
                    //PlanetResourceUpdate ( $CurrentUser, $CurrentPlanet, $CurrentPlanet['b_building'], false );
                } else {
                    $RetValue = true;
                    break;
                }
            }
        }
        return $RetValue;
    }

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
    public static function savePlanet( $CurrentPlanet ) {

        // Save the changes to the database.
        $QryUpdatePlanet  = "UPDATE {{table}} SET ";
        $QryUpdatePlanet .= "`b_building_id` = ?, ";
        $QryUpdatePlanet .= "`b_building` = ? ";
        $QryUpdatePlanet .= "WHERE universe_id = {{universe}} AND ";
        $QryUpdatePlanet .= "`id` = ?;";
        Database::query($QryUpdatePlanet, 'planets', [$CurrentPlanet['b_building_id'], $CurrentPlanet['b_building'], $CurrentPlanet['id']]);

        return;
    }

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
    public static function saveUser( $CurrentUser ) {

        $QryUpdateUser  = "UPDATE {{table}} SET ";
        $QryUpdateUser .= "`xp_miner` = ? ";
        $QryUpdateUser .= "WHERE universe_id = {{universe}} AND ";
        $QryUpdateUser .= "`id` = ?;";
        Database::query($QryUpdateUser, 'users', [$CurrentUser['xp_miner'], $CurrentUser["id"]]);

        return;
    }
}
