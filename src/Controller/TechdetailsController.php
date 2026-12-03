<?php

// Page code moved from techdetails.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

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

        $tree = [];
        foreach($a as $node) {
            $dbName = $resource[$node['name']];
            $tree[] = [
                'indent' => array_fill(0, (int) $node['depth'], true),
                'name' => $node['label'],
                'level' => $lang['level'],
                'qty' => $node['qty'],
                'met' => (isset($user[$dbName]) && $user[$dbName] >= $node['qty']) || (isset($planetrow[$dbName]) && $planetrow[$dbName] >= $node['qty']),
            ];
        }

        $PageTPL             = Template::get('techtree_details');

        $parse               = $lang;
        $parse['te_dt_id']   = $Id;
        $parse['te_dt_name'] = $lang['tech'][$Id];
        $parse['te_req_tree'] = $tree;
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
