<?php

// Page code moved from rules.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class RulesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $game_config, $MustacheEngine;

        Language::load('rules');

        $parse = $lang;
        $parse['servername']   = $game_config['game_name'];

        $PageTPL  = Template::get('rules_body');
        $page     = $MustacheEngine->render( $PageTPL, $parse);

        Page::display($page, $lang['rules'], false);
    }
}
