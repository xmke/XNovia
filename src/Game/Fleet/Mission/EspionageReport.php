<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Format;

/**
 * Sections of an espionage report.
 */
final class EspionageReport
{
    public static function section( $TargetPlanet, $Mode, $TitleString ) {
        global $lang, $resource;

        $LookAtLoop = true;
        $Count = 0; // number of units listed (the resources section lists none)
        if       ($Mode == 0) {
            $String  = "<table width=\"440\"><tr><td class=\"c\" colspan=\"5\">";
            $String .= $TitleString ." ". Html::escape($TargetPlanet['name']);
            $String .= " <a href=\"index.php?page=galaxy&mode=3&galaxy=". $TargetPlanet["galaxy"] ."&system=". $TargetPlanet["system"]. "\">";
            $String .= "[". $TargetPlanet["galaxy"] .":". $TargetPlanet["system"] .":". $TargetPlanet["planet"] ."]</a>";
            $String .= " le ". gmdate("d-m-Y H:i:s", time() + 2 * 60 * 60) ."</td>";
            $String .= "</tr><tr>";
            $String .= "<td width=220>". $lang['Metal']     ."</td><td width=220 align=right>". Format::number($TargetPlanet['metal'])      ."</td><td>&nbsp;</td>";
            $String .= "<td width=220>". $lang['Crystal']   ."</td></td><td width=220 align=right>". Format::number($TargetPlanet['crystal'])    ."</td>";
            $String .= "</tr><tr>";
            $String .= "<td width=220>". $lang['Deuterium'] ."</td><td width=220 align=right>". Format::number($TargetPlanet['deuterium'])  ."</td><td>&nbsp;</td>";
            $String .= "<td width=220>". $lang['Energy']    ."</td><td width=220 align=right>". Format::number($TargetPlanet['energy_max']) ."</td>";
            $String .= "</tr>";
            $LookAtLoop = false;
        } elseif ($Mode == 1) {
            $ResFrom[0] = 200;
            $ResTo[0]   = 299;
            $Loops      = 1;
        } elseif ($Mode == 2) {
            $ResFrom[0] = 400;
            $ResTo[0]   = 499;
            $ResFrom[1] = 500;
            $ResTo[1]   = 599;
            $Loops      = 2;
        } elseif ($Mode == 3) {
            $ResFrom[0] = 1;
            $ResTo[0]   = 99;
            $Loops      = 1;
        } elseif ($Mode == 4) {
            $ResFrom[0] = 100;
            $ResTo[0]   = 199;
            $Loops      = 1;
        }

        if ($LookAtLoop == true) {
            $String  = "<table width=\"440\" cellspacing=\"1\"><tr><td class=\"c\" colspan=\"". ((2 * SPY_REPORT_ROW) + (SPY_REPORT_ROW - 1))."\">". $TitleString ."</td></tr>";
            $Count       = 0;
            $CurrentLook = 0;
            while ($CurrentLook < $Loops) {
                $row     = 0;
                for ($Item = $ResFrom[$CurrentLook]; $Item <= $ResTo[$CurrentLook]; $Item++) {
                    if (isset($resource[$Item]) && ($TargetPlanet[$resource[$Item]] ?? 0) > 0) {
                        if ($row == 0) {
                            $String  .= "<tr>";
                        }
                        $String  .= "<td align=left>".$lang['tech'][$Item]."</td><td align=right>".$TargetPlanet[$resource[$Item]]."</td>";
                        if ($row < SPY_REPORT_ROW - 1) {
                            $String  .= "<td>&nbsp;</td>";
                        }
                        $Count   += $TargetPlanet[$resource[$Item]];
                        $row++;
                        if ($row == SPY_REPORT_ROW) {
                            $String  .= "</tr>";
                            $row      = 0;
                        }
                    }
                }

                while ($row != 0) {
                    $String  .= "<td>&nbsp;</td><td>&nbsp;</td>";
                    $row++;
                    if ($row == SPY_REPORT_ROW) {
                        $String  .= "</tr>";
                        $row      = 0;
                    }
                }
                $CurrentLook++;
            } // while
        }
        $String .= "</table>";

        $return['String'] = $String;
        $return['Count']  = $Count;
        return $return;
    }
}
