<?php

// Page code moved from admin/declare_list.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Admin\UserDeletion;

final class DeclareListController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/interface');
                UserDeletion::handleRequest($user);
        		if (isset($_GET['cmd']) && $_GET['cmd'] == 'sort' && isset($_GET['type'])) {
        			$TypeSort = $_GET['type'];
        		} else {
        			$TypeSort = "id";
        		}

        		$PageTPL = Template::get('admin/declarelist_body');
        		$RowsTPL = Template::get('admin/declarelist_rows');

        		$query   = Database::query("SELECT declarator_name, declarator, declared_1, declared_2, declared_3, reason FROM {{table}} WHERE universe_id = {{universe}} ORDER BY `declarator` DESC", 'declared');

        		$parse                 = $lang;
        		$parse['adm_ul_table'] = "";
        		$i                     = 0;
        		$Color                 = "lime";
        		$PrevIP = "";
        		while ($u = $query->fetch(PDO::FETCH_ASSOC) ) {
        			if ($PrevIP != "") {
        				if ($PrevIP == $u['declarator']) {
        					$Color = "red";
        				} else {
        					$Color = "lime";
        				}
        			}
        			$Bloc['adm_ul_data_id']     = stripslashes($u['declarator_name']);
        			$Bloc['adm_ul_data_name']   = stripslashes($u['declarator']);
        			$Bloc['adm_ul_data_mail']   = stripslashes($u['declared_1']);
        			$Bloc['adm_ul_data_adip']   = stripslashes($u['declared_2']);
        			$Bloc['adm_ul_data_detai']  = stripslashes($u['declared_3']);
        			$Bloc['adm_ul_data_regd']   = stripslashes($u['reason']);


        			$parse['adm_ul_table']     .= $MustacheEngine->render( $RowsTPL, $Bloc );
        			$i++;
        		}
        		$parse['adm_ul_count'] = $i;

        		$page = $MustacheEngine->render( $PageTPL, $parse );
        		Page::display($page, $lang['adm_declare_list_title'], false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        // Created by e-Zobar. All rights reversed (C) XNova Team 2008
        
    }
}
