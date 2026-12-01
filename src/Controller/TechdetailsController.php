<?php

// Page code moved from techdetails.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class TechdetailsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $MustacheEngine, $resource, $requirements;

        $testID = 216;

        $reqarray = array();



        $Id = (int) ($_GET['techid'] ?? 0);
        if (!isset($lang['tech'][$Id])) {
            http_response_code(404);
            exit;
        }
        $a = self::buildRequirementsTree($requirements[$Id] ?? []);

        $requirementsRaw = "";
        foreach($a as $node) {
            for($i = 0; $i < $node['depth']; $i++){
                $requirementsRaw .= "&nbsp;&nbsp;&nbsp;&nbsp;";
            }
            $rawText = $node['label'] ." (". $lang['level'] ." ". $node['qty'] .")";
            $dbName = $resource[$node['name']];

            if((isset($user[$dbName]) && $user[$dbName] >= $node['qty']) || (isset($planetrow[$dbName]) && $planetrow[$dbName] >= $node['qty'])){
                $requirementsRaw .= Format::green($rawText);
            }else{
                $requirementsRaw .= Format::red($rawText);
            }
            $requirementsRaw .= "<br />";
        }

        $PageTPL             = Template::get('techtree_details');

        $parse               = $lang;
        $parse['te_dt_id']   = $Id;
        $parse['te_dt_name'] = $lang['tech'][$Id];
        $parse['te_req_tree'] = $requirementsRaw;
        $ListItems = "";

        if ($Id == 12) {
            $ListItems .= "<tr><th>".$lang['tech']['31']." (".$lang['level']." 1)</th></tr>";
            $ListItems .= "<tr><td class=\"c\">2</td><tr>";
            $ListItems .= "<tr><th>".$lang['tech']['3']." (".$lang['level']." 5)</th></tr>";
            $ListItems .= "<tr><th>".$lang['tech']['113']." (".$lang['level']." 3) <a href=\"index.php?page=techdetails&amp;techid=113\">[i]</a></th></tr>";
        }

        $parse['Liste'] = $ListItems;
        $page = $MustacheEngine->render($PageTPL, $parse);

        Page::display($page, $lang['Tech'], false);
    }

    private static function buildRequirementsTree($tree, $depth = 0)
    {
        global $requirements, $lang;
        foreach ($tree as $key => $value) {
            yield ['depth' => $depth, 'name' => $key, 'qty' => $value, 'label' => $lang['tech'][$key]];
            if (isset($requirements[$key]) && is_array($requirements[$key])) {
                yield from self::buildRequirementsTree($requirements[$key], $depth + 1);
            }
        }
    }
}
