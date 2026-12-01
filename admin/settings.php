<?php
/**
 * Tis file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

define('INSIDE' , true);
define('INSTALL' , false);
define('IN_ADMIN', true);
require_once dirname(dirname(__FILE__)) .'/common.php';


function DisplayGameSettingsPage ( $CurrentUser ) {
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
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'game_disable\';', 'config', [$game_config['game_disable']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'close_reason\';', 'config', [$game_config['close_reason']]);

		//Stats

			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'stat_settings\';', 'config', [$game_config['stat_settings']]);
			// Stored points are worth the new number of resources from now on.
			\Xmke\Xnova\Game\Score\Scoreboard::rescale($previousResourcesPerPoint, (float) $game_config['stat_settings']);


				// Game configuration
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'forum_url\';', 'config', [$game_config['forum_url']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'game_name\';', 'config', [$game_config['game_name']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'game_speed\';', 'config', [$game_config['game_speed']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'fleet_speed\';', 'config', [$game_config['fleet_speed']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'resource_multiplier\';', 'config', [$game_config['resource_multiplier']]);

			// Page Generale
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'OverviewNewsFrame\';', 'config', [$game_config['OverviewNewsFrame']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'OverviewNewsText\';', 'config', [$game_config['OverviewNewsText']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'OverviewBanner\';', 'config', [$game_config['OverviewBanner']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'OverviewClickBanner\';', 'config', [$game_config['OverviewClickBanner']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'ForumBannerFrame\';', 'config', [$game_config['ForumBannerFrame']]);

			//Banner.
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'banner_source_post\';', 'config', [$game_config['banner_source_post']]);

			// Additional menu link.
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'link_enable\';', 'config', [$game_config['link_enable']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'link_name\';', 'config', [$game_config['link_name']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'link_url\';', 'config', [$game_config['link_url']]);

			// Planet options
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'initial_fields\';', 'config', [$game_config['initial_fields']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'metal_basic_income\';', 'config', [$game_config['metal_basic_income']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'crystal_basic_income\';', 'config', [$game_config['crystal_basic_income']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'deuterium_basic_income\';', 'config', [$game_config['deuterium_basic_income']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'energy_basic_income\';', 'config', [$game_config['energy_basic_income']]);

			//Bot antimulti
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'bot_name\';', 'config', [$game_config['bot_name']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'bot_address\';', 'config', [$game_config['bot_address']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'ban_duration\';', 'config', [$game_config['ban_duration']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'enable_bot\';', 'config', [$game_config['enable_bot']]);

			//Check enabled pages.
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'enable_announces\';', 'config', [$game_config['enable_announces']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'enable_marchand\';', 'config', [$game_config['enable_marchand']]);
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'enable_notes\';', 'config', [$game_config['enable_notes']]);

			// Mode Debug
			Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` =\'debug\'', 'config', [$game_config['debug']]);
			Page::adminMessage('Options changees avec succes !', 'Succes');
		} else {

			$parse = $lang + ['csrf_token' => Csrf::token()];
			$parse['game_name']              = $game_config['game_name'];
			$parse['game_speed']             = $game_config['game_speed'];
			$parse['fleet_speed']            = $game_config['fleet_speed'];
			$parse['resource_multiplier']    = $game_config['resource_multiplier'];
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

	$Page = DisplayGameSettingsPage ( $user );
