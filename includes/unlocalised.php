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

use Minifier\TinyMinify;
use Xmke\Xnova\Common\Language;

function MergeUserTechnology($user){
    $userTechnologies = Database::fetch('SELECT * FROM {{table}} WHERE `uid` = ? LIMIT 1;', "users_tech", [$user['id']]);
    if(isset($userTechnologies)){
        $user+= $userTechnologies;
    }
	return $user;
}



/**
 * Decode a stored "id,count;id,count;" fleet string into [shipId => count].
 * Unknown ships and non-positive counts are dropped.
 *
 * @return array<int, int>
 */
function ParseFleetArray(?string $fleetArray): array
{
    global $reslist;

    $ships = [];
    foreach (explode(';', (string) $fleetArray) as $group) {
        [$ship, $amount] = array_pad(explode(',', $group, 2), 2, null);
        $shipId = filter_var($ship, FILTER_VALIDATE_INT);
        $count = filter_var($amount, FILTER_VALIDATE_INT);
        if ($shipId !== false && $count !== false && $count > 0 && in_array($shipId, $reslist['fleet'], true)) {
            $ships[$shipId] = ($ships[$shipId] ?? 0) + $count;
        }
    }
    return $ships;
}

/**
 * Encode [shipId => count] back to the stored fleet string format.
 */
function BuildFleetArray(array $ships): string
{
    $fleet = '';
    foreach ($ships as $shipId => $count) {
        if ($count > 0) {
            $fleet .= (int) $shipId . ',' . (int) $count . ';';
        }
    }
    return $fleet;
}

function GetTargetDistance($OrigGalaxy, $DestGalaxy, $OrigSystem, $DestSystem, $OrigPlanet, $DestPlanet) {
    $distance = 0;

    if (($OrigGalaxy - $DestGalaxy) != 0) {
        $distance = abs($OrigGalaxy - $DestGalaxy) * 20000;
    } elseif (($OrigSystem - $DestSystem) != 0) {
        $distance = abs($OrigSystem - $DestSystem) * 5 * 19 + 2700;
    } elseif (($OrigPlanet - $DestPlanet) != 0) {
        $distance = abs($OrigPlanet - $DestPlanet) * 5 + 1000;
    } else {
        $distance = 5;
    }

    return $distance;
}

// Calculate travel time from the fleet's maximum speed.
function GetMissionDuration ($GameSpeed, $MaxFleetSpeed, $Distance, $SpeedFactor) {
    $Duration = 0;
    $Duration = round(((35000 / $GameSpeed * sqrt($Distance * 10 / $MaxFleetSpeed) + 10) / $SpeedFactor));

    return $Duration;
}

// Return the adjusted fleet speed factor.
function GetGameSpeedFactor () {
    global $game_config;

    return $game_config['fleet_speed'] / 2500;
}

/**
 *  Calculate the fleet speed using the player's technologies.
 *  Includes drive upgrades.
 */
function GetFleetMaxSpeed ($FleetArray, $Fleet, $Player) {
    global $reslist, $pricelist;

    if ($Fleet != 0) {
        $FleetArray[$Fleet] =  1;
    }
    $speedalls = array();
    foreach ($FleetArray as $Ship => $Count) {
        if ($Ship == 202) {
            if ($Player['impulse_motor_tech'] >= 5) {
                $speedalls[$Ship] = $pricelist[$Ship]['speed2'] + (($pricelist[$Ship]['speed'] * $Player['impulse_motor_tech']) * 0.2);
            } else {
                $speedalls[$Ship] = $pricelist[$Ship]['speed']  + (($pricelist[$Ship]['speed'] * $Player['combustion_tech']) * 0.1);
            }
        }
        if ($Ship == 203 or $Ship == 204 or $Ship == 209 or $Ship == 210) {
            $speedalls[$Ship] = $pricelist[$Ship]['speed'] + (($pricelist[$Ship]['speed'] * $Player['combustion_tech']) * 0.1);
        }
        if ($Ship == 205 or $Ship == 206 or $Ship == 208) {
            $speedalls[$Ship] = $pricelist[$Ship]['speed'] + (($pricelist[$Ship]['speed'] * $Player['impulse_motor_tech']) * 0.2);
        }
        if ($Ship == 211) {
            if ($Player['hyperspace_motor_tech'] >= 8) {
                $speedalls[$Ship] = $pricelist[$Ship]['speed2'] + (($pricelist[$Ship]['speed'] * $Player['hyperspace_motor_tech']) * 0.3);
            } else {
                $speedalls[$Ship] = $pricelist[$Ship]['speed']  + (($pricelist[$Ship]['speed'] * $Player['impulse_motor_tech']) * 0.2);
            }
        }
        if ($Ship == 207 or $Ship == 213 or $Ship == 214 or $Ship == 215 or $Ship == 216) {
            $speedalls[$Ship] = $pricelist[$Ship]['speed'] + (($pricelist[$Ship]['speed'] * $Player['hyperspace_motor_tech']) * 0.3);
        }
    }
    if ($Fleet != 0) {
        $ShipSpeed = isset($speedalls[$Ship]) ? $speedalls[$Ship] : 0; //pour les satellites solaires par ex
        $speedalls = $ShipSpeed;
    }

    return $speedalls;
}

// ----------------------------------------------------------------------------------------------------------------
// Calculate base fuel consumption using the player's technologies.
function GetShipConsumption ( $Ship, $Player ) {
    global $pricelist;
    if ($Player['impulse_motor_tech'] >= 5) {
        $Consumption  = $pricelist[$Ship]['consumption2'];
    } else {
        $Consumption  = $pricelist[$Ship]['consumption'];
    }

    return $Consumption;
}

// ----------------------------------------------------------------------------------------------------------------
// Calculate fuel consumption for this mission.
function GetFleetConsumption ($FleetArray, $SpeedFactor, $MissionDuration, $MissionDistance, $FleetMaxSpeed, $Player) {

    $consumption = 0;
    $basicConsumption = 0;
    foreach ($FleetArray as $Ship => $Count) {
        if ($Ship > 0) {
            $ShipSpeed         = GetFleetMaxSpeed ( array(), $Ship, $Player );
            $ShipConsumption   = GetShipConsumption ( $Ship, $Player );
            $spd               = 35000 / ($MissionDuration * $SpeedFactor - 10) * sqrt( $MissionDistance * 10 / $ShipSpeed );
            $basicConsumption  = $ShipConsumption * $Count;
            $consumption      += $basicConsumption * $MissionDistance / 35000 * (($spd / 10) + 1) * (($spd / 10) + 1);
        }
    }

    $consumption = round($consumption) + 1;

    return $consumption;
}

// ----------------------------------------------------------------------------------------------------------------
//
// Format values for display.
//

// Format a duration in days, hours, minutes and seconds.
function pretty_time ($seconds) {
    $day = floor($seconds / (24 * 3600));
    $wholeSeconds = (int) $seconds;
    $hs = intdiv($wholeSeconds, 3600) % 24;
    $ms = intdiv($wholeSeconds, 60) % 60;
    $sr = $wholeSeconds % 60;

    if ($hs < 10) { $hh = "0" . $hs; } else { $hh = $hs; }
    if ($ms < 10) { $mm = "0" . $ms; } else { $mm = $ms; }
    if ($sr < 10) { $ss = "0" . $sr; } else { $ss = $sr; }

    $time = '';
    if ($day != 0) { $time .= $day . 'j '; }
    if ($hs  != 0) { $time .= $hh . 'h ';  } else { $time .= '00h '; }
    if ($ms  != 0) { $time .= $mm . 'm ';  } else { $time .= '00m '; }
    $time .= $ss . 's';

    return $time;
}

// Format a duration in minutes.
function pretty_time_hour ($seconds) {
    $min = intdiv((int) $seconds, 60) % 60;

    $time = '';
    if ($min != 0) { $time .= $min . 'min '; }

    return $time;
}

// Format the construction time and its description.
function ShowBuildTime ($time) {
    global $lang;

    return "<br>". $lang['ConstructionTime'] .": " . pretty_time($time);
}

// ----------------------------------------------------------------------------------------------------------------
//
function add_points ($resources, $userid) {
    return false;
}

function remove_points ($resources, $userid) {
    return false;
}

function get_userdata () {
    return '';
}

// ----------------------------------------------------------------------------------------------------------------
//
// Fonction de lecture / ecriture / exploitation de templates
//
function ReadFromFile($filename) {
    $content = @file_get_contents ($filename);
    return $content;
}

function saveToFile($filename, $content) {
    $content = file_put_contents($filename, $content);
}

/*
 * @deprecated
 */
function parsetemplate($template, $array){
	foreach($array as $a => $b) {
        if(is_array($b)){
        }
        if(!is_array($b)){
            
            $template = str_replace("{{$a}}", $b, $template);

        }
	}
	return $template;
}

function getTemplate($templateName) {
    $filename = TEMPLATE_DIR . '/' . TEMPLATE_NAME . "/{$templateName}.tpl";
    $cacheFile = ROOT_PATH . 'cache/' . $templateName . '.tpl.cache';
    if (!defined('NO_TEMPLATE_CACHE') && is_readable($filename) && is_readable($cacheFile)
        && filemtime($cacheFile) >= filemtime($filename)) {
        $cached = ReadFromFile($cacheFile);
        if ($cached !== false) {
            return $cached;
        }
    }

    $fileContent = ReadFromFile($filename);
    if ($fileContent === false) {
        error_log('XNova template could not be read: ' . $templateName);
        return '';
    }
    if (!defined('NO_TEMPLATE_CACHE')) {
        $fileContent = TinyMinify::html($fileContent);
        $directory = dirname($cacheFile);
        if (is_dir($directory) && is_writable($directory) && (!is_file($cacheFile) || is_writable($cacheFile))) {
            file_put_contents($cacheFile, $fileContent, LOCK_EX);
        }
    }
    return $fileContent;
}

/**
 * String localization.
 *
 * @param string $filename
 * @param string $extension
 * @return void
 */
function includeLang($filename, $extension = '.mo')
{
    global $lang, $user;

    $pathPattern = ROOT_PATH . "language/%s/{$filename}%s";

    $locale = Language::resolve($user['lang'] ?? null);
    $fallback = sprintf($pathPattern, Language::DEFAULT_LANGUAGE, $extension);
    if (is_readable($fallback)) {
        require_once $fallback;
    }
    $localized = sprintf($pathPattern, $locale, $extension);
    if ($localized !== $fallback && is_readable($localized)) {
        require_once $localized;
    }
}

// ----------------------------------------------------------------------------------------------------------------
//
// Display the origin coordinates as a link.
function GetStartAdressLink ( $FleetRow, $FleetType ) {
    $Link  = "<a href=\"galaxy.php?mode=3&galaxy=".$FleetRow['fleet_start_galaxy']."&system=".$FleetRow['fleet_start_system']."\" ". $FleetType ." >";
    $Link .= "[".$FleetRow['fleet_start_galaxy'].":".$FleetRow['fleet_start_system'].":".$FleetRow['fleet_start_planet']."]</a>";
    return $Link;
}

// Display the target coordinates as a link.
function GetTargetAdressLink ( $FleetRow, $FleetType ) {
    $Link  = "<a href=\"galaxy.php?mode=3&galaxy=".$FleetRow['fleet_end_galaxy']."&system=".$FleetRow['fleet_end_system']."\" ". $FleetType ." >";
    $Link .= "[".$FleetRow['fleet_end_galaxy'].":".$FleetRow['fleet_end_system'].":".$FleetRow['fleet_end_planet']."]</a>";
    return $Link;
}

// Display the planet coordinates as a link.
function BuildPlanetAdressLink ( $CurrentPlanet ) {
    $Link  = "<a href=\"galaxy.php?mode=3&galaxy=".$CurrentPlanet['galaxy']."&system=".$CurrentPlanet['system']."\">";
    $Link .= "[".$CurrentPlanet['galaxy'].":".$CurrentPlanet['system'].":".$CurrentPlanet['planet']."]</a>";
    return $Link;
}

// Create a link to the hostile player.
function BuildHostileFleetPlayerLink ( $FleetRow ) {
    global $lang;

    $Link = htmlspecialchars($FleetRow['owner_name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' ';
    $Link .= "<a href=\"messages.php?mode=write&id=".$FleetRow['fleet_owner']."\">";
    $Link .= "<img src=\"skins/epicblue/img/m.gif\" alt=\"". $lang['ov_message']."\" title=\"". $lang['ov_message']."\" border=\"0\"></a>";
    return $Link;
}

function GetNextJumpWaitTime ( $CurMoon ) {
    global $resource;

    $JumpGateLevel  = $CurMoon[$resource[43]];
    $LastJumpTime   = $CurMoon['last_jump_time'];
    if ($JumpGateLevel > 0) {
        $WaitBetweenJmp = (60 * 60) * (1 / $JumpGateLevel);
        $NextJumpTime   = $LastJumpTime + $WaitBetweenJmp;
        if ($NextJumpTime >= time()) {
            $RestWait   = $NextJumpTime - time();
            $RestString = " ". pretty_time($RestWait);
        } else {
            $RestWait   = 0;
            $RestString = "";
        }
    } else {
        $RestWait   = 0;
        $RestString = "";
    }
    $RetValue['string'] = $RestString;
    $RetValue['value']  = $RestWait;

    return $RetValue;
}

/**
 * Create the fleet details popup link.
 *
 * @deprecated
 */
function CreateFleetPopupedFleetLink ( $FleetRow, $Texte, $FleetType ) {
    global $lang;

    $FleetRec     = explode(";", $FleetRow['fleet_array'] ?? '');
    $FleetPopup   = "<a href='#' onmouseover=\"return overlib('";
    $FleetPopup  .= "<table width=200>";
    foreach($FleetRec as $Item => $Group) {
        if ($Group  != '') {
            $Ship    = explode(",", $Group);
            $FleetPopup .= "<tr><td width=50% align=left><font color=white>". $lang['tech'][$Ship[0]] .":<font></td><td width=50% align=right><font color=white>". pretty_number($Ship[1]) ."<font></td></tr>";
        }
    }
    $FleetPopup  .= "</table>";
    $FleetPopup  .= "');\" onmouseout=\"return nd();\" class=\"". $FleetType ."\">". $Texte ."</a>";

    return $FleetPopup;

}

// ----------------------------------------------------------------------------------------------------------------
//
// Create the mission popup link and include resources when available.
function CreateFleetPopupedMissionLink ( $FleetRow, $Texte, $FleetType ) {
    global $lang;

    $FleetTotalC  = $FleetRow['fleet_resource_metal'] + $FleetRow['fleet_resource_crystal'] + $FleetRow['fleet_resource_deuterium'];
    if ($FleetTotalC <> 0) {
        $FRessource   = "<table width=200>";
        $FRessource  .= "<tr><td width=50% align=left><font color=white>". $lang['Metal'] ."<font></td><td width=50% align=right><font color=white>". pretty_number($FleetRow['fleet_resource_metal']) ."<font></td></tr>";
        $FRessource  .= "<tr><td width=50% align=left><font color=white>". $lang['Crystal'] ."<font></td><td width=50% align=right><font color=white>". pretty_number($FleetRow['fleet_resource_crystal']) ."<font></td></tr>";
        $FRessource  .= "<tr><td width=50% align=left><font color=white>". $lang['Deuterium'] ."<font></td><td width=50% align=right><font color=white>". pretty_number($FleetRow['fleet_resource_deuterium']) ."<font></td></tr>";
        $FRessource  .= "</table>";
    } else {
        $FRessource   = "";
    }

    if ($FRessource <> "") {
        $MissionPopup  = "<a href='#' onmouseover=\"return overlib('". $FRessource ."');";
        $MissionPopup .= "\" onmouseout=\"return nd();\" class=\"". $FleetType ."\">" . $Texte ."</a>";
    } else {
        $MissionPopup  = $Texte ."";
    }

    return $MissionPopup;
}
