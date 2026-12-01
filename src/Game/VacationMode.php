<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;

/**
 * Vacation mode of a player.
 */
final class VacationMode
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
    public static function isActive($CurrentUser){
           global $game_config;

           if($CurrentUser['vacation_mode'] == 1){
             Database::query('UPDATE {{table}} SET
                       metal_perhour = ?,
                       crystal_perhour = ?,
                       deuterium_perhour = ?,
                       metal_mine_percent = \'0\',
                       crystal_mine_percent = \'0\',
                       deuterium_synthesizer_percent = \'0\',
                       solar_plant_percent = \'0\',
                       fusion_plant_percent = \'0\',
                       solar_satellite_percent = \'0\'
                     WHERE universe_id = {{universe}} AND `id_owner` = ? AND `planet_type` = \'1\' ', 'planets', [$game_config['metal_basic_income'], $game_config['crystal_basic_income'], $game_config['deuterium_basic_income'], $CurrentUser['id']]);
              
              return true;
           }
           return false;
        }
}
