<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View;

use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Game\PlayerPlanets;
use Xmke\Xnova\Game\Shipyard;

/**
 * Resource bar and planet selector at the top of the pages.
 */
final class TopNavigation
{
    public static function render( $CurrentUser, $CurrentPlanet ) { 
        global $lang, $_GET;


        if ($CurrentUser) {
            // Units completed by the shipyard. The resources are counted by the background
            // worker (Game\Planet\ResourceWorker): the page shows them as stored.
            Shipyard::progress($CurrentPlanet, $CurrentUser);
            $NavigationTPL       = Template::get('topnav');

            $parse               = $lang;
            $parse['image']      = $CurrentPlanet['image'];

            // Build the player's planet selector.
            $PlanetList = array();

            foreach (PlayerPlanets::sorted($CurrentUser) as $CurPlanet) {
                if ($CurPlanet['id'] == $CurrentPlanet['id']) {
                    $CurPlanet = $CurrentPlanet; // may have been renamed during this request
                }
                if ($CurPlanet["destroyed"] == 0) {
                    $PlanetList[] = array("currentSelectedPlanet" => $CurPlanet['id'] == $CurrentUser['current_planet'], "id" => $CurPlanet['id'], "name" => $CurPlanet['name'], "galaxy" => $CurPlanet['galaxy'], "system" => $CurPlanet['system'], "planet" => $CurPlanet['planet']);
                }
            }
            $parse['planetlist'] = $PlanetList;
            $parse['current_page'] = \Xmke\Xnova\Http\Kernel::routeName();
            $energy = Format::number($CurrentPlanet["energy_max"] + $CurrentPlanet["energy_used"]) . "/" . Format::number($CurrentPlanet["energy_max"]);
            // Energie
            if (($CurrentPlanet["energy_max"] + $CurrentPlanet["energy_used"]) < 0) {
                $parse['energy'] = Format::red($energy);
            } else {
                $parse['energy'] = $energy;
            }
            // Metal
            $metal = Format::number($CurrentPlanet["metal"]);
            if (($CurrentPlanet["metal"] > $CurrentPlanet["metal_max"])) {
                $parse['metal'] = Format::red($metal);
            } else {
                $parse['metal'] = $metal;
            }
            // Cristal
            $crystal = Format::number($CurrentPlanet["crystal"]);
            if (($CurrentPlanet["crystal"] > $CurrentPlanet["crystal_max"])) {
                $parse['crystal'] = Format::red($crystal);
            } else {
                $parse['crystal'] = $crystal;
            }
            // Deuterium
            $deuterium = Format::number($CurrentPlanet["deuterium"]);
            if (($CurrentPlanet["deuterium"] > $CurrentPlanet["deuterium_max"])) {
                $parse['deuterium'] = Format::red($deuterium);
            } else {
                $parse['deuterium'] = $deuterium;
            }

            // Starting point of the live resource bar (scripts/resources.js).
            $parse['planet_id'] = (int) $CurrentPlanet['id'];
            $parse['resources_state'] = json_encode(ResourceUpdate::rates($CurrentPlanet), JSON_THROW_ON_ERROR);

            // Message
            if ($CurrentUser['new_message'] > 0) {
                $parse['new_messages'] = (int) $CurrentUser['new_message'];
            } else {
                $parse['new_messages'] = 0;
            }

            // Pass the data to the template.
            $TopBar = Template::renderString($NavigationTPL, $parse);
        } else {
            $TopBar = "";
        }

        return $TopBar;
    }
}
