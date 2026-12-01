<?php

// Page code moved from contact.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;

final class ContactController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $MustacheEngine;

        Language::load('contact');

        	$BodyTPL = Template::get('contact_body');
        	$RowsTPL = Template::get('contact_body_rows');
        	$parse   = $lang;

        	// Staff of the universe of the session, or the lobby administrators.
        	$GameOps = \Xmke\Xnova\Core\Universe::isSet()
        		? Database::query(
        			"SELECT u.username, a.email, u.authlevel FROM {{table}}users AS u
        			 LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
        			 WHERE u.universe_id = {{universe}} AND u.authlevel != 0 ORDER BY u.authlevel DESC", '')
        		: Database::query('SELECT username, email, 3 AS authlevel FROM {{table}} WHERE lobby_admin = 1 ORDER BY id', 'accounts');

        	$parse['ctc_admin_list'] = "";
        	while( $Ops = $GameOps->fetch(PDO::FETCH_ASSOC) ) {
        		$bloc['ctc_data_name']    = $Ops['username'];
        		$bloc['ctc_data_auth']    = $lang['user_level'][$Ops['authlevel']];
        		$bloc['ctc_data_mail']    = "<a href=mailto:".Html::escape($Ops['email']).">".Html::escape($Ops['email'])."</a>";
        		$parse['ctc_admin_list'] .= $MustacheEngine->render($RowsTPL, $bloc);
        	}

        	$page = $MustacheEngine->render($BodyTPL, $parse);
        	Page::display($page, $lang['ctc_title'], false);
        
    }
}
