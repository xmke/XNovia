<?php

// Page code moved from admin/variables.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\View\Page;

final class VariablesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ($user['authlevel'] == LEVEL_ADMIN) { // Administrators only

        		die(phpinfo());

        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
