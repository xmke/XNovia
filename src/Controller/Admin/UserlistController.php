<?php

// Page code moved from admin/userlist.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Admin\UserDeletion;

final class UserlistController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/interface');
                UserDeletion::handleRequest($user);
        		if (isset($_GET['cmd']) && $_GET['cmd'] == 'sort') {
        			$requestedSort = $_GET['type'] ?? '';
        			$TypeSort = in_array($requestedSort, ['id', 'username', 'email', 'user_lastip', 'register_time', 'onlinetime', 'banned_until', 'banned'], true) ? $requestedSort : 'id';
        		} else {
        			$TypeSort = "id";
        		}

        		$PageTPL = Template::get('admin/userlist_body');
        		$RowsTPL = Template::get('admin/userlist_rows');

        		$query   = Database::query("SELECT `id`, `username`, `email`, `user_lastip`, `register_time`, `onlinetime`, `banned_until`, `banned`, authlevel FROM {{table}} ORDER BY `". $TypeSort ."` ASC", 'users');

        		$parse                 = $lang;
        		$parse['adm_ul_table'] = "";
        		$i                     = 0;
        		$Color                 = "lime";
        		$PrevIP = "";
        		while ($u = $query->fetch(PDO::FETCH_ASSOC) ) {
        			if ($PrevIP != "") {
        				if ($PrevIP == $u['user_lastip']) {
        					$Color = "red";
        				} else {
        					$Color = "lime";
        				}
        			}

        			$Bloc['adm_ul_data_id']     = $u['id'];
        			$Bloc['adm_ul_data_name']   = $u['username'];
        			$Bloc['adm_ul_data_mail']   = $u['email'];
        			$Bloc['adm_ul_data_adip']   = "<font color=\"".$Color."\">". Html::escape($u["user_lastip"]) ."</font>";
        			$Bloc['adm_ul_data_regd']   = gmdate ( "d/m/Y G:i:s", $u['register_time'] );
        			$Bloc['adm_ul_data_lconn']  = gmdate ( "d/m/Y G:i:s", $u['onlinetime'] );
        			$Bloc['adm_ul_data_banna']  = ( $u['banned'] == 1 ) ? "<a href # title=\"". gmdate ( "d/m/Y G:i:s", $u['banned_until']) ."\">". $lang['adm_ul_yes'] ."</a>" : $lang['adm_ul_no'];
        			$Bloc['adm_ul_data_detai']  = ""; // @todo Link to a detail page similar to the empire view
                    $Bloc['adm_ul_data_actio'] = (int) $u['authlevel'] < (int) $user['authlevel']
                        ? '<form action="index.php?page=admin/userlist" method="post">'
                            . '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">'
                            . '<button type="submit" name="delete_user" value="' . (int) $u['id'] . '">' . $lang['sys_delete'] . '</button></form>'
                        : '';


        			$PrevIP                     = $u['user_lastip'];
        			$parse['adm_ul_table']     .= $MustacheEngine->render( $RowsTPL, $Bloc );
        			$i++;
        		}
        		$parse['adm_ul_count'] = $i;

        		$page = $MustacheEngine->render( $PageTPL, $parse );
        		Page::display( $page, $lang['adm_ul_title'], false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
