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

use Xmke\Xnova\View\Html;

function GalaxyRowMoon ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $Galaxy, $System, $Planet, $PlanetType ) {
	global $lang, $user, $HavePhalanx, $CurrentSystem, $CurrentGalaxy, $CanDestroy;

	// Moon
	$Result  = "<th style=\"white-space: nowrap;\" width=30>";
	if(isset($GalaxyRowUser['id'])){
		if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] != $user['id']) {
			$MissionType6Link = "<a href=# onclick='javascript:doit(6, ".$Galaxy.", ".$System.", ".$Planet.", ".$PlanetType.", ".$user["spy_probe_count"].");' >". $lang['type_mission'][6] ."</a><br /><br />";
		} elseif ($GalaxyRowUser['id'] == $user['id']) {
			$MissionType6Link = "";
		}
		if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] != $user['id']) {
			$MissionType1Link = "<a href=fleet.php?galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=".$Planet."&amp;planettype=".$PlanetType."&amp;target_mission=1>". $lang['type_mission'][1] ."</a><br />";
		} elseif ($GalaxyRowUser['id'] == $user['id']) {
			$MissionType1Link = "";
		}
	
		if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] != $user['id']) {
			$MissionType5Link = "<a href=fleet.php?galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=5>". $lang['type_mission'][5] ."</a><br />";
		} elseif ($GalaxyRowUser['id'] == $user['id']) {
			$MissionType5Link = "";
		}
		if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] == $user['id']) {
			$MissionType4Link = "<a href=fleet.php?galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=4>". $lang['type_mission'][4] ."</a><br />";
		} else {
			$MissionType4Link = "";
		}
	
		if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] != $user['id']) {
			if ($CanDestroy > 0) {
				$MissionType9Link = "<a href=fleet.php?galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=9>". $lang['type_mission'][9] ."</a>";
			} else {
				$MissionType9Link = "";
			}
		} elseif (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] == $user['id']) {
			$MissionType9Link = "";
		}
	}else {
		$MissionType6Link = "";
		$MissionType5Link = "";
		$MissionType1Link = "";
		$MissionType4Link = "";
		$MissionType9Link = "";
	}

	$MissionType3Link = "<a href=fleet.php?galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=3>". $lang['type_mission'][3] ."</a><br />";

	if ($GalaxyRow && isset($GalaxyRowPlanet["destroyed"]) && $GalaxyRowPlanet["destroyed"] == 0 && $GalaxyRow["id_moon"] != 0) {
		$Result .= "<a style=\"cursor: pointer;\"";
		$Tip = '';
		$Tip .= "<table width=240>";
		$Tip .= "<tr>";
		$Tip .= "<td class=c colspan=2>";
		$Tip .= $lang['Moon'].": ".Html::escape($GalaxyRowPlanet["name"])." [".$Galaxy.":".$System.":".$Planet."]";
		$Tip .= "</td>";
		$Tip .= "</tr><tr>";
		$Tip .= "<th width=80>";
		$Tip .= "<img src=skins/epicblue/planeten/mond.jpg height=75 width=75 />";
		$Tip .= "</th>";
		$Tip .= "<th>";
		$Tip .= "<table>";
		$Tip .= "<tr>";
		$Tip .= "<td class=c colspan=2>".$lang['caracters']."</td>";
		$Tip .= "</tr><tr>";
		$Tip .= "<th>".$lang['diameter']."</th>";
		$Tip .= "<th>". number_format($GalaxyRowPlanet['diameter'], 0, '', '.') ."</th>";
		$Tip .= "</tr><tr>";
		$Tip .= "<th>".$lang['temperature']."</th><th>". number_format($GalaxyRowPlanet['temp_min'], 0, '', '.') ."</th>";
		$Tip .= "</tr><tr>";
		$Tip .= "<td class=c colspan=2>".$lang['Actions']."</td>";
		$Tip .= "</tr><tr>";
		$Tip .= "<th colspan=2 align=center>";
		$Tip .= $MissionType6Link;
		$Tip .= $MissionType3Link;
		$Tip .= $MissionType4Link;
		$Tip .= $MissionType1Link;
		$Tip .= $MissionType5Link;
		$Tip .= $MissionType9Link;
		$Tip .= "</tr>";
		$Tip .= "</table>";
		$Tip .= "</th>";
		$Tip .= "</tr>";
		$Tip .= "</table>";
		$Result .= ' onmouseover="' . Html::tooltip($Tip) . '" onmouseout="return nd();">';
		$Result .= "<img src=skins/epicblue/planeten/small/s_mond.jpg height=22 width=22>";
		$Result .= "</a>";
	}
	$Result .= "</th>";

	return $Result;
}

?>
