<?php

// Page code moved from declare_shared_ip.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class DeclareSharedIpController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        Language::load('admin/interface');

        		$mode      = isset($_POST['mode']) ? $_POST['mode'] : '';

        		$PageTpl   = Template::get("declare_shared_ip");
        		$parse     = $lang;

        		if ($mode == 'addit') {
        			$declarator             = $user['id'];
        			$declarator_name  		= $user['username'];
        			$declared1        	   		= isset($_POST['dec1'])   ? $_POST['dec1']   : "";
        			$declared2       		    = isset($_POST['dec2'])   ? $_POST['dec2']   : "";
        			$declared3        		    = isset($_POST['dec3'])   ? $_POST['dec3'] 	 : "";
        			$reason1        	  	= isset($_POST['reason']) ? $_POST['reason'] : "";

        			if($declared1 != "" && $declared1 != "" && $declared1 != "" && $declared1 != ""){
        				Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, declarator=?, declarator_name=?, declared_1=?, declared_2=?, declared_3=?, reason=?', 'declared', [$declarator, $declarator_name, $declared1, $declared2, $declared3, $reason1]);
        				Database::query('UPDATE {{table}} SET multi_validated =\'1\' WHERE universe_id = {{universe}} AND username=?', "users", [$user['username']]);

        				//@todo : translate
        				Page::message($lang['declare_ip_done'], $lang['declare_ip_title']);
        			}else{
        				Page::message($lang['declare_ip_invalid'], $lang['sys_error_title']);
        			}

        		}
        		$Page = $MustacheEngine->render($PageTpl, $parse);

        		Page::display($Page, $lang["Declaration"] ?? "Shared IP declaration", false, false);
    }
}
