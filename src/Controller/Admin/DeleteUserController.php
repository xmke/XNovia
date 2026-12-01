<?php

// Page code moved from admin/delete_user.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class DeleteUserController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $MustacheEngine;

        if (in_array($CurrentUser['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		$PageTpl = Template::get( "admin/delete_user" );

        		if ( $mode != "delet" ) {
        			$parse['adm_bt_delet'] = $lang['adm_bt_delet'];
        		}

        		$Page = $MustacheEngine->render( $PageTpl, $parse );
        		Page::display( $Page, $lang['adminpanel'], false, true );

        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
