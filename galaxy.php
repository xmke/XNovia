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
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Galaxy\GalaxyView;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

    Language::load('galaxy');

    $user = Player::withTechnology($user);
    $fleetmax      = $user['computer_tech'] + 1;
    $CurrentPlID   = $planetrow['id'];
    $CurrentMIP    = $planetrow['interplanetary_missile'];
    $CurrentRC     = $planetrow['recycler'];
    $CurrentSP     = $planetrow['spy_probe'];
    $HavePhalanx   = $planetrow['phalanx'];
    $CurrentSystem = $planetrow['system'];
    $CurrentGalaxy = $planetrow['galaxy'];
    $CanDestroy    = $planetrow[$resource[213]] + $planetrow[$resource[214]];

    // Fleet slots in use and the player's points (noob protection) in one query.
    $ownStatus = Database::fetch(
        'SELECT (SELECT COUNT(*) FROM {{table}}fleets WHERE fleet_owner = ?) AS fleets,
                (SELECT total_points FROM {{table}}statpoints WHERE stat_type = 1 AND stat_code = 1 AND id_owner = ? LIMIT 1) AS points',
        '', [$user['id'], $user['id']]
    );
    $maxfleet_count = (int) $ownStatus['fleets'];
    $currentUserPoints = (float) ($ownStatus['points'] ?? 0);

    if (!isset($mode)) {
        if (isset($_GET['mode'])) {
            $mode = intval($_GET['mode']);
        } else {
            $mode = 0;
        }
    }

    $galaxy = 1;
    $system = 1;
    $planet = null;

    if ($mode == 0) {
        $galaxy = $CurrentGalaxy;
        $system = $CurrentSystem;
    } elseif ($mode == 1 || $mode == 3) {
        if (isset($_POST["galaxyLeft"])) {
            if (!isset($_POST["galaxy"]) || $_POST["galaxy"] <= 1 || $_POST["galaxy"] > MAX_GALAXY_IN_WORLD) {
                $galaxy = 1;
            } else {
                $galaxy = intval($_POST["galaxy"]) - 1;
            }
        } elseif (isset($_POST["galaxyRight"])) {
            if (!isset($_POST["galaxy"]) || $_POST["galaxy"] >= MAX_GALAXY_IN_WORLD) {
                $galaxy = MAX_GALAXY_IN_WORLD;
            } else {
                $galaxy = intval($_POST["galaxy"]) + 1;
            }
        } else if (!isset($_POST["galaxy"]) || $_POST["galaxy"] <= 1 || $_POST["galaxy"] > MAX_GALAXY_IN_WORLD) {
            $galaxy = 1;
        } else {
            $galaxy = intval($_POST["galaxy"]);
        }

        if (isset($_POST["systemLeft"])) {
            if (!isset($_POST["system"]) || $_POST["system"] <= 1 || $_POST["system"] > MAX_SYSTEM_IN_GALAXY) {
                $system = 1;
            } else {
                $system = intval($_POST["system"]) - 1;
            }
        } elseif (isset($_POST["systemRight"])) {
            if (!isset($_POST["system"]) || $_POST["system"] >= MAX_SYSTEM_IN_GALAXY) {
                $system = MAX_SYSTEM_IN_GALAXY;
            } else {
                $system = intval($_POST["system"]) + 1;
            }
        } else if (!isset($_POST["system"]) || $_POST["system"] <= 1 || $_POST["system"] > MAX_SYSTEM_IN_GALAXY) {
            $system = 1;
        } else {
            $system = intval($_POST["system"]);
        }
    } elseif ($mode == 2) {
        if (!isset($_POST["galaxy"]) || $_POST["galaxy"] <= 0) {
            $galaxy = 1;
        } else if ($_POST["galaxy"] >= MAX_GALAXY_IN_WORLD) {
            $galaxy = MAX_GALAXY_IN_WORLD;
        } else {
            $galaxy = intval($_POST["galaxy"]) + 1;
        }

        if (!isset($_POST["system"]) || $_POST["system"] <= 0) {
            $system = 1;
        } else if ($_POST["system"] >= MAX_SYSTEM_IN_GALAXY) {
            $system = MAX_SYSTEM_IN_GALAXY;
        } else {
            $system = intval($_POST["system"]) + 1;
        }

        if (!isset($_POST["planet"]) || $_POST["planet"] <= 0) {
            $planet = 1;
        } else if ($_POST["planet"] >= MAX_PLANET_IN_SYSTEM) {
            $planet = MAX_PLANET_IN_SYSTEM;
        } else {
            $planet = intval($_POST["planet"]) + 1;
        }
    }

    $planetcount = 0;
    $moonCount   = 0;

    $page = GalaxyView::scripts($planetrow);

    $page .= "<body style=\"overflow: hidden;\" onUnload=\"\"><br><br>";
    $page .= GalaxyView::selector( $galaxy, $system );

    if ($mode == 2) {
        $page .= GalaxyView::missileSelector($galaxy, $system, $planet, $planetrow['id'], $CurrentMIP);
    }

    $page .= "<table width=569><tbody>";

    $page .= GalaxyView::titles($galaxy, $system);
    $page .= GalaxyView::rows($galaxy, $system);
    $page .= GalaxyView::footer($galaxy, $system,  $CurrentMIP, $CurrentRC, $CurrentSP);

    $page .= "</tbody></table></div>";

    Page::display($page, $lang['Galaxy'], false);
