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

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;

function GalaxyRowPlanet ( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $Galaxy, $System, $Planet, $PlanetType ) {
	global $lang, $user, $HavePhalanx, $CurrentSystem, $CurrentGalaxy;

	// Planet (image)
	$Result  = "<th width=30>";
	if(isset($GalaxyRowPlanet) && isset($GalaxyRowPlanet['id_owner'])){

		if ($GalaxyRow && $GalaxyRowPlanet["destroyed"] == 0 && $GalaxyRow["id_planet"] != 0) {
			if ($HavePhalanx <> 0) {
				if (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']) {
					if ($GalaxyRowPlanet["galaxy"] == $CurrentGalaxy) {
						$Range = \Xmke\Xnova\Game\Range::phalanx((int) $HavePhalanx );
						$SystemLimitMin = max(1, $CurrentSystem - $Range);
						$SystemLimitMax = $CurrentSystem + $Range;
						if ($System <= $SystemLimitMax) {
							if ($System >= $SystemLimitMin) {
								$PhalanxTypeLink = "<a href=# onclick=fenster('phalanx.php?galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=".$Planet."&amp;planettype=".$PlanetType."&amp;".Csrf::query()."') >".$lang['gl_phalanx']."</a><br />";
							} else {
								$PhalanxTypeLink = "";
							}
						} else {
							$PhalanxTypeLink = "";
						}
					} else {
						$PhalanxTypeLink = "";
					}
				} else {
					$PhalanxTypeLink = "";
				}
			} else {
				$PhalanxTypeLink = "";
			}

			if (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']) {
				$MissionType6Link = "<a href=# onclick='javascript:doit(6, ".$Galaxy.", ".$System.", ".$Planet.", ".$PlanetType.", ".$user["spy_probe_count"].");' >". $lang['type_mission'][6] ."</a><br /><br />";
			} elseif (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) == $user['id']) {
				$MissionType6Link = "";
			}
			if (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']) {
				$MissionType1Link = "<a href=fleet.php?galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=".$Planet."&amp;planettype=".$PlanetType."&amp;target_mission=1>". $lang['type_mission'][1] ."</a><br />";
			} elseif (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) == $user['id']) {
				$MissionType1Link = "";
			}
			if (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']) {
				$MissionType5Link = "<a href=fleet.php?galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=5>". $lang['type_mission'][5] ."</a><br />";
			} elseif (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) == $user['id']) {
				$MissionType5Link = "";
			}
			if (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) == $user['id']) {
				$MissionType4Link = "<a href=fleet.php?galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=4>". $lang['type_mission'][4] ."</a><br />";
			} elseif (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']) {
				$MissionType4Link = "";
			}
			$MissionType3Link = "<a href=fleet.php?galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=3>". $lang['type_mission'][3] ."</a>";

			$Result .= "<a style=\"cursor: pointer;\"";
			$Tip = '';
			$Tip .= "<table width=240>";
			$Tip .= "<tr>";
			$Tip .= "<td class=c colspan=2>";
			$Tip .= $lang['gl_planet'] ." ". Html::escape($GalaxyRowPlanet["name"]) ." [".$Galaxy.":".$System.":".$Planet."]";
			$Tip .= "</td>";
			$Tip .= "</tr>";
			$Tip .= "<tr>";
			$Tip .= "<th width=80>";
			$Tip .= "<img src=skins/epicblue/planeten/small/s_". $GalaxyRowPlanet["image"] .".jpg height=75 width=75 />";
			$Tip .= "</th>";
			$Tip .= "<th align=left>";
			$Tip .= $MissionType6Link;
			$Tip .= $PhalanxTypeLink;
			$Tip .= $MissionType1Link;
			$Tip .= $MissionType5Link;
			$Tip .= $MissionType4Link;
			$Tip .= $MissionType3Link;
			$Tip .= "</th>";
			$Tip .= "</tr>";
			$Tip .= "</table>";
			$Result .= ' onmouseover="' . Html::tooltip($Tip) . '" onmouseout="return nd();">';
			$Result .= "<img src=skins/epicblue/planeten/small/s_". $GalaxyRowPlanet["image"] .".jpg height=30 width=30>";

			$Result .= "</a>";
		}
	}
	$Result .= "</th>";

	return $Result;
}

?>