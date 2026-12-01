<?php

// Page code moved from buildings.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Queue\BuildingQueue;
use Xmke\Xnova\Game\Queue\ResearchQueue;
use Xmke\Xnova\View\ConstructionPages;

final class BuildingsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow;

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
        
    }
}
