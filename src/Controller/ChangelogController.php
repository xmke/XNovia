<?php

// Page code moved from changelog.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class ChangelogController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $MustacheEngine;

        Language::load('changelog');

        $ChangeList = array();
        foreach($lang['changelog'] as $a => $b)
        {
        	$ChangeList[] = array('version_number' => $a, 'description' => $b);
        }

        $lang['changelist'] = $ChangeList;

        $page = $MustacheEngine->render(Template::get('changelog_body'), $lang);

        Page::display($page,"Change Log");

        // Created by Perberos. All rights reversed (C) 2006
    }
}
