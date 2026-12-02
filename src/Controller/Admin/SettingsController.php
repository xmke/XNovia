<?php

// Page code moved from admin/settings.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class SettingsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user;

        $Page = self::DisplayGameSettingsPage ( $user );
        
    }

    private static function DisplayGameSettingsPage( $CurrentUser ) {
    	global $lang, $game_config, $MustacheEngine;

    	Language::load('admin/settings');

    	if (in_array((int) $CurrentUser['authlevel'], array(LEVEL_ADMIN))) {
    		if (($_POST['opt_save'] ?? '') === '1') {
                Csrf::requirePost();
    			// Game open or closed
    			if (isset($_POST['closed']) && $_POST['closed'] == 'on') {
    				$game_config['game_disable']         = "1";
    				$game_config['close_reason']         = addslashes( $_POST['close_reason'] );
    			} else {
    				$game_config['game_disable']         = "0";
    				$game_config['close_reason']         = "";
    			}

    			// Y a un News Frame ? !
    			if (isset($_POST['newsframe']) && $_POST['newsframe'] == 'on') {
    				$game_config['OverviewNewsFrame']     = "1";
    				$game_config['OverviewNewsText']      = addslashes( $_POST['NewsText'] );
    			} else {
    				$game_config['OverviewNewsFrame']     = "0";
    				$game_config['OverviewNewsText']      = "";
    			}

    			if (isset($_POST['googlead']) && $_POST['googlead'] == 'on') {
    				$game_config['OverviewBanner']         = "1";
    				$game_config['OverviewClickBanner']    = addslashes( $_POST['GoogleAds'] );
    			} else {
    				$game_config['OverviewBanner']         = "0";
    				$game_config['OverviewClickBanner']    = "";
    			}

    			// Y a un BANNER Frame ?
    			if (isset($_POST['bannerframe']) && $_POST['bannerframe'] == 'on') {
    				$game_config['ForumBannerFrame']     = "1";
    			} else {
    				$game_config['ForumBannerFrame']     = "0";
    			}

    			// Debug mode
    			if (isset($_POST['debug']) && $_POST['debug'] == 'on') {
    				$game_config['debug'] = "1";
    			} else {
    				$game_config['debug'] = "0";
    			}

    			// Game name
    			if (isset($_POST['game_name']) && $_POST['game_name'] != '') {
    				$game_config['game_name'] = $_POST['game_name'];
    			}

    			// Forum address
    			if (isset($_POST['forum_url']) && $_POST['forum_url'] != '') {
    				$game_config['forum_url'] = $_POST['forum_url'];
    			}

    			// Game speed
    			if (isset($_POST['game_speed']) && is_numeric($_POST['game_speed'])) {
    				$game_config['game_speed'] = $_POST['game_speed'];
    			}

    			// Fleet speed.
    			if (isset($_POST['fleet_speed']) && is_numeric($_POST['fleet_speed'])) {
    				$game_config['fleet_speed'] = $_POST['fleet_speed'];
    			}

    			// Multiplicateur de Production
    			if (isset($_POST['resource_multiplier']) && is_numeric($_POST['resource_multiplier'])) {
    				$game_config['resource_multiplier'] = $_POST['resource_multiplier'];
    			}

    			// Energy production multiplier.
    			if (isset($_POST['energy_multiplier']) && is_numeric($_POST['energy_multiplier'])) {
    				$game_config['energy_multiplier'] = $_POST['energy_multiplier'];
    			}

    			// Home planet size.
    			if (isset($_POST['initial_fields']) && is_numeric($_POST['initial_fields'])) {
    				$game_config['initial_fields'] = $_POST['initial_fields'];
    			}

    			// Revenu de base Metal
    			if (isset($_POST['metal_basic_income']) && is_numeric($_POST['metal_basic_income'])) {
    				$game_config['metal_basic_income'] = $_POST['metal_basic_income'];
    			}

    			// Revenu de base Cristal
    			if (isset($_POST['crystal_basic_income']) && is_numeric($_POST['crystal_basic_income'])) {
    				$game_config['crystal_basic_income'] = $_POST['crystal_basic_income'];
    			}

    			// Revenu de base Deuterium
    			if (isset($_POST['deuterium_basic_income']) && is_numeric($_POST['deuterium_basic_income'])) {
    				$game_config['deuterium_basic_income'] = $_POST['deuterium_basic_income'];
    			}

    			// Revenu de base Energie
    			if (isset($_POST['energy_basic_income']) && is_numeric($_POST['energy_basic_income'])) {
    				$game_config['energy_basic_income'] = $_POST['energy_basic_income'];
    			}

    			// Additional menu link.
    			if (isset($_POST['enable_link_']) && is_numeric($_POST['enable_link_'])) {
    				$game_config['link_enable'] = $_POST['enable_link_'];
    			}
    						// Link text
    $game_config['link_name'] = addslashes( $_POST['name_link_']);

    			// Link URL
    $game_config['link_url'] = $_POST['url_link_'];
    			// Banner image.
    $game_config['banner_source_post'] = $_POST['banner_source_post'];
    			// 1 point = ??? Ressources ?
    	$previousResourcesPerPoint = (float) $game_config['stat_settings'];
    	if (isset($_POST['stat_settings']) && is_numeric($_POST['stat_settings']) && $_POST['stat_settings'] >= 1) {
    				$game_config['stat_settings'] = $_POST['stat_settings'];
    			}
    						// Enable or disable announcements.
    	if (isset($_POST['enable_announces_']) && is_numeric($_POST['enable_announces_'])) {
    				$game_config['enable_announces'] = $_POST['enable_announces_'];
    			}
    						// Merchant enabled
    	if (isset($_POST['enable_marchand_']) && is_numeric($_POST['enable_marchand_'])) {
    				$game_config['enable_marchand'] = $_POST['enable_marchand_'];
    			}
    						// Enable or disable notes.
    	if (isset($_POST['enable_notes_']) && is_numeric($_POST['enable_notes_'])) {
    				$game_config['enable_notes'] = $_POST['enable_notes_'];
    			}
    									// Anti-multi bot name
    									$game_config['bot_name'] = addslashes( $_POST['name_bot']);

    										// Anti-multi bot e-mail
    									$game_config['bot_address'] = addslashes( $_POST['adress_bot']);

    					// Enable or disable notes.
    	if (isset($_POST['duration_ban']) && is_numeric($_POST['duration_ban'])) {
    				$game_config['ban_duration'] = $_POST['duration_ban'];
    			}

    								// Anti-multi bot enabled
    	if (isset($_POST['bot_enable']) && is_numeric($_POST['bot_enable'])) {
    				$game_config['enable_bot'] = $_POST['bot_enable'];
    			}

    			// Game activation
    			self::save('game_disable', $game_config['game_disable']);
    			self::save('close_reason', $game_config['close_reason']);

    		//Stats

    			self::save('stat_settings', $game_config['stat_settings']);
    			// Stored points are worth the new number of resources from now on.
    			\Xmke\Xnova\Game\Score\Scoreboard::rescale($previousResourcesPerPoint, (float) $game_config['stat_settings']);


    				// Game configuration
    			self::save('forum_url', $game_config['forum_url']);
    			self::save('game_name', $game_config['game_name']);
    			self::save('game_speed', $game_config['game_speed']);
    			self::save('fleet_speed', $game_config['fleet_speed']);
    			self::save('resource_multiplier', $game_config['resource_multiplier']);
    			self::save('energy_multiplier', $game_config['energy_multiplier'] ?? 1);

    			// Page Generale
    			self::save('OverviewNewsFrame', $game_config['OverviewNewsFrame']);
    			self::save('OverviewNewsText', $game_config['OverviewNewsText']);
    			self::save('OverviewBanner', $game_config['OverviewBanner']);
    			self::save('OverviewClickBanner', $game_config['OverviewClickBanner']);
    			self::save('ForumBannerFrame', $game_config['ForumBannerFrame']);

    			//Banner.
    			self::save('banner_source_post', $game_config['banner_source_post']);

    			// Additional menu link.
    			self::save('link_enable', $game_config['link_enable']);
    			self::save('link_name', $game_config['link_name']);
    			self::save('link_url', $game_config['link_url']);

    			// Planet options
    			self::save('initial_fields', $game_config['initial_fields']);
    			self::save('metal_basic_income', $game_config['metal_basic_income']);
    			self::save('crystal_basic_income', $game_config['crystal_basic_income']);
    			self::save('deuterium_basic_income', $game_config['deuterium_basic_income']);
    			self::save('energy_basic_income', $game_config['energy_basic_income']);

    			//Bot antimulti
    			self::save('bot_name', $game_config['bot_name']);
    			self::save('bot_address', $game_config['bot_address']);
    			self::save('ban_duration', $game_config['ban_duration']);
    			self::save('enable_bot', $game_config['enable_bot']);

    			//Check enabled pages.
    			self::save('enable_announces', $game_config['enable_announces']);
    			self::save('enable_marchand', $game_config['enable_marchand']);
    			self::save('enable_notes', $game_config['enable_notes']);

    			// Mode Debug
    			self::save('debug', $game_config['debug']);
    			StaffLog::record('settings', StaffLog::TARGET_UNIVERSE, 0, '', implode(', ', array_map(static fn (string $key): string => $key . '=' . $game_config[$key], array_filter(['game_name', 'game_speed', 'fleet_speed', 'resource_multiplier', 'energy_multiplier', 'game_disable'], static fn (string $key): bool => isset($game_config[$key])))));
    			Page::adminMessage('Options changees avec succes !', 'Succes', 'lime');
    		} else {

    			$parse = $lang + ['csrf_token' => Csrf::token()];
    			$parse['game_name']              = $game_config['game_name'];
    			$parse['game_speed']             = $game_config['game_speed'];
    			$parse['fleet_speed']            = $game_config['fleet_speed'];
    			$parse['resource_multiplier']    = $game_config['resource_multiplier'];
    			$parse['energy_multiplier']      = $game_config['energy_multiplier'] ?? 1;
    			$parse['forum_url']              = $game_config['forum_url'];
    			$parse['initial_fields']         = $game_config['initial_fields'];
    			$parse['metal_basic_income']     = $game_config['metal_basic_income'];
    			$parse['crystal_basic_income']   = $game_config['crystal_basic_income'];
    			$parse['deuterium_basic_income'] = $game_config['deuterium_basic_income'];
    			$parse['energy_basic_income']    = $game_config['energy_basic_income'];
    			$parse['enable_link']    = $game_config['link_enable'];
    			$parse['name_link']    = $game_config['link_name'];
    			$parse['url_link']    = $game_config['link_url'];
    			$parse['enable_announces']    = $game_config['enable_announces'];
    			$parse['enable_marchand']    = $game_config['enable_marchand'];
    			$parse['enable_notes']    = $game_config['enable_notes'];
    			$parse['bot_name']    = stripslashes($game_config['bot_name']);
    			$parse['bot_address']    = stripslashes($game_config['bot_address']);
    			$parse['ban_duration']    = stripslashes($game_config['ban_duration']);
    			$parse['enable_bot']    = stripslashes($game_config['enable_bot']);

    			$parse['banner_source_post']    = $game_config['banner_source_post'];
    			$parse['stat_settings']    = stripslashes($game_config['stat_settings']);
    			// Settings stored as 0/1: shown as check boxes (a hidden 0 is sent when unchecked).
    			foreach (['link_enable' => 'enable_link_on', 'enable_announces' => 'enable_announces_on', 'enable_marchand' => 'enable_marchand_on', 'enable_notes' => 'enable_notes_on', 'enable_bot' => 'enable_bot_on'] as $key => $flag) {
    				$parse[$flag] = (string) ($game_config[$key] ?? '0') === '1';
    			}



    			$parse['closed']                 = ($game_config['game_disable'] == 1) ? " checked = 'checked' ":"";
    			$parse['close_reason']           = stripslashes( $game_config['close_reason'] );

    			$parse['newsframe']              = ($game_config['OverviewNewsFrame'] == 1) ? " checked = 'checked' ":"";
    			$parse['NewsTextVal']            = stripslashes( $game_config['OverviewNewsText'] );

    			$parse['googlead']               = ($game_config['OverviewBanner'] == 1) ? " checked = 'checked' ":"";
    			$parse['GoogleAdVal']            = stripslashes( $game_config['OverviewClickBanner'] );

    			$parse['debug']                  = ($game_config['debug'] == 1)        ? " checked = 'checked' ":"";

    			$parse['bannerframe']            = ($game_config['ForumBannerFrame'] == 1) ? " checked = 'checked' ":"";

    			$PageTPL                         = Template::get('admin/options_body');
    			$Page                            = $MustacheEngine->render( $PageTPL,  $parse );

    			Page::display( $Page, $lang['adm_opt_title'], false, true );
    		}
    	} else {
    		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
    	}
    	die;
    }

    /**
     * Settings of this universe; the lobby settings (Core\Config::LOBBY_SETTINGS, shared by every
     * universe) change only for lobby administrators.
     */
    private static function save(string $name, mixed $value): void
    {
        if (in_array($name, \Xmke\Xnova\Core\Config::LOBBY_SETTINGS, true) && !\Xmke\Xnova\Lobby\Account::isLobbyAdmin()) {
            return;
        }
        \Xmke\Xnova\Core\Config::set($name, (string) $value);
    }
}
