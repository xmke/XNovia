<?php

// Page code moved from admin/multi.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class MultiController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
        		Language::load('admin/multi');

        		$query   = Database::query('SELECT u.username AS player, m.reason AS text FROM {{table}}multi AS m LEFT JOIN {{table}}users AS u ON u.id = m.player WHERE m.universe_id = {{universe}} ORDER BY m.id DESC', '');

        		$parse                 = $lang;
        		$parse['adm_mt_table'] = "";
        		$i                     = 0;

        		$RowsTPL = Template::get('admin/multi_rows');
        		$PageTPL = Template::get('admin/multi_body');

        		while ($infos = $query->fetch(PDO::FETCH_ASSOC)) {
        			$Bloc['player'] = $infos['player'];
        			$Bloc['text']   = $infos['text'];

        			$parse['adm_mt_table'] .= $MustacheEngine->render( $RowsTPL, $Bloc );
        			$i++;
        		}

        		$parse['adm_mt_count'] = $i;

        		$page = $MustacheEngine->render( $PageTPL, $parse );
        		Page::display( $page, $lang['adm_mt_title'], false, true);

        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
