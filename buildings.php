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
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Queue\BuildingQueue;
use Xmke\Xnova\Game\Queue\ResearchQueue;
use Xmke\Xnova\View\ConstructionPages;

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

	Language::load('buildings');
    if (isset($_GET['cmd'])) {
        http_response_code(405);
        header('Allow: POST');
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        Csrf::requirePost();
    }

	// Update the construction queue when needed.
	BuildingQueue::update( $planetrow, $user );
	$IsWorking = ResearchQueue::handle( $planetrow, $user );
	$PageMode = isset($_GET["mode"]) ? $_GET["mode"] : "";
	switch ($PageMode) {
		case 'fleet':
			// --------------------------------------------------------------------------------------------------
			ConstructionPages::shipyard( $planetrow, $user );
			break;

		case 'research':
			// --------------------------------------------------------------------------------------------------
			ConstructionPages::research( $planetrow, $user, $IsWorking['OnWork'], $IsWorking['WorkOn'] );
			break;

		case 'defense':
			// --------------------------------------------------------------------------------------------------
			ConstructionPages::defenses( $planetrow, $user );
			break;

		default:
			// --------------------------------------------------------------------------------------------------
			ConstructionPages::buildings( $planetrow, $user );
			break;
	}
