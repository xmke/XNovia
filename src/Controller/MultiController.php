<?php

// Page code moved from multi.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class MultiController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        Language::load('messages');
        Language::load('system');

        $Mode = $_GET['mode'] ?? '';

        if ($Mode != 'add') {

            $parse = $lang;
            $parse['Declaration']     = $lang['Declaration'] ?? 'Multi-account declaration';
            $parse['DeclarationText'] = $lang['DeclarationText'] ?? 'Explain why the accounts share an internet connection.';

            $page = $MustacheEngine->render(Template::get('multi'), $parse);
            Page::display($page, $lang['messages'] ?? $parse['Declaration']);

        }
        if ($Mode == 'add') {
            $MessageText = $_POST['text'] ?? '';
            if (!is_string($MessageText) || trim($MessageText) === '') {
                http_response_code(400);
                exit;
            }
            $PlayerName = $user['username'];

            Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, player=?, sharer=0, reason=?', 'multi', [$user['id'], $MessageText]);

            Page::message($lang['sys_request_ok'], $lang['sys_ok']);

        }
        // Multiple-account declaration.
        // Written by Tom for XNova.
    }
}
