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

function GalaxyRowDebris ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $Galaxy, $System, $Planet, $PlanetType ) {
	global $lang, $CurrentRC, $user, $pricelist;
	// Cdr
	$Result  = "<th style=\"white-space: nowrap;\" width=30>";
	if ($GalaxyRow) {
		if ($GalaxyRow["metal"] != 0 || $GalaxyRow["crystal"] != 0) {
			$RecNeeded = ceil(($GalaxyRow["metal"] + $GalaxyRow["crystal"]) / $pricelist[209]['capacity']);
			$RecyclersSent = min($RecNeeded, (int) $CurrentRC);
			$Result  = "<th style=\"";
			if       (($GalaxyRow["metal"] + $GalaxyRow["crystal"]) >= 10000000) {
				$Result .= "background-color: rgb(100, 0, 0);";
			} elseif (($GalaxyRow["metal"] + $GalaxyRow["crystal"]) >= 1000000) {
				$Result .= "background-color: rgb(100, 100, 0);";
			} elseif (($GalaxyRow["metal"] + $GalaxyRow["crystal"]) >= 100000) {
				$Result .= "background-color: rgb(0, 100, 0);";
			}
			$Result .= "background-image: none;\" width=30>";
			$Result .= "<a style=\"cursor: pointer;\"";
			$Tip = '';
			$Tip .= "<table width=240>";
			$Tip .= "<tr>";
			$Tip .= "<td class=c colspan=2>";
			$Tip .= $lang['Debris']." [".$Galaxy.":".$System.":".$Planet."]";
			$Tip .= "</td>";
			$Tip .= "</tr><tr>";
			$Tip .= "<th width=80>";
			$Tip .= "<img src=skins/epicblue/planeten/debris.jpg height=75 width=75 />";
			$Tip .= "</th>";
			$Tip .= "<th>";
			$Tip .= "<table>";
			$Tip .= "<tr>";
			$Tip .= "<td class=c colspan=2>".$lang['gl_resource']."</td>";
			$Tip .= "</tr><tr>";
			$Tip .= "<th>".$lang['Metal']." </th><th>". number_format( $GalaxyRow['metal'], 0, '', '.') ."</th>";
			$Tip .= "</tr><tr>";
			$Tip .= "<th>".$lang['Crystal']." </th><th>". number_format( $GalaxyRow['crystal'], 0, '', '.') ."</th>";
			$Tip .= "</tr><tr>";
			$Tip .= "<td class=c colspan=2>".$lang['gl_action']."</td>";
			$Tip .= "</tr><tr>";
			$Tip .= "<th colspan=2 align=left>";
			$Tip .= "<a href= # onclick='javascript:doit (8, ".$Galaxy.", ".$System.", ".$Planet.", ".$PlanetType.", ".$RecyclersSent.");' >". $lang['type_mission'][8] ."</a>";
			$Tip .= "</tr>";
			$Tip .= "</table>";
			$Tip .= "</th>";
			$Tip .= "</tr>";
			$Tip .= "</table>";
			$Result .= ' onmouseover="' . Html::tooltip($Tip) . '" onmouseout="return nd();">';
			$Result .= "<img src=skins/epicblue/planeten/debris.jpg height=22 width=22></a>";
		}
	}
	$Result .= "</th>";

	return $Result;
}

?>