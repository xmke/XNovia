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

            // phpinfo() writes its own <style> block: give it the nonce of the Content-Security-Policy.
            ob_start();
            phpinfo();
            echo str_replace('<style type="text/css">', '<style nonce="' . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . '">', (string) ob_get_clean());
            exit;

        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
