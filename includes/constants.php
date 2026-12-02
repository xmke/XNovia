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

define('ADMINEMAIL', "admin@xnova-ng.org");
define('GAMEURL', 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/');

// Size of the universe: MAX_GALAXY_IN_WORLD, MAX_SYSTEM_IN_GALAXY and MAX_PLANET_IN_SYSTEM are
// settings of each universe, defined by Lobby\UniverseSettings::defineSize() at start.

define('LEVEL_ADMIN', 3);
define('LEVEL_OPERATOR', 2);
define('LEVEL_MODERATOR', 1);
define('LEVEL_PLAYER', 0);

// Number of columns in espionage reports.
define('SPY_REPORT_ROW'           , 2);

// Fields granted per lunar base level.
define('FIELDS_BY_MOONBASIS_LEVEL', 4);

// Maximum number of colonies per player
define('MAX_PLAYER_PLANETS'       , 9);
// Maximum number of entries in the building queue.

define('MAX_BUILDING_QUEUE_SIZE'  , 5);
// Maximum units in one shipyard queue entry.
define('MAX_FLEET_OR_DEFS_PER_ROW', 100000000);
// Multiplier for exceeding the storage limit.
// 1.0 means 100%, 1.1 means 110%, and so on.
define('MAX_OVERFLOW'             , 1.1);
// Control whether administrators appear on the records page.
// 0 includes administrators.
// 1 excludes administrators.
define('SHOW_ADMIN_IN_RECORDS'    , 0);

// Defaults for newly created colonies and planets.
define('BASE_STORAGE_SIZE'        , 10000); // ResourceUpdate::storageCapacity() at level 0
define('BUILD_METAL'              , 500);
define('BUILD_CRYSTAL'            , 500);
define('BUILD_DEUTERIUM'          , 0);

// Seconds between two writes of a player's online status (onlinetime, current page).
define('ONLINE_STATUS_INTERVAL', 60);
