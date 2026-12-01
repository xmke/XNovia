<?php

// Page code moved from banned.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Html;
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
        $i=0;
        //@todo template dynamique Mustache
        $parse['banned'] = "";
        while($u = $query->fetch(PDO::FETCH_ASSOC)){
        	$parse['banned'] .=
                "<tr><td class=b><center><b>".Html::escape($u['who'])."</center></td></b>".
        	"<td class=b><center><b>".Html::escape($u['theme'])."</center></b></td>".
        	"<td class=b><center><b>".date("d/m/Y G:i:s",$u['time'])."</center></b></td>".
        	"<td class=b><center><b>".date("d/m/Y G:i:s",$u['longer'])."</center></b></td>".
        	"<td class=b><center><b>".Html::escape($u['author'])."</center></b></td></tr>";
        	$i++;
        }

        if ($i=="0")
         $parse['banned'] .= "<tr><th class=b colspan=5>" . $lang['banned_none'] . "</th></tr>";
        else
          $parse['banned'] .= "<tr><th class=b colspan=5>Il y a {$i} joueurs bannis</th></tr>";

        Page::display($MustacheEngine->render(Template::get('banned_body'), $parse),'Banned',true);


        // Created by e-Zobar (XNova Team). All rights reversed (C) 2008
    }
}
