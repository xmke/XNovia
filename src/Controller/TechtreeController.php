<?php

// Page code moved from techtree.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Page;

final class TechtreeController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $MustacheEngine, $resource, $requirements;

        $HeadTpl = Template::get('techtree_head');
        	$RowTpl  = Template::get('techtree_row');
        	$page = "";

        	$user = Player::withTechnology($user);

        	foreach($lang['tech'] as $Element => $ElementName) {
        		$parse            = array();
        		$parse['tt_name'] = $ElementName;
        		if (!isset($resource[$Element])) {
        			$parse['Requirements']  = $lang['Requirements'];
        			$page                  .= $MustacheEngine->render($HeadTpl, $parse);
        		} else {
        			if (isset($requirements[$Element])) {
        				$parse['required_list'] = [];
        				foreach($requirements[$Element] as $ResClass => $Level) {
        					$parse['required_list'][] = [
        						'met' => (isset($user[$resource[$ResClass]]) && $user[$resource[$ResClass]] >= $Level)
        							|| (isset($planetrow[$resource[$ResClass]]) && $planetrow[$resource[$ResClass]] >= $Level),
        						'name' => $lang['tech'][$ResClass],
        						'level_label' => $lang['level'],
        						'level' => $Level,
        					];
        				}
        				$parse['tt_detail']      = $Element;
        				$parse['treeinfo']       = $lang['treeinfo'];
        			} else {
        				$parse['required_list'] = [];
        				$parse['tt_detail']     = false;
        			}
        			$parse['tt_info']   = $Element;
        			$page              .= $MustacheEngine->render($RowTpl, $parse);
        		}
        	}

        	$parse['techtree_list'] = $page;
        	$page                   = $MustacheEngine->render(Template::get('techtree_body'), $parse);

        	Page::display($page, $lang['Tech']);
        
    }
}
