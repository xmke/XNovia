<?php

// Page code moved from galaxy2.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class Galaxy2Controller implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        // Work in progress: templates are read from disk on every request.
        if (!defined('NO_TEMPLATE_CACHE')) {
            define('NO_TEMPLATE_CACHE', true);
        }

        global $user, $planetrow, $lang, $MustacheEngine;

        Language::load('galaxy');


        $Position_Galaxy = isset($_GET["g"]) ? intval($_GET["g"]) : $planetrow['galaxy'];
        $Position_System = isset($_GET["s"]) ? intval($_GET["s"]) : $planetrow['system'];

        if (isset($_POST["galaxyLeft"])) {
            if (!isset($_POST["galaxy"]) || $_POST["galaxy"] <= 1 || $_POST["galaxy"] > MAX_GALAXY_IN_WORLD) {
                $Position_Galaxy = 1;
            } else {
                $Position_Galaxy = intval($_POST["galaxy"]) - 1;
            }
        } elseif (isset($_POST["galaxyRight"])) {
            if (!isset($_POST["galaxy"]) || $_POST["galaxy"] >= MAX_GALAXY_IN_WORLD) {
                $Position_Galaxy = MAX_GALAXY_IN_WORLD;
            } else {
                $Position_Galaxy = intval($_POST["galaxy"]) + 1;
            }
        } else if (!isset($_POST["galaxy"]) || $_POST["galaxy"] <= 1 || $_POST["galaxy"] > MAX_GALAXY_IN_WORLD) {
            $Position_Galaxy = 1;
        } else {
            $Position_Galaxy = intval($_POST["galaxy"]);
        }

        if (isset($_POST["systemLeft"])) {
            if (!isset($_POST["system"]) || $_POST["system"] <= 1 || $_POST["system"] > MAX_SYSTEM_IN_GALAXY) {
                $Position_System = 1;
            } else {
                $Position_System = intval($_POST["system"]) - 1;
            }
        } elseif (isset($_POST["systemRight"])) {
            if (!isset($_POST["system"]) || $_POST["system"] >= MAX_SYSTEM_IN_GALAXY) {
                $Position_System = MAX_SYSTEM_IN_GALAXY;
            } else {
                $Position_System = intval($_POST["system"]) + 1;
            }
        } else if (!isset($_POST["system"]) || $_POST["system"] <= 1 || $_POST["system"] > MAX_SYSTEM_IN_GALAXY) {
            $Position_System = 1;
        } else {
            $Position_System = intval($_POST["system"]);
        }



        $query = <<<SQL_EOF
SELECT 
    u.`username`,
    u.`ally_id`,
    p.`name`,
    p.`id`,
    p.`id_owner`,
    p.`galaxy`,
    p.`system`,
    p.`planet`,
    p.`image`,
    a.`ally_name`,
    a.`ally_tag`,
    g.`metal` AS metal_debris,
    g.`crystal` AS cristal_debris,
    l.`id_moon` AS moon_id,
    l.`name` AS moon_name,
    l.`temp_min` AS moon_temp_min,
    l.`temp_max` AS moon_temp_max,
    l.`diameter` AS moon_diameter
FROM
    {{table}}planets p
        INNER JOIN
    {{table}}users u ON p.id_owner = u.id
        LEFT JOIN
    {{table}}alliance a ON u.ally_id = a.id
        LEFT JOIN
    {{table}}galaxy g ON g.universe_id = p.universe_id AND g.`galaxy` = p.`galaxy`
        AND g.`system` = p.`system`
        AND g.`planet` = p.`planet`
        LEFT JOIN
    {{table}}moons l ON l.universe_id = p.universe_id AND p.`galaxy` = l.`galaxy`
        AND p.`system` = l.`system`
        AND p.`planet` = l.`planet`
WHERE
    p.universe_id = {{universe}} AND p.`galaxy` = ? AND p.`system` = ?
        AND p.`planet_type` = 1;

SQL_EOF;

        $GalaxyViewRows = Database::query($query, '', [$Position_Galaxy, $Position_System]);
        //



        //List of planets in db
        $GalaxyPlanetsRows = array();
        while ($results = $GalaxyViewRows->fetch(PDO::FETCH_ASSOC)){
            $GalaxyPlanetsRows[$results['planet']] = $results;
        }

        $GalaxyViewData = array();
        for($pos = 0; $pos < MAX_PLANET_IN_SYSTEM; $pos++){
            if(isset($GalaxyPlanetsRows[$pos+1])){

                $GalaxyViewData[$pos] = $GalaxyPlanetsRows[$pos+1];
                $GalaxyViewData[$pos]['existant'] = true;
                $GalaxyViewData[$pos]['hasDebrisField'] = (isset($GalaxyPlanetsRows[$pos+1]['metal_debris']) && $GalaxyPlanetsRows[$pos+1]['metal_debris'] != 0) || (isset($GalaxyPlanetsRows[$pos+1]['crystal_debris']) && $GalaxyPlanetsRows[$pos+1]['crystal_debris'] != 0);
                $GalaxyViewData[$pos]['hasMoon'] = isset($GalaxyPlanetsRows[$pos+1]['moon_id']);
                $GalaxyViewData[$pos]['count'] = "true";
                $GalaxyViewData[$pos]['isMySelf'] = $GalaxyViewData[$pos]['id_owner'] == $user['id'];
            }else{
                $GalaxyViewData[$pos]['existant'] = false;
                $GalaxyViewData[$pos]['planet'] = $pos+1;

                $GalaxyViewData[$pos]['name'] = "Espace disponible";
                $GalaxyViewData[$pos]['id_owner'] = "0";
                $GalaxyViewData[$pos]['galaxy'] = $Position_Galaxy;
                $GalaxyViewData[$pos]['system'] = $Position_System;
                $GalaxyViewData[$pos]['hasMoon'] = false;
                $GalaxyViewData[$pos]['hasDebrisField'] = false; // Could be used to show free-floating debris fields
            }
            $GalaxyViewData[$pos]['position'] = $pos+1;

        }




        $parse = $lang;
        $parse['ExpeditionPosition'] = MAX_PLANET_IN_SYSTEM + 1;

        $parse['leftG'] = $Position_Galaxy - 1;
        $parse['rightG'] = $Position_Galaxy + 1;
        $parse['leftS'] = $Position_System == 1 ? 1 : $Position_System - 1;
        $parse['rightS'] = $Position_System + 1;

        $parse['ViewGalaxy'] = $Position_Galaxy;
        $parse['ViewSystem'] = $Position_System;
        $parse["ViewData"] = $GalaxyViewData;
        $NumberOfPlanets = array_count_values(array_column($GalaxyViewData, 'count'));
        $NumberOfPlanets = isset($NumberOfPlanets['true']) ? $NumberOfPlanets['true'] : "0";
        $PopulatedPlanetsLabel = $lang['gf_cntmnone'];
        if($NumberOfPlanets == 1){
            $PopulatedPlanetsLabel = $lang['gf_cntmone'];
        }else if($NumberOfPlanets > 1){
            $PopulatedPlanetsLabel = $lang['gf_cntmsome'];
        }

        $parse['lbl_ColonizedPlanets'] = sprintf($PopulatedPlanetsLabel, $NumberOfPlanets);
        $page  = str_replace('{fleet_csrf}', Csrf::token(), Template::get('ng_galaxy_scripts'));
        $page .= Template::get('ng_galaxy_body');
        $page  = $MustacheEngine->render($page, $parse);
        Page::display($page, 'GalaxyNG', false);


        
    }
}
