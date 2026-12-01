<?php

// Page code moved from admin/ShowFlyingFleets.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Admin\FlyingFleetTable;

final class ShowFlyingFleetsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
        		Language::load('admin/fleets');
        		$PageTPL            = Template::get('admin/fleet_body');

        		$parse              = $lang;
        		$parse['flt_table'] = FlyingFleetTable::render();

        		$page               = $MustacheEngine->render( $PageTPL, $parse );
        		Page::display( $page, $lang['flt_title'], false, true);

        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
