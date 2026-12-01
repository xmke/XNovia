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

use Xmke\Xnova\Game\Shipyard;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\CostText;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;


function DefensesBuildingPage ( &$currentPlanet, $currentUser ) {
    global $lang, $resource, $MustacheEngine;

    // Without a shipyard nothing can be built
    if (!isset($currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]]) || $currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]] == 0) {
        Page::message($lang['need_hangar'], $lang['tech'][Element::ID_BUILDING_SHIPYARD]);
        return;
    }

    $shipyard = Shipyard::factory($currentPlanet, $currentUser);
    if (isset($_POST['fmenge']) && is_array($_POST['fmenge'])) {
        foreach ($_POST['fmenge'] as $shipId => $count) {
            $shipId = intval($shipId);
            if (in_array($shipId, $resource)) {
                continue;
            }
            $count = intval($count);

            $shipyard->appendQueue($shipId, $count);
        }
        $currentPlanet = $shipyard->save();
    }

    // -------------------------------------------------------------------------------------------------------
    // Build the shipyard page.
    $TabIndex  = 0;
    $PageTable = "";
    $types = \Xmke\Xnova\Game\GameData::types();
    foreach ($types[Element::TYPE_DEFENSE] as $shipId) {
        if ($shipyard->checkAvailability($shipId)) {
            // Available to build.

            // Calculate the build time.
            $BuildOneElementTime = $shipyard->getBuildTime($shipId, 1);
            // Current availability.
            $shipIdCount        = $currentPlanet[$resource[$shipId]];
            $shipIdNbre         = ($shipIdCount == 0) ? "" : " (".$lang['dispo'].": " . Format::number($shipIdCount) . ")";
            $shipIdName = $lang["tech"][$shipId];

            // Build the three cells in this item row.
            // Start the row.
            $PageTable .= "\n<tr>";

            // Thumbnail with a link to the information page
            $PageTable .= "<th class=l>";
            $PageTable .= "<a href=infos.php?gid=".$shipId.">";
            $PageTable .= "<img border=0 src=\"skins/epicblue/gebaeude/".$shipId.".gif\" align=top width=120 height=120></a>";
            $PageTable .= "</th>";

            // Description
            $PageTable .= "<td class=l>";
            $PageTable .= "<a href=infos.php?gid=".$shipId.">".$shipIdName."</a> ".$shipIdNbre."<br>";
            $PageTable .= "".$lang['res']['descriptions'][$shipId]."<br>";
            // Show the price and any missing resources.
            $PageTable .= \Xmke\Xnova\View\CostText::price($currentUser, $currentPlanet, $shipId, false);
            // Construction time
            $PageTable .= CostText::buildTime($BuildOneElementTime);
            $PageTable .= "</td>";

            // Case nombre d'elements a construire
            $PageTable .= "<td class=k>";
            // Quantity field, only when the element can be built
            $maxElements = $shipyard->getMaximumBuildableElementsCount($shipId);
            if (bccomp($maxElements, 0) > 0) {
                $TabIndex++;
                $PageTable .= "<input type=\"text\" id=\"fmenge:{$shipId}\" name=\"fmenge[".$shipId."]\" alt='".$lang['tech'][$shipId]."' size=5 maxlength=5 value=0 tabindex=".$TabIndex.">";

                if (MAX_FLEET_OR_DEFS_PER_ROW > 0 && $maxElements > MAX_FLEET_OR_DEFS_PER_ROW) {
                    $maxElements = MAX_FLEET_OR_DEFS_PER_ROW;
                }
                //@todo
                $PageTable .= '<br /><a onclick="document.getElementById(\'fmenge:'.$shipId.'\').value=\''.strval($maxElements).'\';" style="cursor:pointer;">max ('.number_format($maxElements, 0, ',', '.').')</a>';
            } else if (in_array($shipId, array(Element::ID_DEFENSE_SMALL_SHIELD_DOME, Element::ID_DEFENSE_LARGE_SHIELD_DOME))) {
                $PageTable .= '<span style="color:red">Limite de construction atteinte.</span>';
            } else if (in_array($shipId, array(Element::ID_DEFENSE_SMALL_SHIELD_DOME, Element::ID_DEFENSE_LARGE_SHIELD_DOME))) {
                $PageTable .= '<span style="color:red">Silo plein.</span>';
            }
            $PageTable .= '</td>';

            // Finish the three-cell row.
            $PageTable .= "</tr>";
        }
    }

    if (!empty($currentPlanet['b_hangar_id'])) { //@todo fix this
        $data = array();
        foreach ($shipyard->getQueue() as $item) {
            $data[] = array_merge($item, array(
                'label' => $lang['tech'][$item['ship_id']],
                'speed' => $shipyard->getBuildTime($item['ship_id'], 1)
                ));
        }
        $parse = array(
            'data' => json_encode($data)
            );
        $BuildQueue = $MustacheEngine->render(Template::get('buildings_script'), $parse);
    }
    $parse = $lang + ['csrf_token' => Csrf::token()];
    // The page markup is in $PageTable.
    $parse['buildlist']    = $PageTable;
    // The active construction queue is in $BuildQueue.
    $parse['buildinglist'] = $BuildQueue;
    // fragmento de template
    $page = $MustacheEngine->render(Template::get('buildings_defense'), $parse);

    Page::display($page, $lang['Defense']);

}
?>