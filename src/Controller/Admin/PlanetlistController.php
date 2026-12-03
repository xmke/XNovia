<?php

// Page code moved from admin/planetlist.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\CelestialList;

use Xmke\Xnova\View\Page;

final class PlanetlistController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Page::display(CelestialList::render(CelestialList::PLANETS, 'admin/planetlist', 'admin/planetlist_body'), $lang['adm_planet_list'] ?? 'Planetlist', false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        // Created by e-Zobar. All rights reversed (C) XNova Team 2008
        
    }
}
