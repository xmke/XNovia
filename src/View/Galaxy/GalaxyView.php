<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View\Galaxy;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\UserText;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Galaxy\GalaxyView;

/**
 * Galaxy page: system selector, rows, tooltips and scripts.
 */
final class GalaxyView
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
    public static function abandonedMoon($moonRow) {
        if (($moonRow['destroyed'] + 172800) <= time() && $moonRow['destroyed'] != 0) {
            $query = Database::query('DELETE FROM {{table}} WHERE id = ?', "moons", [$moonRow['id']]);
        }
    }

    public static function abandonedPlanet(&$planet) {
        if ($planet['destroyed'] <= time()) {
            $id = $planet['id'];
            Database::query('DELETE FROM {{table}} WHERE id=?', 'planets', [$id]);
            Database::query('DELETE FROM {{table}} WHERE id_planet=?', 'galaxy', [$id]);
        }
    }

    public static function legend() {
        global $lang;

        $Result  = "<a href=# style=\"cursor: pointer;\"";
        $Tip = '';

        $Tip .= "<table width=240>";
        $Tip .= "<tr>";
        $Tip .= "<td class=c colspan=2>".$lang['Legend']."</td>";
        $Tip .= "</tr><tr>";
        $Tip .= "<td width=220>".$lang['Strong_player']."</td><td><span class=strong>".$lang['strong_player_shortcut']."</span></td>";
        $Tip .= "</tr><tr>";
        $Tip .= "<td width=220>".$lang['Weak_player']."</td><td><span class=noob>".$lang['weak_player_shortcut']."</span></td>";
        $Tip .= "</tr><tr>";
        $Tip .= "<td width=220>".$lang['Way_vacation']."</td><td><span class=vacation>".$lang['vacation_shortcut']."</span></td>";
        $Tip .= "</tr><tr>";
        $Tip .= "<td width=220>".$lang['Pendent_user']."</td><td><span class=banned>".$lang['banned_shortcut']."</span></td>";
        $Tip .= "</tr><tr>";
        $Tip .= "<td width=220>".$lang['Inactive_7_days']."</td><td><span class=inactive>".$lang['inactif_7_shortcut']."</span></td>";
        $Tip .= "</tr><tr>";
        $Tip .= "<td width=220>".$lang['Inactive_28_days']."</td><td><span class=longinactive>".$lang['inactif_28_shortcut']."</span></td>";
        $Tip .= "</tr><tr>";
        $Tip .= "<td width=220>Admin</td><td><font color=lime><blink>A</blink></font></td>";
        $Tip .= "</tr>";
        $Tip .= "</table>";
        $Result .= ' onmouseover="' . Html::tooltip($Tip, '') . '" onmouseout="return nd();">';
        $Result .= $lang['Legend']."</a>";

        return $Result;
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
    public static function actions( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, $PlanetType ) {
        global $lang, $user, $CurrentMIP, $CurrentSystem, $CurrentGalaxy;
        // Icones action
        $Result  = "<th style=\"white-space: nowrap;\" width=125>";
        if (isset($GalaxyRowPlayer['id']) && $GalaxyRowPlayer['id'] != $user['id']) {

            if ($CurrentMIP <> 0) {
                if (isset($GalaxyRowPlayer["id"]) && $GalaxyRowPlayer["id"] != $user['id']) {
                    if ($GalaxyRowPlanet["galaxy"] == $CurrentGalaxy) {
                        $Range = \Xmke\Xnova\Game\Range::missile($user);
                        $SystemLimitMin = $CurrentSystem - $Range;
                        if ($SystemLimitMin < 1) {
                            $SystemLimitMin = 1;
                        }
                        $SystemLimitMax = $CurrentSystem + $Range;
                        if ($System <= $SystemLimitMax) {
                            if ($System >= $SystemLimitMin) {
                                $MissileBtn = true;
                            } else {
                                $MissileBtn = false;
                            }
                        } else {
                            $MissileBtn = false;
                        }
                    } else {
                        $MissileBtn = false;
                    }
                } else {
                    $MissileBtn = false;
                }
            } else {
                $MissileBtn = false;
            }

            if ($GalaxyRowPlayer && $GalaxyRowPlanet["destroyed"] == 0) {
                if ($user["settings_esp"] == "1" &&
                    $GalaxyRowPlayer['id']) {
                    $Result .= "<a href=# onclick=\"javascript:doit(6, ".$Galaxy.", ".$System.", ".$Planet.", 1, ".$user["spy_probe_count"].");\" >";
                    $Result .= "<img src=skins/epicblue/img/e.gif alt=\"".$lang['gl_spy']."\" title=\"".$lang['gl_spy']."\" border=0></a>";
                    $Result .= "&nbsp;";
                }
                if ($user["settings_wri"] == "1" &&
                    $GalaxyRowPlayer['id']) {
                    $Result .= "<a href=index.php?page=messages&mode=write&id=".$GalaxyRowPlayer["id"].">";
                    $Result .= "<img src=skins/epicblue/img/m.gif alt=\"".$lang['gl_sendmess']."\" title=\"".$lang['gl_sendmess']."\" border=0></a>";
                    $Result .= "&nbsp;";
                }
                if ($user["settings_bud"] == "1" &&
                    $GalaxyRowPlayer['id']) {
                    $Result .= "<a href=index.php?page=buddy&a=2&amp;u=".$GalaxyRowPlayer['id']." >";
                    $Result .= "<img src=skins/epicblue/img/b.gif alt=\"".$lang['gl_buddyreq']."\" title=\"".$lang['gl_buddyreq']."\" border=0></a>";
                    $Result .= "&nbsp;";
                }
                if ($user["settings_mis"] == "1" AND
                    $MissileBtn == true          &&
                    $GalaxyRowPlayer['id']) {
                    $Result .= "<a href=index.php?page=galaxy&mode=2&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&current=".$user['current_planet']." >";
                    $Result .= "<img src=skins/epicblue/img/r.gif alt=\"".$lang['gl_mipattack']."\" title=\"".$lang['gl_mipattack']."\" border=0></a>";
                }
            }
        }
        $Result .= "</th>";

        return $Result;
    }

    public static function ally(array $alliance): string
    {
        global $lang;
        if ($alliance === []) {
            return '<th width="80"></th>';
        }

        $id = (int) $alliance['id'];
        $members = (int) $alliance['members'];
        $label = $lang['gl_membre'] . ($members > 1 ? 's' : '');
        $website = UserText::url($alliance['ally_web'] ?? '');
        $tooltip = '<table width="240"><tr><td class="c">' . $lang['Alliance'] . ' '
            . htmlspecialchars($alliance['ally_name']) . ' ' . $lang['gl_with'] . ' ' . $members . ' ' . $label
            . '</td></tr><tr><td><a href="index.php?page=alliance&mode=ainfo&amp;a=' . $id . '">' . $lang['gl_ally_internal']
            . '</a></td></tr><tr><td><a href="index.php?page=stat&who=2">' . $lang['gl_stats'] . '</a></td></tr>';
        if ($website !== '') {
            $tooltip .= '<tr><td><a href="' . $website . '" target="_blank" rel="noopener noreferrer">'
                . $lang['gl_ally_web'] . '</a></td></tr>';
        }
        $tooltip .= '</table>';
        $handler = 'return overlib(' . json_encode($tooltip, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)
            . ', STICKY, MOUSEOFF, DELAY, 750, CENTER, OFFSETX, -40, OFFSETY, -40);';
        return '<th width="80"><a style="cursor:pointer" onmouseover="' . htmlspecialchars($handler)
            . '" onmouseout="return nd();">' . htmlspecialchars($alliance['ally_tag']) . '</a></th>';
    }

    public static function debris( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $Galaxy, $System, $Planet, $PlanetType ) {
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

    public static function moon( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $Galaxy, $System, $Planet, $PlanetType ) {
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
                $MissionType1Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=".$Planet."&amp;planettype=".$PlanetType."&amp;target_mission=1>". $lang['type_mission'][1] ."</a><br />";
            } elseif ($GalaxyRowUser['id'] == $user['id']) {
                $MissionType1Link = "";
            }
        
            if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] != $user['id']) {
                $MissionType5Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=5>". $lang['type_mission'][5] ."</a><br />";
            } elseif ($GalaxyRowUser['id'] == $user['id']) {
                $MissionType5Link = "";
            }
            if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] == $user['id']) {
                $MissionType4Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=4>". $lang['type_mission'][4] ."</a><br />";
            } else {
                $MissionType4Link = "";
            }
        
            if (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] != $user['id']) {
                if ($CanDestroy > 0) {
                    $MissionType9Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=9>". $lang['type_mission'][9] ."</a>";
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

        $MissionType3Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=3>". $lang['type_mission'][3] ."</a><br />";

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

    public static function planet( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $Galaxy, $System, $Planet, $PlanetType ) {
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
                                    $PhalanxTypeLink = "<a href=# onclick=fenster('index.php?page=phalanx&galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=".$Planet."&amp;planettype=".$PlanetType."&amp;".Csrf::query()."') >".$lang['gl_phalanx']."</a><br />";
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
                    $MissionType1Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=".$Planet."&amp;planettype=".$PlanetType."&amp;target_mission=1>". $lang['type_mission'][1] ."</a><br />";
                } elseif (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) == $user['id']) {
                    $MissionType1Link = "";
                }
                if (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']) {
                    $MissionType5Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=5>". $lang['type_mission'][5] ."</a><br />";
                } elseif (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) == $user['id']) {
                    $MissionType5Link = "";
                }
                if (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) == $user['id']) {
                    $MissionType4Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=4>". $lang['type_mission'][4] ."</a><br />";
                } elseif (($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']) {
                    $MissionType4Link = "";
                }
                $MissionType3Link = "<a href=index.php?page=fleet&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."&planettype=".$PlanetType."&target_mission=3>". $lang['type_mission'][3] ."</a>";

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

    public static function planetName( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $Galaxy, $System, $Planet, $PlanetType ) {
        global $lang, $user, $HavePhalanx, $CurrentSystem, $CurrentGalaxy;

        $ownerId = $GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner'] ?? 0;

        // Planet name.
        $Result  = "<th style=\"white-space: nowrap;\" width=130>";

        if (isset($GalaxyRowUser['ally_id']) && $GalaxyRowUser['ally_id'] == $user['ally_id'] AND
            $GalaxyRowUser['id']      != $user['id']      AND
            $user['ally_id']          != '') {
            $TextColor = "<font color=\"green\">";
            $EndColor  = "</font>";
        } elseif (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] == $user['id']) {
            $TextColor = "<font color=\"red\">";
            $EndColor  = "</font>";
        } else {
            $TextColor = '';
            $EndColor  = "";
        }

        if (isset($GalaxyRowPlanet['last_update']) && $GalaxyRowPlanet['last_update'] > (time()-59 * 60) AND
            $ownerId != $user['id']) {
            $Inactivity = Format::minutes(time() - $GalaxyRowPlanet['last_update']);
        }
        if ($GalaxyRowPlanet && $GalaxyRowPlanet["destroyed"] == 0) {
            if ($HavePhalanx <> 0) {
                if ($GalaxyRowPlanet["galaxy"] == $CurrentGalaxy) {
                    $Range = \Xmke\Xnova\Game\Range::phalanx((int) $HavePhalanx );
                    if ($CurrentGalaxy + $Range <= $CurrentSystem AND
                        $CurrentSystem >= $CurrentGalaxy - $Range) {
                        $PhalanxTypeLink = "<a href=# onclick=fenster('index.php?page=phalanx&galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=".$Planet."&amp;planettype=".$PlanetType."&amp;".Csrf::query()."')  title=\"".$lang['gl_phalanx']."\">".Html::escape($GalaxyRowPlanet['name'])."</a><br />";
                    } else {
                        $PhalanxTypeLink = Html::escape($GalaxyRowPlanet['name']);
                    }
                } else {
                    $PhalanxTypeLink = Html::escape($GalaxyRowPlanet['name']);
                }
            } else {
                $PhalanxTypeLink = Html::escape($GalaxyRowPlanet['name']);
            }

            $Result .= $TextColor . $PhalanxTypeLink . $EndColor;

            if ($GalaxyRowPlanet['last_update']  > (time()-59 * 60) AND
                $ownerId != $user['id']) {
                if ($GalaxyRowPlanet['last_update']  > (time()-10 * 60) AND
                    $ownerId != $user['id']) {
                    $Result .= "(*)";
                } else {
                    $Result .= " (".$Inactivity.")";
                }
            }
        } elseif (isset($GalaxyRowPlanet["destroyed"]) && $GalaxyRowPlanet["destroyed"] != 0) {
            $Result .= $lang['gl_destroyedplanet'];
        }

        $Result .= "</th>";

        return $Result;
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
    public static function position( $Planet, $GalaxyRow ) {
        // Pos
        $Result  = "<th width=30>";
        $Result .= "<a href=\"#\"";
        if ($GalaxyRow) {
            $Result .= " tabindex=\"". ($Planet + 1) ."\"";
        }
        $Result .= ">". $Planet ."</a>";
        $Result .= "</th>";

        return $Result;
    }

    public static function user($GalaxyRowPlanet, $GalaxyRowUser, $CurrentPoints, $User2Points) {
        global $lang, $user, $game_config;

        // Player
        $Result  = "<th width=150>";
        if(isset($GalaxyRowPlanet)){
            if ($GalaxyRowUser && isset($GalaxyRowPlanet["destroyed"]) && $GalaxyRowPlanet["destroyed"] == 0) {
                $NoobProt = $game_config['noobprotection'] ?? 0;
                $NoobTime = $game_config['noobprotectiontime'] ?? 0;
                $NoobMulti = $game_config['noobprotectionmulti'] ?? 0;
                $RowUserPoints = $User2Points['total_points'] ?? 0;
                $CurrentLevel = $CurrentPoints * $NoobMulti;
                $RowUserLevel = $RowUserPoints * $NoobMulti;
                if       ($GalaxyRowUser['banned'] == 1 AND
                          $GalaxyRowUser['vacation_mode'] == 1) {
                    $StatusLabel = $lang['vacation_shortcut']." <a href=\"index.php?page=banned\"><span class=\"banned\">".$lang['banned_shortcut']."</span></a>";
                    $StatusOpen  = "<span class=\"vacation\">";
                } elseif ($GalaxyRowUser['banned'] == 1) {
                    $StatusLabel = "<a href=\"index.php?page=banned\"><span class=\"banned\">".$lang['banned_shortcut']."</span></a>";
                    $StatusOpen  = "";
                } elseif ($GalaxyRowUser['vacation_mode'] == 1) {
                    $StatusLabel = "<span class=\"vacation\">".$lang['vacation_shortcut']."</span>";
                    $StatusOpen  = "<span class=\"vacation\">";
                } elseif ($GalaxyRowUser['onlinetime'] < (time()-60 * 60 * 24 * 7) AND
                          $GalaxyRowUser['onlinetime'] > (time()-60 * 60 * 24 * 28)) {
                    $StatusLabel = "<span class=\"inactive\">".$lang['inactif_7_shortcut']."</span>";
                    $StatusOpen  = "<span class=\"inactive\">";
                } elseif ($GalaxyRowUser['onlinetime'] < (time()-60 * 60 * 24 * 28)) {
                    $StatusLabel = "<span class=\"inactive\">".$lang['inactif_7_shortcut']."</span><span class=\"longinactive\"> ".$lang['inactif_28_shortcut']."</span>";
                    $StatusOpen  = "<span class=\"longinactive\">";
                } elseif ($RowUserLevel < $CurrentPoints AND
                          $NoobProt == 1 AND
                          $NoobTime * 1000 > $RowUserPoints) {
                    $StatusLabel = "<span class=\"noob\">".$lang['weak_player_shortcut']."</span>";
                    $StatusOpen  = "<span class=\"noob\">";
                } elseif ($RowUserPoints > $CurrentLevel AND
                          $NoobProt == 1 AND
                          $NoobTime * 1000 > $CurrentPoints) {
                    $StatusLabel = $lang['strong_player_shortcut'];
                    $StatusOpen  = "<span class=\"strong\">";
                } else {
                    $StatusLabel = "";
                    $StatusOpen  = "";
                }
                $PlayerRank = isset($User2Points['total_rank']) ? $User2Points['total_rank'] : '';
                if ($StatusLabel != '') {
                    $StatusPrefix = "<font color=\"white\">(</font>";
                    $StatusSuffix = "<font color=\"white\">)</font>";
                }
                if ($StatusLabel == '') {
                    $StatusPrefix = "";
                    $StatusSuffix = "";
                }
                $admin = "";
                if ($GalaxyRowUser['authlevel'] == LEVEL_ADMIN) {
                    $admin = "<font color=\"red\"><blink>A</blink></font>";
                } else if ($GalaxyRowUser['authlevel'] == LEVEL_OPERATOR) {
                    $admin = "<font color=\"lime\"><blink>O</blink></font>";
                } else if ($GalaxyRowUser['authlevel'] == LEVEL_MODERATOR) {
                    $admin = "<font color=\"skyblue\"><blink>M</blink></font>";
                }
                $StatsStart = isset($User2Points['total_rank']) ? $User2Points['total_rank'] : 1;
                if (strlen($StatsStart) < 3) {
                    $StatsStart = 1;
                } else {
                    $StatsStart = (floor( $User2Points['total_rank'] / 100 ) * 100) + 1;
                }
                $Result .= "<a style=\"cursor: pointer;\"";
                $Tip = '';
                $Tip .= "<table width=190>";
                $Tip .= "<tr>";
                $Tip .= "<td class=c colspan=2>".$lang['Player']." ".Html::escape($GalaxyRowUser['username'])." ".$lang['Place']." ".$PlayerRank."</td>";
                $Tip .= "</tr><tr>";
                if ($GalaxyRowUser['id'] != $user['id']) {
                    $Tip .= "<td><a href=index.php?page=messages&mode=write&id=".$GalaxyRowUser['id'].">".$lang['gl_sendmess']."</a></td>";
                    $Tip .= "</tr><tr>";
                    $Tip .= "<td><a href=index.php?page=buddy&a=2&u=".$GalaxyRowUser['id'].">".$lang['gl_buddyreq']."</a></td>";
                    $Tip .= "</tr><tr>";
                }
                $Tip .= "<td><a href=index.php?page=stat&who=player&start=".$StatsStart.">".$lang['gl_stats']."</a></td>";
                $Tip .= "</tr>";
                $Tip .= "</table>";
                $Result .= ' onmouseover="' . Html::tooltip($Tip) . '" onmouseout="return nd();">';
                $Result .= $StatusOpen;
                $Result .= Html::escape($GalaxyRowUser["username"])."</span>";
                $Result .= $StatusPrefix;
                $Result .= $StatusOpen;
                $Result .= $StatusLabel;
                $Result .= $StatusSuffix." ".$admin;
                $Result .= "</span></a>";
            }
        }
        
        $Result .= "</th>";

        return $Result;
    }

    public static function footer( $Galaxy, $System,  $CurrentMIP, $CurrentRC, $CurrentSP) {
        global $lang, $maxfleet_count, $fleetmax, $planetcount;

        $Result  = "";
        if ($planetcount == 1) {
            $PlanetCountMessage = $planetcount ." ". $lang['gf_cntmone'];
        } elseif ($planetcount == 0) {
            $PlanetCountMessage = $lang['gf_cntmnone'];
        } else {
            $PlanetCountMessage = $planetcount." " . $lang['gf_cntmsome'];
        }
        $LegendPopup = GalaxyView::legend();
        $Recyclers   = Format::number($CurrentRC);
        $SpyProbes   = Format::number($CurrentSP);

        $Result .= "\n";
        $Result .= "<tr>";
        $Result .= "<th width=\"30\">16</th>";
        $Result .= "<th colspan=7>";
        $Result .= "<a href=index.php?page=fleet&galaxy=".$Galaxy."&amp;system=".$System."&amp;planet=16;planettype=1&amp;target_mission=15>". $lang['gf_unknowsp'] ."</a>";
        $Result .= "</th>";
        $Result .= "</tr>";

        $Result .= "\n";
        $Result .= "<tr>";
        $Result .= "<td class=c colspan=6>( ".$PlanetCountMessage." )</td>";
        $Result .= "<td class=c colspan=2>". $LegendPopup ."</td>";
        $Result .= "</tr>";

        $Result .= "\n";
        $Result .= "<tr>";
        $Result .= "<td class=c colspan=3><span id=\"missiles\">". $CurrentMIP ."</span> ". $lang['gf_mi_title'] ."</td>";
        $Result .= "<td class=c colspan=3><span id=\"slots\">". $maxfleet_count ."</span>/". $fleetmax ." ". $lang['gf_fleetslt'] ."</td>";
        $Result .= "<td class=c colspan=2>";
        $Result .= "<span id=\"recyclers\">". $Recyclers ."</span> ". $lang['gf_rc_title'] ."<br>";
        $Result .= "<span id=\"probes\">". $SpyProbes ."</span> ". $lang['gf_sp_title'] ."</td>";
        $Result .= "</tr>";

        $Result .= "\n";
        $Result .= "<tr style=\"display: none;\" id=\"fleetstatusrow\">";
        $Result .= "<th class=c colspan=8><!--<div id=\"fleetstatus\"></div>-->";
        $Result .= "<table style=\"font-weight: bold\" width=\"100%\" id=\"fleetstatustable\">";
        $Result .= "<!-- will be filled with content later on while processing ajax replys -->";

        $Result .= "</table>";
        $Result .= "</th>";
        $Result .= "\n";
        $Result .= "</tr>";
        return $Result;
    }

    public static function missileSelector( $Galaxy, $System, $Planet, $Current, $MICount ) {
        global $lang;

        $Result  = "<form action=\"index.php?page=missile_attack&c=".$Current."&mode=2&galaxy=".$Galaxy."&system=".$System."&planet=".$Planet."\" method=\"POST\">";
        $Result .= '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">';
        $Result .= "<tr>";
        $Result .= "<table border=\"0\">";
        $Result .= "<tr>";
        $Result .= "<td class=\"c\" colspan=\"2\">";
        $Result .= $lang['gm_launch'] ." [".$Galaxy.":".$System.":".$Planet."]";
        $Result .= "</td>";
        $Result .= "</tr>";
        $Result .= "<tr>";
        $String  = sprintf($lang['gm_restmi'], $MICount);
        $Result .= "<td class=\"c\">".$String." <input type=\"text\" name=\"SendMI\" size=\"2\" maxlength=\"7\" /></td>";
        $Result .= "<td class=\"c\">".$lang['gm_target']." <select name=\"Target\">";
        $Result .= "<option value=\"all\" selected>".$lang['gm_all']."</option>";
        $Result .= "<option value=\"0\">".$lang['tech'][401]."</option>";
        $Result .= "<option value=\"1\">".$lang['tech'][402]."</option>";
        $Result .= "<option value=\"2\">".$lang['tech'][403]."</option>";
        $Result .= "<option value=\"3\">".$lang['tech'][404]."</option>";
        $Result .= "<option value=\"4\">".$lang['tech'][405]."</option>";
        $Result .= "<option value=\"5\">".$lang['tech'][406]."</option>";
        $Result .= "<option value=\"6\">".$lang['tech'][407]."</option>";
        $Result .= "<option value=\"7\">".$lang['tech'][408]."</option>";
        $Result .= "</select>";
        $Result .= "</td>";
        $Result .= "</tr>";
        $Result .= "<tr>";
        $Result .= "<td class=\"c\" colspan=\"2\"><input type=\"submit\" name=\"aktion\" value=\"".$lang['gm_send']."\"></td>";
        $Result .= "</tr>";
        $Result .= "</table>";
        $Result .= "</form>";

        return $Result;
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
    public static function rows($Galaxy, $System) {
        global $lang, $planetcount, $CurrentRC, $user, $currentUserPoints;

        $rows = Database::query(
            'SELECT g.planet AS slot, g.id_planet, g.id_moon, g.metal, g.crystal,
                    p.id AS planet_id, p.id_owner, p.name AS planet_name, p.image, p.galaxy, p.last_update, p.destroyed AS planet_destroyed,
                    l.id AS moon_id, l.name AS moon_name, l.diameter, l.temp_min, l.destroyed AS moon_destroyed,
                    u.id AS user_id, u.username, u.ally_id, u.banned, u.vacation_mode, u.onlinetime, u.authlevel,
                    a.ally_name, a.ally_tag, a.ally_web,
                    (SELECT COUNT(*) FROM {{table}}users AS m WHERE m.ally_id = a.id) AS alliance_members,
                    s.total_points, s.total_rank
             FROM {{table}}galaxy AS g
             LEFT JOIN {{table}}planets AS p ON p.id = g.id_planet
             LEFT JOIN {{table}}moons AS l ON l.id = g.id_moon
             LEFT JOIN {{table}}users AS u ON u.id = p.id_owner
             LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id
             LEFT JOIN {{table}}statpoints AS s ON s.id_owner = u.id AND s.stat_type = 1 AND s.stat_code = 1
             WHERE g.galaxy = ? AND g.system = ? AND g.planet BETWEEN 1 AND 15',
            '', [$Galaxy, $System]
        );

        // Player statistics come with the rows (no second query).
        $slots = [];
        $statistics = [];
        while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
            if (isset($slots[$row['slot']])) {
                continue;
            }
            $slots[$row['slot']] = $row;
            if ($row['user_id'] !== null && $row['total_points'] !== null) {
                $statistics[$row['user_id']] = ['id_owner' => $row['user_id'], 'total_points' => $row['total_points'], 'total_rank' => $row['total_rank']];
            }
        }
        $currentPoints = $currentUserPoints ?? 0;

        $Result = '';
        for ($Planet = 1; $Planet <= 15; $Planet++) {
            $row = $slots[$Planet] ?? null;
            $GalaxyRow = $row === null ? [] : array_intersect_key($row, array_flip(['id_planet', 'id_moon', 'metal', 'crystal']));
            $GalaxyRowPlanet = $row === null || $row['planet_id'] === null ? [] : [
                'id' => $row['planet_id'], 'id_owner' => $row['id_owner'], 'name' => $row['planet_name'],
                'image' => $row['image'], 'galaxy' => $row['galaxy'], 'last_update' => $row['last_update'], 'destroyed' => $row['planet_destroyed'],
            ];
            $GalaxyRowMoon = $row === null || $row['moon_id'] === null ? [] : [
                'id' => $row['moon_id'], 'name' => $row['moon_name'], 'diameter' => $row['diameter'],
                'temp_min' => $row['temp_min'], 'destroyed' => $row['moon_destroyed'],
            ];
            $GalaxyRowPlayer = [];
            $alliance = [];
            if ($GalaxyRowPlanet !== []) {
                if ($GalaxyRowPlanet['destroyed'] != 0 && $GalaxyRowPlanet['id_owner'] != '') {
                    GalaxyView::abandonedPlanet($GalaxyRowPlanet);
                } else {
                    $planetcount++;
                    if ($row['user_id'] !== null) {
                        $GalaxyRowPlayer = [
                            'id' => $row['user_id'], 'username' => $row['username'], 'ally_id' => $row['ally_id'],
                            'banned' => $row['banned'], 'vacation_mode' => $row['vacation_mode'],
                            'onlinetime' => $row['onlinetime'], 'authlevel' => $row['authlevel'],
                        ];
                        if ($row['ally_name'] !== null) {
                            $alliance = [
                                'id' => $row['ally_id'], 'ally_name' => $row['ally_name'],
                                'ally_tag' => $row['ally_tag'], 'ally_web' => $row['ally_web'],
                                'members' => $row['alliance_members'],
                            ];
                        }
                    }
                }
                if (!empty($GalaxyRowMoon['destroyed'])) {
                    GalaxyView::abandonedMoon($GalaxyRowMoon);
                }
            }

            $Result .= "\n<tr>";
            $Result .= "\n";
            $Result .= GalaxyView::position( $Planet, $GalaxyRow );
            $Result .= "\n";
            $Result .= GalaxyView::planet( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 1 );
            $Result .= "\n";
            $Result .= GalaxyView::planetName( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 1 );
            $Result .= "\n";
            $Result .= GalaxyView::moon( $GalaxyRow, $GalaxyRowMoon  , $GalaxyRowPlayer, $Galaxy, $System, $Planet, 3 );
            $Result .= "\n";
            $Result .= GalaxyView::debris( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 2 );
            $Result .= "\n";
            $Result .= GalaxyView::user($GalaxyRowPlanet, $GalaxyRowPlayer, $currentPoints, $statistics[$GalaxyRowPlayer['id'] ?? 0] ?? []);
            $Result .= "\n";
            $Result .= GalaxyView::ally($alliance);
            $Result .= "\n";
            $Result .= GalaxyView::actions( $GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $Galaxy, $System, $Planet, 0 );
            $Result .= "\n";
            $Result .= "</tr>";
        }

        return $Result;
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
    public static function selector( $Galaxy, $System ) {
        global $lang;

        if ($Galaxy > MAX_GALAXY_IN_WORLD) {
            $Galaxy = MAX_GALAXY_IN_WORLD;
        }
        if ($Galaxy < 1) {
            $Galaxy = 1;
        }
        if ($System > MAX_SYSTEM_IN_GALAXY) {
            $System = MAX_SYSTEM_IN_GALAXY;
        }
        if ($System < 1) {
            $System = 1;
        }

        $Result  = "<form action=\"index.php?page=galaxy&mode=1\" method=\"post\" id=\"galaxy_form\">";
        $Result .= "<input type=\"hidden\" id=\"auto\" value=\"dr\" >";
        $Result .= "<table border=\"0\">";
        $Result .= "<tbody><tr><td>";

        $Result .= "<table><tbody><tr>";
        $Result .= "<td class=\"c\" colspan=\"3\">". $lang['Galaxy'] ."</td></tr><tr>";
        $Result .= "<td class=\"l\"><input name=\"galaxyLeft\" value=\"&lt;-\" onclick=\"galaxy_submit('galaxyLeft')\" type=\"button\"></td>";
        $Result .= "<td class=\"l\"><input name=\"galaxy\" value=\"". $Galaxy ."\" size=\"5\" maxlength=\"3\" tabindex=\"1\" type=\"text\"></td>";
        $Result .= "<td class=\"l\"><input name=\"galaxyRight\" value=\"-&gt;\" onclick=\"galaxy_submit('galaxyRight')\" type=\"button\"></td>";
        $Result .= "</tr></tbody></table>";

        $Result .= "</td><td>";

        $Result .= "<table><tbody><tr>";
        $Result .= "<td class=\"c\" colspan=\"3\">". $lang['Solar_system'] ."</td></tr><tr>";
        $Result .= "<td class=\"l\"><input name=\"systemLeft\" value=\"&lt;-\" onclick=\"galaxy_submit('systemLeft')\" type=\"button\"></td>";
        $Result .= "<td class=\"l\"><input name=\"system\" value=\"". $System ."\" size=\"5\" maxlength=\"3\" tabindex=\"2\" type=\"text\"></td>";
        $Result .= "<td class=\"l\"><input name=\"systemRight\" value=\"-&gt;\" onclick=\"galaxy_submit('systemRight')\" type=\"button\"></td>";
        $Result .= "</tr></tbody></table>";

        $Result .= "</td>";
        $Result .= "</tr><tr>";
        $Result .= "<td class=\"l\" colspan=\"2\" align=\"center\"> <input value=\"". $lang['Afficher'] ."\" type=\"submit\"></td>";
        $Result .= "</tr>";
        $Result .= "</tbody></table>";
        $Result .= "</form>";

        return $Result;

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
    public static function titles( $Galaxy, $System ) {
        global $lang;

        $Result  = "\n";
        $Result .= "<tr>";
        $Result .= "<td class=c colspan=8>".$lang['Solar_system']." ".$Galaxy.":".$System."</td>";
        $Result .= "</tr><tr>";
        $Result .= "<td class=c>".$lang['Pos']."</td>";
        $Result .= "<td class=c>".$lang['Planet']."</td>";
        $Result .= "<td class=c>".$lang['Name']."</td>";
        $Result .= "<td class=c>".$lang['Moon']."</td>";
        $Result .= "<td class=c>".$lang['Debris']."</td>";
        $Result .= "<td class=c>".$lang['Player']."</td>";
        $Result .= "<td class=c>".$lang['Alliance']."</td>";
        $Result .= "<td class=c>".$lang['Actions']."</td>";
        $Result .= "</tr>";

        return $Result;
    }

    public static function scripts( $CurrentPlanet ) {
        global $lang;
        $Script  = "<div style=\"top: 10px;\" id=\"content\">";
        $Script .= "<script language=\"JavaScript\">\n";
        $Script .= "function galaxy_submit(value) {\n";
        $Script .= "    document.getElementById('auto').name = value;\n";
        $Script .= "    document.getElementById('galaxy_form').submit();\n";
        $Script .= "}\n\n";

        $Script .= "function fenster(target_url,win_name) {\n";
        $Script .= "    var new_win = window.open(target_url,win_name,'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=640,height=480,top=0,left=0');\n";
        $Script .= "    new_win.focus();\n";
        $Script .= "}\n";
        $Script .= "</script>\n";

        $Script .= "<script language=\"JavaScript\" src=\"scripts/tw-sack.js\"></script>\n";

        $Script .= "<script type=\"text/javascript\">\n\n";
        $Script .= "var ajax = new sack();\n";
        $Script .= "var strInfo = \"\";\n";

        $Script .= "function whenResponse () {\n";
        $Script .= "    retVals   = this.response.split(\"|\");\n";
        $Script .= "    Message   = retVals[0];\n";
        $Script .= "    Infos     = retVals[1];\n";
        $Script .= "    retVals   = Infos.split(\" \");\n";
        $Script .= "    UsedSlots = retVals[0];\n";
        $Script .= "    SpyProbes = retVals[1];\n";
        $Script .= "    Recyclers = retVals[2];\n";
        $Script .= "    Missiles  = retVals[3];\n";
        $Script .= "    retVals   = Message.split(\";\");\n";
        $Script .= "    CmdCode   = retVals[0];\n";
        $Script .= "    strInfo   = retVals[1];\n";
        $Script .= "    addToTable(\"done\", \"success\");\n";
        $Script .= "    changeSlots( UsedSlots );\n";
        $Script .= "    setShips(\"probes\", SpyProbes );\n";
        $Script .= "    setShips(\"recyclers\", Recyclers );\n";
        $Script .= "    setShips(\"missiles\", Missiles );\n";
        $Script .= "}\n\n";

        $Script .= "function doit (order, galaxy, system, planet, planettype, shipcount) {\n";
        $Script .= "    ajax.requestFile = \"index.php?page=fleet_ajax&action=send\";\n";
        $Script .= "    ajax.runResponse = whenResponse;\n";
        $Script .= "    ajax.execute = true;\n\n";
        $Script .= "    ajax.setVar(\"thisgalaxy\", ". $CurrentPlanet["galaxy"] .");\n";
        $Script .= "    ajax.setVar(\"thissystem\", ". $CurrentPlanet["system"] .");\n";
        $Script .= "    ajax.setVar(\"thisplanet\", ". $CurrentPlanet["planet"] .");\n";
        $Script .= "    ajax.setVar(\"thisplanettype\", ". $CurrentPlanet["planet_type"] .");\n";
        $Script .= "    ajax.setVar(\"mission\", order);\n";
        $Script .= "ajax.setVar(\"csrf_token\", \"" . Csrf::token() . "\");\n";
        $Script .= "    ajax.setVar(\"galaxy\", galaxy);\n";
        $Script .= "    ajax.setVar(\"system\", system);\n";
        $Script .= "    ajax.setVar(\"planet\", planet);\n";
        $Script .= "    ajax.setVar(\"planettype\", planettype);\n";
        $Script .= "    if (order == 6)\n";
        $Script .= "        ajax.setVar(\"ship210\", shipcount);\n";
        $Script .= "    if (order == 7) {\n";
        $Script .= "        ajax.setVar(\"ship208\", 1);\n\n";
        $Script .= "        ajax.setVar(\"ship203\", 2);\n\n";
        $Script .= "    }\n";
        $Script .= "    if (order == 8)\n";
        $Script .= "        ajax.setVar(\"ship209\", shipcount);\n\n";
        $Script .= "    ajax.runAJAX();\n";
        $Script .= "}\n\n";

        $Script .= "function addToTable(strDataResult, strClass) {\n";
        $Script .= "    var e = document.getElementById('fleetstatusrow');\n";
        $Script .= "    var e2 = document.getElementById('fleetstatustable');\n";
        $Script .= "    e.style.display = '';\n";
        $Script .= "    if(e2.rows.length > 2) {\n";
        $Script .= "        e2.deleteRow(2);\n";
        $Script .= "    }\n";
        $Script .= "    var row = e2.insertRow(0);\n";
        $Script .= "    var td1 = document.createElement(\"td\");\n";
        $Script .= "    var td1text = document.createTextNode(strInfo);\n";
        $Script .= "    td1.appendChild(td1text);\n";
        $Script .= "    var td2 = document.createElement(\"td\");\n";
        $Script .= "    var span = document.createElement(\"span\");\n";
        $Script .= "    var spantext = document.createTextNode(strDataResult);\n";
        $Script .= "    var spanclass = document.createAttribute(\"class\");\n";
        $Script .= "    spanclass.nodeValue = strClass;\n";
        $Script .= "    span.setAttributeNode(spanclass);\n";
        $Script .= "    span.appendChild(spantext);\n";
        $Script .= "    td2.appendChild(span);\n";
        $Script .= "    row.appendChild(td1);\n";
        $Script .= "    row.appendChild(td2);\n";
        $Script .= "}\n\n";

        $Script .= "function changeSlots(slotsInUse) {\n";
        $Script .= "    var e = document.getElementById('slots');\n";
        $Script .= "    e.innerHTML = slotsInUse;\n";
        $Script .= "}\n\n";

        $Script .= "function setShips(ship, count) {\n";
        $Script .= "    var e = document.getElementById(ship);\n";
        $Script .= "    e.innerHTML = count;\n";
        $Script .= "}\n";

        $Script .= "</script>\n";

        return $Script;
    }
}
