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

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Template;

/**
 * Add the technology levels (users_tech) to a player record (no query when already merged).
 */
function MergeUserTechnology($user)
{
    if (!is_array($user) || !isset($user['id'])) {
        return $user;
    }
    if (array_key_exists('spy_tech', $user)) {
        return $user;
    }
    return $user + (Database::fetch('SELECT * FROM {{table}} WHERE `uid` = ? LIMIT 1;', 'users_tech', [$user['id']]) ?? []);
}

/**
 * @return array<int, int> [shipId => count]
 */
function ParseFleetArray(?string $fleetArray): array
{
    global $reslist;

    return FleetArray::decode($fleetArray, $reslist['fleet']);
}

function BuildFleetArray(array $ships): string
{
    return FleetArray::encode($ships);
}

function GetTargetDistance($OrigGalaxy, $DestGalaxy, $OrigSystem, $DestSystem, $OrigPlanet, $DestPlanet): int
{
    return Navigation::distance((int) $OrigGalaxy, (int) $DestGalaxy, (int) $OrigSystem, (int) $DestSystem, (int) $OrigPlanet, (int) $DestPlanet);
}

function GetMissionDuration($GameSpeed, $MaxFleetSpeed, $Distance, $SpeedFactor): int
{
    return Navigation::duration($GameSpeed, $MaxFleetSpeed, $Distance, (float) $SpeedFactor);
}

function GetGameSpeedFactor(): float
{
    global $game_config;

    return Navigation::gameSpeedFactor($game_config['fleet_speed']);
}

/**
 * Speeds of every ship of $FleetArray, or of the single ship $Fleet when it is not 0.
 *
 * @return array<int, float>|float
 */
function GetFleetMaxSpeed($FleetArray, $Fleet, $Player)
{
    global $pricelist;

    if ($Fleet != 0) {
        return Navigation::shipSpeed((int) $Fleet, $Player, $pricelist);
    }
    return Navigation::fleetSpeeds($FleetArray, $Player, $pricelist);
}

function GetShipConsumption($Ship, $Player): float
{
    global $pricelist;

    return Navigation::shipConsumption((int) $Ship, $Player, $pricelist);
}

function GetFleetConsumption($FleetArray, $SpeedFactor, $MissionDuration, $MissionDistance, $FleetMaxSpeed, $Player): int
{
    global $pricelist;

    return Navigation::consumption($FleetArray, (float) $SpeedFactor, $MissionDuration, $MissionDistance, $Player, $pricelist);
}

function pretty_time($seconds): string
{
    return Format::duration($seconds);
}

function pretty_time_hour($seconds): string
{
    return Format::minutes($seconds);
}

function ShowBuildTime($time): string
{
    global $lang;

    return "<br>" . $lang['ConstructionTime'] . ": " . Format::duration($time);
}

function getTemplate($templateName): string
{
    return Template::get((string) $templateName);
}

/**
 * Load a language file: the default language first, then the player's language on top.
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

// Display the origin coordinates as a link.
function GetStartAddressLink ( $FleetRow, $FleetType ) {
    $Link  = "<a href=\"galaxy.php?mode=3&galaxy=".$FleetRow['fleet_start_galaxy']."&system=".$FleetRow['fleet_start_system']."\" ". $FleetType ." >";
    $Link .= "[".$FleetRow['fleet_start_galaxy'].":".$FleetRow['fleet_start_system'].":".$FleetRow['fleet_start_planet']."]</a>";
    return $Link;
}

// Display the target coordinates as a link.
function GetTargetAddressLink ( $FleetRow, $FleetType ) {
    $Link  = "<a href=\"galaxy.php?mode=3&galaxy=".$FleetRow['fleet_end_galaxy']."&system=".$FleetRow['fleet_end_system']."\" ". $FleetType ." >";
    $Link .= "[".$FleetRow['fleet_end_galaxy'].":".$FleetRow['fleet_end_system'].":".$FleetRow['fleet_end_planet']."]</a>";
    return $Link;
}

// Display the planet coordinates as a link.
function BuildPlanetAddressLink ( $CurrentPlanet ) {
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
function CreateFleetPopupLink ( $FleetRow, $MessageText, $FleetType ) {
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
    $FleetPopup  .= "');\" onmouseout=\"return nd();\" class=\"". $FleetType ."\">". $MessageText ."</a>";

    return $FleetPopup;

}

// ----------------------------------------------------------------------------------------------------------------
//
// Create the mission popup link and include resources when available.
function CreateMissionPopupLink ( $FleetRow, $MessageText, $FleetType ) {
    global $lang;

    $FleetTotalC  = $FleetRow['fleet_resource_metal'] + $FleetRow['fleet_resource_crystal'] + $FleetRow['fleet_resource_deuterium'];
    if ($FleetTotalC <> 0) {
        $FleetResources   = "<table width=200>";
        $FleetResources  .= "<tr><td width=50% align=left><font color=white>". $lang['Metal'] ."<font></td><td width=50% align=right><font color=white>". pretty_number($FleetRow['fleet_resource_metal']) ."<font></td></tr>";
        $FleetResources  .= "<tr><td width=50% align=left><font color=white>". $lang['Crystal'] ."<font></td><td width=50% align=right><font color=white>". pretty_number($FleetRow['fleet_resource_crystal']) ."<font></td></tr>";
        $FleetResources  .= "<tr><td width=50% align=left><font color=white>". $lang['Deuterium'] ."<font></td><td width=50% align=right><font color=white>". pretty_number($FleetRow['fleet_resource_deuterium']) ."<font></td></tr>";
        $FleetResources  .= "</table>";
    } else {
        $FleetResources   = "";
    }

    if ($FleetResources <> "") {
        $MissionPopup  = "<a href='#' onmouseover=\"return overlib('". $FleetResources ."');";
        $MissionPopup .= "\" onmouseout=\"return nd();\" class=\"". $FleetType ."\">" . $MessageText ."</a>";
    } else {
        $MissionPopup  = $MessageText ."";
    }

    return $MissionPopup;
}
