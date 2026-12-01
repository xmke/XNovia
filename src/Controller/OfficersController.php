<?php

// Page code moved from officers.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Page;

final class OfficersController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $game_config;

        if ((int) ($game_config['enable_officers'] ?? 1) !== 1) {
            http_response_code(403);
            exit;
        }
        $user = Player::withTechnology($user);
        	$page = self::ShowOfficerPage ( $user );
        	Page::display($page, $lang['Officer']);
        
    }

    private static function ShowOfficerPage( &$CurrentUser ) {
    	global $lang, $resource, $reslist, $MustacheEngine;

    	Language::load('officers');

    	// Check that the player has a non-negative point balance.
    	if ($CurrentUser['rpg_points'] < 0) {
    		Database::query('UPDATE {{table}} SET `rpg_points` = \'0\' WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$CurrentUser['id']]);
    	}

    	// Officer recruitment
    	if (isset($_GET["mode"]) && $_GET["mode"] == 2) {
    		Csrf::requireToken();
    		if ($CurrentUser['rpg_points'] > 0) {
    			$Selected    = (int) ($_GET['offi'] ?? 0);
    			if ( in_array($Selected, $reslist['officer']) ) {
    				$Result = \Xmke\Xnova\Game\TechTree::officerStatus($CurrentUser, $Selected );
    				if ( $Result == 1 ) {
    					$CurrentUser[$resource[$Selected]] += 1;
    					$CurrentUser['rpg_points']         -= 1;
    					if       ($Selected == 610) {
    						$CurrentUser['spy_tech']      += 5;
    					} elseif ($Selected == 611) {
    						$CurrentUser['computer_tech'] += 3;
    					}

    					$QryUpdateUser  = "UPDATE {{table}} SET ";
    					$QryUpdateUser .= "`spy_tech` = ?, ";
    					$QryUpdateUser .= "`computer_tech` = ? ";
    					$QryUpdateUser .= "WHERE universe_id = {{universe}} AND ";
    					$QryUpdateUser .= "`uid` = ?;";
    					Database::query($QryUpdateUser, 'users_tech', [$CurrentUser['spy_tech'], $CurrentUser['computer_tech'], $CurrentUser['id']]);

    					$QryUpdateUser  = "UPDATE {{table}} SET ";
    					$QryUpdateUser .= "`rpg_points` = ?, ";
    					$QryUpdateUser .= Database::identifier($resource[$Selected]) . ' = ? ';
    					$QryUpdateUser .= "WHERE universe_id = {{universe}} AND ";
    					$QryUpdateUser .= "`id` = ?;";
    					Database::query($QryUpdateUser, 'users', [$CurrentUser['rpg_points'], $CurrentUser[$resource[$Selected]], $CurrentUser['id']]);
    					$Message = $lang['OffiRecrute'];
    				} elseif ( $Result == -1 ) {
    					$Message = $lang['Maxlvl'];
    				} elseif ( $Result == 0 ) {
    					$Message = $lang['Noob'];
    				}
    			}
    		} else {
    			$Message = $lang['NoPoints'];
    		}
    		$MessTPL        = Template::get('message_body');
    		$parse['title'] = $lang['Officer'];
    		$parse['mes']   = $Message;

    		$page           = $MustacheEngine->render( $MessTPL, $parse);
    	} else {
    		// Officer list
    		$PageTPL = Template::get('officers_body');
    		$RowsTPL = Template::get('officers_rows');
    		$parse['off_points']   = $lang['off_points'];
    		$parse['alv_points']   = $CurrentUser['rpg_points'];
    		$parse['disp_off_tbl'] = "";
    		for ( $Officer = 601; $Officer <= 615; $Officer++ ) {
    			$Result = \Xmke\Xnova\Game\TechTree::officerStatus($CurrentUser, $Officer );
    			if ( $Result != 0 ) {
    				$bloc['off_id']       = $Officer;
    				$bloc['off_tx_lvl']   = $lang['off_tx_lvl'];
    				$bloc['off_lvl']      = $CurrentUser[$resource[$Officer]];
    				$bloc['off_desc']     = $lang['Desc'][$Officer];
    				if ($Result == 1) {
    					$bloc['off_link'] = "<a href=\"index.php?page=officers&mode=2&amp;offi=".(int) $Officer."&amp;".Csrf::query()."\"><font color=\"#00ff00\">". $lang['link'][$Officer]."</font>";
    				} else {
    					$bloc['off_link'] = $lang['Maxlvl'];
    				}
    				$parse['disp_off_tbl'] .= $MustacheEngine->render( $RowsTPL, $bloc );
    			}
    		}
    		$page           = $MustacheEngine->render( $PageTPL, $parse);
    	}

    	return $page;
    }
}
