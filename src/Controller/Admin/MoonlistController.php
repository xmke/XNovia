<?php

// Page code moved from admin/moonlist.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\CelestialList;

use Xmke\Xnova\View\Page;

final class MoonlistController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Page::display(CelestialList::render(CelestialList::MOONS, 'admin/moonlist', 'admin/moonlist_body'), $lang['adm_moon_list'] ?? 'Lunalist', false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}
        
    }
}
