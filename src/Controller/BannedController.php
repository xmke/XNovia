<?php

// Page code moved from banned.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class BannedController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $MustacheEngine;

        Language::load('banned');

        $parse = $lang;

        $query = Database::query("SELECT who, theme, `time`, longer, author FROM {{table}} WHERE universe_id = {{universe}} ORDER BY `id`;", 'banned');
        $parse['bans'] = [];
        while ($u = $query->fetch(PDO::FETCH_ASSOC)) {
            $parse['bans'][] = [
                'who' => $u['who'],
                'theme' => $u['theme'],
                'time' => date("d/m/Y G:i:s", $u['time']),
                'longer' => date("d/m/Y G:i:s", $u['longer']),
                'author' => $u['author'],
            ];
        }
        $parse['count'] = count($parse['bans']);

        Page::display($MustacheEngine->render(Template::get('banned_body'), $parse),'Banned',true);


        // Created by e-Zobar (XNova Team). All rights reversed (C) 2008
    }
}
