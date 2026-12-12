<?php
/**
 * This file is part of XNova:Legacies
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

$QryTableFleetGroups         = "CREATE TABLE `{{table}}` ( ";
	$QryTableFleetGroups        .= "`id` bigint(20) unsigned NOT NULL auto_increment, ";
	$QryTableFleetGroups        .= "`name` varchar(50) default NULL, ";
	$QryTableFleetGroups        .= "`participants` mediumtext, ";
	$QryTableFleetGroups        .= "`fleets` mediumtext, ";
	$QryTableFleetGroups        .= "`arrival_time` int(32) default NULL, ";
	$QryTableFleetGroups        .= "`galaxy` int(2) default NULL, ";
	$QryTableFleetGroups        .= "`system` int(4) default NULL, ";
	$QryTableFleetGroups        .= "`planet` int(2) default NULL, ";
	$QryTableFleetGroups        .= "`invited` int(11) default NULL, ";
	$QryTableFleetGroups        .= "PRIMARY KEY  (`id`) ";
	$QryTableFleetGroups        .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table annonce
	$QryTableAnnonce     = "CREATE TABLE `{{table}}` ( ";
	$QryTableAnnonce    .= "`id` int(11) NOT NULL auto_increment, ";
	$QryTableAnnonce    .= "`user` mediumtext NOT NULL, ";
	$QryTableAnnonce    .= "`galaxy` int(11) NOT NULL, ";
	$QryTableAnnonce    .= "`system` int(11) NOT NULL, ";
	$QryTableAnnonce    .= "`metal_offered` bigint(11) NOT NULL, ";
	$QryTableAnnonce    .= "`crystal_offered` bigint(11) NOT NULL, ";
	$QryTableAnnonce    .= "`deuterium_offered` bigint(11) NOT NULL, ";
	$QryTableAnnonce    .= "`metal_wanted` bigint(11) NOT NULL, ";
	$QryTableAnnonce    .= "`crystal_wanted` bigint(11) NOT NULL, ";
	$QryTableAnnonce    .= "`deuterium_wanted` bigint(11) NOT NULL, ";
	$QryTableAnnonce    .= "PRIMARY KEY  (`id`) ";
	$QryTableAnnonce    .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table alliance
	$QryTableAlliance    = "CREATE TABLE `{{table}}` ( ";
	$QryTableAlliance   .= "`id` bigint(11) NOT NULL auto_increment, ";
	$QryTableAlliance   .= "`ally_name` varchar(32) default '', ";
	$QryTableAlliance   .= "`ally_tag` varchar(8) default '', ";
	$QryTableAlliance   .= "`ally_owner` int(11) NOT NULL default '0', ";
	$QryTableAlliance   .= "`ally_register_time` int(11) NOT NULL default '0', ";
	$QryTableAlliance   .= "`ally_description` mediumtext, ";
	$QryTableAlliance   .= "`ally_web` varchar(255) default '', ";
	$QryTableAlliance   .= "`ally_text` mediumtext, ";
	$QryTableAlliance   .= "`ally_image` varchar(255) default '', ";
	$QryTableAlliance   .= "`ally_request` mediumtext, ";
	$QryTableAlliance   .= "`ally_request_waiting` mediumtext, ";
	$QryTableAlliance   .= "`ally_request_notallow` tinyint(4) NOT NULL default '0', ";
	$QryTableAlliance   .= "`ally_owner_range` varchar(32) default '', ";
	$QryTableAlliance   .= "`ally_ranks` mediumtext, ";
	$QryTableAlliance   .= "`ally_members` int(11) NOT NULL default '0', ";
	$QryTableAlliance   .= "PRIMARY KEY  (`id`) ";
	$QryTableAlliance   .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table banned
	$QryTableBanned      = "CREATE TABLE `{{table}}` ( ";
	$QryTableBanned     .= "`id` bigint(11) NOT NULL auto_increment, ";
	$QryTableBanned     .= "`who` varchar(64) NOT NULL default '', ";
	$QryTableBanned     .= "`theme` mediumtext NOT NULL, ";
	$QryTableBanned     .= "`who2` varchar(64) NOT NULL default '', ";
	$QryTableBanned     .= "`time` int(11) NOT NULL default '0', ";
	$QryTableBanned     .= "`longer` int(11) NOT NULL default '0', ";
	$QryTableBanned     .= "`author` varchar(64) NOT NULL default '', ";
	$QryTableBanned     .= "`email` varchar(64) NOT NULL default '', ";
	$QryTableBanned     .= "KEY `ID` (`id`) ";
	$QryTableBanned     .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table buddy
	$QryTableBuddy       = "CREATE TABLE `{{table}}` ( ";
	$QryTableBuddy      .= "`id` bigint(11) NOT NULL auto_increment, ";
	$QryTableBuddy      .= "`sender` int(11) NOT NULL default '0', ";
	$QryTableBuddy      .= "`owner` int(11) NOT NULL default '0', ";
	$QryTableBuddy      .= "`active` tinyint(3) NOT NULL default '0', ";
	$QryTableBuddy      .= "`text` mediumtext, ";
	$QryTableBuddy      .= "PRIMARY KEY  (`id`) ";
	$QryTableBuddy      .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table config
	$QryTableConfig      = "CREATE TABLE `{{table}}` ( ";
	$QryTableConfig     .= "`config_name` varchar(64) NOT NULL default '', ";
	$QryTableConfig     .= "`config_value` mediumtext NOT NULL ";
	$QryTableConfig     .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Default configuration values
	$QryInsertConfig     = "INSERT INTO `{{table}}` ";
	$QryInsertConfig    .= "(`config_name`           , `config_value`) VALUES ";
	$QryInsertConfig    .= "('users_amount'          , '0'), ";
	$QryInsertConfig    .= "('game_speed'            , '2500'), ";
	$QryInsertConfig    .= "('fleet_speed'           , '2500'), ";
	$QryInsertConfig    .= "('resource_multiplier'   , '1'), ";
	$QryInsertConfig    .= "('energy_multiplier'     , '1'), ";
	$QryInsertConfig    .= "('fleet_debris_percentage'             , '30'), ";
	$QryInsertConfig    .= "('defense_debris_percentage'              , '0'), ";
	$QryInsertConfig    .= "('initial_fields'        , '163'), ";
	$QryInsertConfig    .= "('COOKIE_NAME'           , 'XNova Legacies'), ";
	$QryInsertConfig    .= "('game_name'             , 'XNova Legacies'), ";
	$QryInsertConfig    .= "('game_disable'          , '1'), ";
	$QryInsertConfig    .= "('registration_captcha'                  , '0'), ";
	$QryInsertConfig    .= "('close_reason'          , 'The game is closed for the moment.'), ";
	$QryInsertConfig    .= "('metal_basic_income'    , '20'), ";
	$QryInsertConfig    .= "('crystal_basic_income'  , '10'), ";
	$QryInsertConfig    .= "('deuterium_basic_income', '0'), ";
	$QryInsertConfig    .= "('energy_basic_income'   , '0'), ";
	$QryInsertConfig    .= "('BuildLabWhileRun'      , '0'), ";
	$QryInsertConfig    .= "('LastAssignedGalaxyPos'   , '1'), ";
	$QryInsertConfig    .= "('LastAssignedSystemPos'   , '8'), ";
	$QryInsertConfig    .= "('LastAssignedPlanetPos'   , '3'), ";
	$QryInsertConfig    .= "('vacation_mode_minimum'     , '1'), ";
	$QryInsertConfig    .= "('noobprotection'        , '1'), ";
	$QryInsertConfig    .= "('noobprotectiontime'    , '5000'), ";
	$QryInsertConfig    .= "('noobprotectionmulti'   , '5'), ";
	$QryInsertConfig    .= "('forum_url'             , 'http://board.xnova-ng.org/' ), ";
	$QryInsertConfig    .= "('OverviewNewsFrame'     , '1' ), ";
	$QryInsertConfig    .= "('OverviewNewsText'      , 'Welcome to the new XNova server' ), ";
	$QryInsertConfig    .= "('OverviewBanner'        , '0' ), ";
	$QryInsertConfig    .= "('OverviewClickBanner'   , '' ), ";
	$QryInsertConfig    .= "('ExtCopyFrame'          , '0' ), ";
	$QryInsertConfig    .= "('ExtCopyOwner'          , '' ), ";
	$QryInsertConfig    .= "('ExtCopyFunct'          , '' ), ";
	$QryInsertConfig    .= "('ForumBannerFrame'      , '0' ), ";
	$QryInsertConfig    .= "('stat_settings'          , '1000' ), ";
	$QryInsertConfig    .= "('stats'                 , '' ), ";
	$QryInsertConfig    .= "('stats_ranked_at'       , '0' ), ";
	$QryInsertConfig    .= "('stats_snapshot_at'     , '0' ), ";
	$QryInsertConfig    .= "('points_version'        , '1' ), ";
	$QryInsertConfig    .= "('link_enable'          , '0' ), ";
	$QryInsertConfig    .= "('link_name'          , '' ), ";
	$QryInsertConfig    .= "('link_url'          , '' ), ";
	$QryInsertConfig    .= "('enable_announces'      , '1' ), ";
	$QryInsertConfig    .= "('enable_marchand'                 , '1'), ";
	$QryInsertConfig    .= "('enable_notes'                 , '1'), ";
	$QryInsertConfig    .= "('bot_name'                 , 'XNoviana Reali'), ";
	$QryInsertConfig    .= "('bot_address'          , 'xnova@xnova-ng.org' ), ";
	$QryInsertConfig    .= "('banner_source_post'          , '../images/bann.png' ), ";
	$QryInsertConfig    .= "('ban_duration'          , '30' ), ";
	$QryInsertConfig    .= "('enable_bot'          , '0' ), ";
	$QryInsertConfig    .= "('debug'                 , '0') ";
	$QryInsertConfig    .= ";";


	// Table declared (multicomptes)
	$QryTabledeclared         = "CREATE TABLE `{{table}}` ( ";
	$QryTabledeclared        .= "`declarator`TEXT NOT NULL, ";
	$QryTabledeclared        .= "`declared_1`TEXT NOT NULL, ";
	$QryTabledeclared        .= "`declared_2`TEXT NOT NULL, ";
	$QryTabledeclared        .= "`declared_3`TEXT NOT NULL, ";
	$QryTabledeclared        .= "`reason`TEXT NOT NULL, ";
	$QryTabledeclared        .= "`declarator_name`TEXT NOT NULL ";

	$QryTabledeclared       .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table errors
	$QryTableErrors      = "CREATE TABLE `{{table}}` ( ";
	$QryTableErrors     .= "`error_id` bigint(11) NOT NULL auto_increment, ";
	$QryTableErrors     .= "`error_sender` varchar(32) NOT NULL default '0', ";
	$QryTableErrors     .= "`error_time` int(11) NOT NULL default '0', ";
	$QryTableErrors     .= "`error_type` varchar(32) NOT NULL default 'unknown', ";
	$QryTableErrors     .= "`error_text` mediumtext, ";
	$QryTableErrors     .= "PRIMARY KEY  (`error_id`) ";
	$QryTableErrors     .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table fleets
	$QryTableFleets      = "CREATE TABLE `{{table}}` ( ";
	$QryTableFleets     .= "`fleet_id` bigint(11) NOT NULL auto_increment, ";
	$QryTableFleets     .= "`fleet_owner` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_mission` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_amount` bigint(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_array` mediumtext, ";
	$QryTableFleets     .= "`fleet_start_time` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_start_galaxy` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_start_system` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_start_planet` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_start_type` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_end_time` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_end_stay` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_end_galaxy` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_end_system` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_end_planet` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_end_type` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_taget_owner` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_resource_metal` bigint(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_resource_crystal` bigint(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_resource_deuterium` bigint(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_target_owner` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`fleet_group` int (11) NOT NULL DEFAULT '0', ";
	$QryTableFleets     .= "`fleet_mess` int(11) NOT NULL default '0', ";
	$QryTableFleets     .= "`start_time` int(11) default NULL, ";
	$QryTableFleets     .= "PRIMARY KEY  (`fleet_id`) ";
	$QryTableFleets     .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table galaxy
	$QryTableGalaxy      = "CREATE TABLE `{{table}}` ( ";
	$QryTableGalaxy     .= "`galaxy` int(2) NOT NULL default '0', ";
	$QryTableGalaxy     .= "`system` int(3) NOT NULL default '0', ";
	$QryTableGalaxy     .= "`planet` int(2) NOT NULL default '0', ";
	$QryTableGalaxy     .= "`id_planet` int(11) NOT NULL default '0', ";
	$QryTableGalaxy     .= "`metal` bigint(11) NOT NULL default '0', ";
	$QryTableGalaxy     .= "`crystal` bigint(11) NOT NULL default '0', ";
	$QryTableGalaxy     .= "`id_moon` int(11) NOT NULL default '0', ";
	$QryTableGalaxy     .= "`moon` int(2) NOT NULL default '0', ";
	$QryTableGalaxy     .= "KEY `galaxy` (`galaxy`), ";
	$QryTableGalaxy     .= "KEY `system` (`system`), ";
	$QryTableGalaxy     .= "KEY `planet` (`planet`) ";
	$QryTableGalaxy     .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table missile_attacks (interplanetary missiles in flight)
	$QryTableMissileAttacks       = "CREATE TABLE `{{table}}` ( ";
	$QryTableMissileAttacks      .= "`id` bigint(20) unsigned NOT NULL auto_increment, ";
	$QryTableMissileAttacks      .= "`impact_time` int(32) default NULL, ";
	$QryTableMissileAttacks      .= "`galaxy` int(2) default NULL, ";
	$QryTableMissileAttacks      .= "`system` int(4) default NULL, ";
	$QryTableMissileAttacks      .= "`planet` int(2) default NULL, ";
	$QryTableMissileAttacks      .= "`attacker_galaxy` int(2) default NULL, ";
	$QryTableMissileAttacks      .= "`attacker_system` int(4) default NULL, ";
	$QryTableMissileAttacks      .= "`attacker_planet` int(2) default NULL, ";
	$QryTableMissileAttacks      .= "`owner` int(32) default NULL, ";
	$QryTableMissileAttacks      .= "`target_id` int(32) default NULL, ";
	$QryTableMissileAttacks      .= "`missile_count` int(32) default NULL, ";
	$QryTableMissileAttacks      .= "`primary_target` int(32) default NULL, ";
	$QryTableMissileAttacks      .= "PRIMARY KEY  (`id`) ";
	$QryTableMissileAttacks      .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table lunas
	$QryTableLunas       = "CREATE TABLE `{{table}}` ( ";
	$QryTableLunas      .= "`id` bigint(11) NOT NULL auto_increment, ";
	$QryTableLunas      .= "`id_moon` int(11) NOT NULL default '0', ";
	$QryTableLunas      .= "`name` varchar(11) NOT NULL default 'Lune', ";
	$QryTableLunas      .= "`image` varchar(11) NOT NULL default 'mond', ";
	$QryTableLunas      .= "`destroyed` int(11) NOT NULL default '0', ";
	$QryTableLunas      .= "`id_owner` int(11) default NULL, ";
	$QryTableLunas      .= "`galaxy` int(11) default NULL, ";
	$QryTableLunas      .= "`system` int(11) default NULL, ";
	$QryTableLunas      .= "`planet` int(11) default NULL, ";
	$QryTableLunas      .= "`temp_min` int(11) NOT NULL default '0', ";
	$QryTableLunas      .= "`temp_max` int(11) NOT NULL default '0', ";
	$QryTableLunas      .= "`diameter` int(11) NOT NULL default '0', ";
	$QryTableLunas      .= "PRIMARY KEY  (`id`) ";
	$QryTableLunas      .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table messages
	$QryTableMessages    = "CREATE TABLE `{{table}}` ( ";
	$QryTableMessages   .= "`message_id` bigint(11) NOT NULL auto_increment, ";
	$QryTableMessages   .= "`message_owner` int(11) NOT NULL default '0', ";
	$QryTableMessages   .= "`message_sender` int(11) NOT NULL default '0', ";
	$QryTableMessages   .= "`message_time` int(11) NOT NULL default '0', ";
	$QryTableMessages   .= "`message_type` int(11) NOT NULL default '0', ";
	$QryTableMessages   .= "`message_from` varchar(48) default NULL, ";
	$QryTableMessages   .= "`message_subject` varchar(48) default NULL, ";
	$QryTableMessages   .= "`message_text` mediumtext, ";
	$QryTableMessages   .= "PRIMARY KEY  (`message_id`) ";
	$QryTableMessages   .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table notes
	$QryTableNotes       = "CREATE TABLE `{{table}}` ( ";
	$QryTableNotes      .= "`id` bigint(11) NOT NULL auto_increment, ";
	$QryTableNotes      .= "`owner` int(11) default NULL, ";
	$QryTableNotes      .= "`time` int(11) default NULL, ";
	$QryTableNotes      .= "`priority` tinyint(1) default NULL, ";
	$QryTableNotes      .= "`title` varchar(32) default NULL, ";
	$QryTableNotes      .= "`text` mediumtext, ";
	$QryTableNotes      .= "PRIMARY KEY  (`id`) ";
	$QryTableNotes      .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table planets
	$QryTablePlanets     = "CREATE TABLE `{{table}}` ( ";
	$QryTablePlanets    .= "`id` bigint(11) NOT NULL auto_increment, ";
	$QryTablePlanets    .= "`name` varchar(255) default NULL, ";
	$QryTablePlanets    .= "`id_owner` int(11) default NULL, ";
	$QryTablePlanets    .= "`galaxy` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`system` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`planet` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`last_update` int(11) default NULL, ";
	$QryTablePlanets    .= "`planet_type` int(11) NOT NULL default '1', ";
	$QryTablePlanets    .= "`destroyed` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`b_building` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`b_building_id` mediumtext, ";
	$QryTablePlanets    .= "`b_tech` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`b_tech_id` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`b_hangar` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`b_hangar_id` mediumtext, ";
	$QryTablePlanets    .= "`image` varchar(32) NOT NULL default 'normaltempplanet01', ";
	$QryTablePlanets    .= "`diameter` int(11) NOT NULL default '12800', ";
	$QryTablePlanets    .= "`points` bigint(20) default '0', ";
	$QryTablePlanets    .= "`field_current` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`field_max` int(11) NOT NULL default '163', ";
	$QryTablePlanets    .= "`temp_min` int(3) NOT NULL default '-17', ";
	$QryTablePlanets    .= "`temp_max` int(3) NOT NULL default '23', ";
	$QryTablePlanets    .= "`metal` double(132,8) NOT NULL default '0.00000000', ";
	$QryTablePlanets    .= "`metal_perhour` bigint(20) NOT NULL default '0', ";
	$QryTablePlanets    .= "`metal_max` bigint(20) default '100000', ";
	$QryTablePlanets    .= "`crystal` double(132,8) NOT NULL default '0.00000000', ";
	$QryTablePlanets    .= "`crystal_perhour` bigint(20) NOT NULL default '0', ";
	$QryTablePlanets    .= "`crystal_max` bigint(20) default '100000', ";
	$QryTablePlanets    .= "`deuterium` double(132,8) NOT NULL default '0.00000000', ";
	$QryTablePlanets    .= "`deuterium_perhour` bigint(20) NOT NULL default '0', ";
	$QryTablePlanets    .= "`deuterium_max` bigint(20) default '100000', ";
	$QryTablePlanets    .= "`energy_used` bigint(20) NOT NULL default '0', ";
	$QryTablePlanets    .= "`energy_max` bigint(20) NOT NULL default '0', ";
	$QryTablePlanets    .= "`metal_mine` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`crystal_mine` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`deuterium_synthesizer` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`solar_plant` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`fusion_plant` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`robot_factory` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`nano_factory` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`hangar` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`metal_store` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`crystal_store` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`deuterium_store` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`laboratory` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`terraformer` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`ally_deposit` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`silo` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`metal_mine_percent` int(11) NOT NULL default '10', ";
	$QryTablePlanets    .= "`crystal_mine_percent` int(11) NOT NULL default '10', ";
	$QryTablePlanets    .= "`deuterium_synthesizer_percent` int(11) NOT NULL default '10', ";
	$QryTablePlanets    .= "`solar_plant_percent` int(11) NOT NULL default '10', ";
	$QryTablePlanets    .= "`fusion_plant_percent` int(11) NOT NULL default '10', ";
	$QryTablePlanets    .= "`solar_satellite_percent` int(11) NOT NULL default '10', ";
	$QryTablePlanets    .= "`moon_base` bigint(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`phalanx` bigint(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`jump_gate` bigint(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "`last_jump_time` int(11) NOT NULL default '0', ";
	$QryTablePlanets    .= "PRIMARY KEY  (`id`) ";
	$QryTablePlanets    .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table rw
	$QryTableRw          = "CREATE TABLE `{{table}}` ( ";
	$QryTableRw         .= "`id_owner1` int(11) NOT NULL default '0', ";
	$QryTableRw         .= "`id_owner2` int(11) NOT NULL default '0', ";
	$QryTableRw         .= "`rid` varchar(72) NOT NULL, ";
	$QryTableRw         .= "`report` mediumtext NOT NULL, ";
	$QryTableRw         .= "`attacker_destroyed` tinyint(3) unsigned NOT NULL default '0', ";
	$QryTableRw         .= "`time` int(10) unsigned NOT NULL default '0', ";
	$QryTableRw         .= "UNIQUE KEY `rid` (`rid`), ";
	$QryTableRw         .= "KEY `id_owner1` (`id_owner1`,`rid`), ";
	$QryTableRw         .= "KEY `id_owner2` (`id_owner2`,`rid`), ";
	$QryTableRw         .= "KEY `time` (`time`), ";
	$QryTableRw         .= "FULLTEXT KEY `report` (`report`) ";
	$QryTableRw         .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table statpoints
	$QryTableStatPoints  = "CREATE TABLE `{{table}}` ( ";
	$QryTableStatPoints .= "`id_owner` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`id_ally` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`stat_type` int(2) NOT NULL, ";
	$QryTableStatPoints .= "`stat_code` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`tech_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`tech_old_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`tech_points` double NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`tech_count` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`build_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`build_old_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`build_points` double NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`build_count` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`defs_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`defs_old_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`defs_points` double NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`defs_count` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`fleet_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`fleet_old_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`fleet_points` double NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`fleet_count` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`total_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`total_old_rank` int(11) NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`total_points` double NOT NULL DEFAULT 0, ";
	$QryTableStatPoints .= "`total_count` int(11) NOT NULL, ";
	$QryTableStatPoints .= "`stat_date` int(11) NOT NULL, ";
	$QryTableStatPoints .= "KEY `TECH` (`tech_points`), ";
	$QryTableStatPoints .= "KEY `BUILDS` (`build_points`), ";
	$QryTableStatPoints .= "KEY `DEFS` (`defs_points`), ";
	$QryTableStatPoints .= "KEY `FLEET` (`fleet_points`), ";
	$QryTableStatPoints .= "KEY `TOTAL` (`total_points`) ";
	$QryTableStatPoints .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Table users
	$QryTableUsers       = "CREATE TABLE `{{table}}` ( ";
	$QryTableUsers      .= "`id` bigint(11) unsigned NOT NULL auto_increment PRIMARY KEY, ";
	$QryTableUsers      .= "`username` varchar(64) NOT NULL default '', ";
	$QryTableUsers      .= "`password` varchar(255) NOT NULL default '', ";
	$QryTableUsers      .= "`email` varchar(64) NOT NULL default '', ";
	$QryTableUsers      .= "`lang` varchar(8) NOT NULL default '" . Language::DEFAULT_LANGUAGE . "', ";
	$QryTableUsers      .= "`authlevel` tinyint(4) NOT NULL default '0', ";
	$QryTableUsers      .= "`id_planet` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`galaxy` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`system` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`planet` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`current_planet` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`user_lastip` varchar(16) NOT NULL default '', ";
	$QryTableUsers      .= "`user_agent` mediumtext, ";
	$QryTableUsers      .= "`current_page` mediumtext, ";
	$QryTableUsers      .= "`register_time` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`onlinetime` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`vacation_mode` tinyint(4) NOT NULL default '0', ";
	$QryTableUsers      .= "`vacation_until` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`delete_account` tinyint(4) NOT NULL default '0', ";
	$QryTableUsers      .= "`new_message` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`fleet_shortcut` mediumtext, ";
	$QryTableUsers      .= "`b_tech_planet` int(11) NOT NULL default '0', "; 
	$QryTableUsers      .= "`ally_id` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`ally_name` varchar(32) default '', ";
	$QryTableUsers      .= "`ally_request` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`ally_request_text` mediumtext, ";
	$QryTableUsers      .= "`ally_register_time` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`ally_rank_id` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`current_moon` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`lvl_miner` int(11) NOT NULL default '1', ";
	$QryTableUsers      .= "`lvl_raid` int(11) NOT NULL default '1', ";
	$QryTableUsers      .= "`xp_raid` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`xp_miner` int(11) NOT NULL default '0', ";
	$QryTableUsers      .= "`raids` bigint(20) NOT NULL default '0', ";
	$QryTableUsers      .= "`damage_inflicted` bigint(20) NOT NULL default '0', ";
	$QryTableUsers      .= "`banned` int(11) default NULL , ";
	$QryTableUsers      .= "`multi_validated` int(11) default NULL , ";
	$QryTableUsers      .= "`banned_until` int(11) default NULL , ";
	$QryTableUsers      .= "`raids1` int(11) default NULL , ";
	$QryTableUsers      .= "`raids_won` int(11) default NULL , ";
	$QryTableUsers      .= "`raids_lost` int(11) default NULL  ";
	$QryTableUsers      .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	

	$QryTriggersUsers[0]  = "CREATE TRIGGER `planets_rem_record` BEFORE DELETE ON `{{table}}users` FOR EACH ROW DELETE FROM {{table}}planets WHERE id_owner = OLD.id; ";
	$QryTriggersUsers[1]  = "CREATE TRIGGER `stats_add_record` AFTER INSERT ON `{{table}}users` FOR EACH ROW INSERT INTO {{table}}statpoints SET ";
	$QryTriggersUsers[1] .= "`id_owner` = NEW.id, ";
	$QryTriggersUsers[1] .= "`id_ally` = '0', ";
	$QryTriggersUsers[1] .= "`stat_type` = '1', ";
	$QryTriggersUsers[1] .= "`stat_code` = '1', ";
	$QryTriggersUsers[1] .= "`tech_points` = '0', ";
	$QryTriggersUsers[1] .= "`tech_count` = '0', ";
	$QryTriggersUsers[1] .= "`tech_rank` = '0', ";
	$QryTriggersUsers[1] .= "`tech_old_rank` = '0', ";
	$QryTriggersUsers[1] .= "`build_points` = '0', ";
	$QryTriggersUsers[1] .= "`build_count` = '0', ";
	$QryTriggersUsers[1] .= "`build_rank` = '0', ";
	$QryTriggersUsers[1] .= "`build_old_rank` = '0', ";
	$QryTriggersUsers[1] .= "`defs_points` = '0', ";
	$QryTriggersUsers[1] .= "`defs_count` = '0', ";
	$QryTriggersUsers[1] .= "`defs_rank` = '0', ";
	$QryTriggersUsers[1] .= "`defs_old_rank` = '0', ";
	$QryTriggersUsers[1] .= "`fleet_points` = '0', ";
	$QryTriggersUsers[1] .= "`fleet_count` = '0', ";
	$QryTriggersUsers[1] .= "`fleet_rank` = '0', ";
	$QryTriggersUsers[1] .= "`fleet_old_rank` = '0', ";
	$QryTriggersUsers[1] .= "`total_points` = '0', ";
	$QryTriggersUsers[1] .= "`total_count` = '0', ";
	$QryTriggersUsers[1] .= "`total_rank` = '0', ";
	$QryTriggersUsers[1] .= "`total_old_rank` = '0', ";
	$QryTriggersUsers[1] .= "`stat_date` = UNIX_TIMESTAMP(); ";
	$QryTriggersUsers[2] = "CREATE TRIGGER `stats_rem_record` BEFORE DELETE ON `{{table}}users` FOR EACH ROW DELETE FROM {{table}}statpoints WHERE id_owner = OLD.id AND stat_type = 1; ";
	$QryTriggersUsers[3] = "CREATE TRIGGER `tech_add_record` AFTER INSERT ON `{{table}}users` FOR EACH ROW INSERT INTO {{table}}users_tech SET uid = NEW.id; ";	
	$QryTriggersUsers[4] = "CREATE TRIGGER `tech_rem_record` BEFORE DELETE ON `{{table}}users` FOR EACH ROW DELETE FROM {{table}}users_tech WHERE `uid` = OLD.id; ";



	// Multi
	$QryTableMulti       = "CREATE TABLE `{{table}}` ( ";
	$QryTableMulti      .= "`id` int(11) NOT NULL auto_increment, ";
	$QryTableMulti      .= "`player` bigint(11) unsigned NOT NULL, ";
	$QryTableMulti      .= "`sharer` bigint(11) unsigned NOT NULL, ";
	$QryTableMulti      .= "`reason` mediumtext NOT NULL, ";
	$QryTableMulti      .= "PRIMARY KEY  (`id`) ";
	$QryTableMulti      .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	//The users_tech table stores technologies separately.
	$QryTableUsersTech = "CREATE TABLE `{{table}}` (";
	$QryTableUsersTech .= "`uid` bigint UNSIGNED NOT NULL, ";
	$QryTableUsersTech .= "`spy_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`computer_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`military_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`defence_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`shield_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`energy_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`hyperspace_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`combustion_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`impulse_motor_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`hyperspace_motor_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`laser_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`ion_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`plasma_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`intergalactic_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`expedition_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "`graviton_tech` int NOT NULL DEFAULT '0', ";
	$QryTableUsersTech .= "PRIMARY KEY  (`uid`) ";
	$QryTableUsersTech .= ") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; ";

	// Foreign keys added once the tables exist: table => [constraint, statement].
	$QryForeignKeys = [];
	$QryFKUsersTech  = "ALTER TABLE `{{table}}users_tech` ";
	$QryFKUsersTech .= "ADD CONSTRAINT `{{table}}users_tech_ibfk_1` FOREIGN KEY (`uid`) REFERENCES `{{table}}users` (`id`); ";
	$QryForeignKeys['users_tech'] = ['{{table}}users_tech_ibfk_1', $QryFKUsersTech];

	// Officers and dark matter, account settings and unread message counters of a player,
	// one row each (see Game\Player): created by the trigger player_rows_add, deleted with the player.
	$QryTableUsersRpg = "CREATE TABLE `{{table}}` (" .
		"`player_id` bigint UNSIGNED NOT NULL, " .
		"`rpg_geologist` int NOT NULL DEFAULT '0', " .
		"`rpg_admiral` int NOT NULL DEFAULT '0', " .
		"`rpg_engineer` int NOT NULL DEFAULT '0', " .
		"`rpg_technocrat` int NOT NULL DEFAULT '0', " .
		"`rpg_spy` int NOT NULL DEFAULT '0', " .
		"`rpg_constructor` int NOT NULL DEFAULT '0', " .
		"`rpg_scientist` int NOT NULL DEFAULT '0', " .
		"`rpg_commander` int NOT NULL DEFAULT '0', " .
		"`rpg_points` int NOT NULL DEFAULT '0', " .
		"`rpg_storekeeper` int NOT NULL DEFAULT '0', " .
		"`rpg_defender` int NOT NULL DEFAULT '0', " .
		"`rpg_destroyer` int NOT NULL DEFAULT '0', " .
		"`rpg_general` int NOT NULL DEFAULT '0', " .
		"`rpg_bunker` int NOT NULL DEFAULT '0', " .
		"`rpg_raider` int NOT NULL DEFAULT '0', " .
		"`rpg_emperor` int NOT NULL DEFAULT '0', " .
		"PRIMARY KEY (`player_id`)" .
		") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	$QryTableUsersSettings = "CREATE TABLE `{{table}}` (" .
		"`player_id` bigint UNSIGNED NOT NULL, " .
		"`planet_sort` tinyint NOT NULL DEFAULT '0', " .
		"`planet_sort_order` tinyint NOT NULL DEFAULT '0', " .
		"`spy_probe_count` tinyint NOT NULL DEFAULT '1', " .
		"`settings_tooltiptime` tinyint NOT NULL DEFAULT '5', " .
		"`settings_fleetactions` tinyint NOT NULL DEFAULT '0', " .
		"`settings_allylogo` tinyint NOT NULL DEFAULT '0', " .
		"`settings_esp` tinyint NOT NULL DEFAULT '1', " .
		"`settings_wri` tinyint NOT NULL DEFAULT '1', " .
		"`settings_bud` tinyint NOT NULL DEFAULT '1', " .
		"`settings_mis` tinyint NOT NULL DEFAULT '1', " .
		"PRIMARY KEY (`player_id`)" .
		") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	$QryTableUsersMnl = "CREATE TABLE `{{table}}` (" .
		"`player_id` bigint UNSIGNED NOT NULL, " .
		"`mnl_alliance` int NOT NULL DEFAULT '0', " .
		"`mnl_player` int NOT NULL DEFAULT '0', " .
		"`mnl_attack` int NOT NULL DEFAULT '0', " .
		"`mnl_spy` int NOT NULL DEFAULT '0', " .
		"`mnl_exploit` int NOT NULL DEFAULT '0', " .
		"`mnl_transport` int NOT NULL DEFAULT '0', " .
		"`mnl_expedition` int NOT NULL DEFAULT '0', " .
		"`mnl_general` int NOT NULL DEFAULT '0', " .
		"`mnl_buildlist` int NOT NULL DEFAULT '0', " .
		"PRIMARY KEY (`player_id`)" .
		") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	// Ships and defenses of a planet, one row each (see Game\Planet\PlanetUnits): created by the
	// trigger planet_units_add, deleted with the planet.
	$QryTablePlanetsShips = "CREATE TABLE `{{table}}` (" .
		"`planet_id` bigint NOT NULL, " .
		"`small_ship_cargo` bigint NOT NULL DEFAULT '0', " .
		"`big_ship_cargo` bigint NOT NULL DEFAULT '0', " .
		"`light_fighter` bigint NOT NULL DEFAULT '0', " .
		"`heavy_fighter` bigint NOT NULL DEFAULT '0', " .
		"`cruiser` bigint NOT NULL DEFAULT '0', " .
		"`battleship` bigint NOT NULL DEFAULT '0', " .
		"`colony_ship` bigint NOT NULL DEFAULT '0', " .
		"`recycler` bigint NOT NULL DEFAULT '0', " .
		"`spy_probe` bigint NOT NULL DEFAULT '0', " .
		"`bomber` bigint NOT NULL DEFAULT '0', " .
		"`solar_satellite` bigint NOT NULL DEFAULT '0', " .
		"`destroyer` bigint NOT NULL DEFAULT '0', " .
		"`death_star` bigint NOT NULL DEFAULT '0', " .
		"`battlecruiser` bigint NOT NULL DEFAULT '0', " .
		"`supernova` bigint NOT NULL DEFAULT '0', " .
		"PRIMARY KEY (`planet_id`)" .
		") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	$QryTablePlanetsDefense = "CREATE TABLE `{{table}}` (" .
		"`planet_id` bigint NOT NULL, " .
		"`missile_launcher` bigint NOT NULL DEFAULT '0', " .
		"`small_laser` bigint NOT NULL DEFAULT '0', " .
		"`big_laser` bigint NOT NULL DEFAULT '0', " .
		"`gauss_cannon` bigint NOT NULL DEFAULT '0', " .
		"`ion_cannon` bigint NOT NULL DEFAULT '0', " .
		"`plasma_cannon` bigint NOT NULL DEFAULT '0', " .
		"`small_protection_shield` enum('0','1') NOT NULL DEFAULT '0', " .
		"`big_protection_shield` enum('0','1') NOT NULL DEFAULT '0', " .
		"`interceptor_missile` int NOT NULL DEFAULT '0', " .
		"`interplanetary_missile` int NOT NULL DEFAULT '0', " .
		"PRIMARY KEY (`planet_id`)" .
		") ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

	$QryForeignKeys['users_rpg'] = ['{{table}}users_rpg_parent', "ALTER TABLE `{{table}}users_rpg` ADD CONSTRAINT `{{table}}users_rpg_parent` FOREIGN KEY (`player_id`) REFERENCES `{{table}}users` (`id`) ON DELETE CASCADE"];
	$QryForeignKeys['users_settings'] = ['{{table}}users_settings_parent', "ALTER TABLE `{{table}}users_settings` ADD CONSTRAINT `{{table}}users_settings_parent` FOREIGN KEY (`player_id`) REFERENCES `{{table}}users` (`id`) ON DELETE CASCADE"];
	$QryForeignKeys['users_mnl'] = ['{{table}}users_mnl_parent', "ALTER TABLE `{{table}}users_mnl` ADD CONSTRAINT `{{table}}users_mnl_parent` FOREIGN KEY (`player_id`) REFERENCES `{{table}}users` (`id`) ON DELETE CASCADE"];
	$QryForeignKeys['planets_ships'] = ['{{table}}planets_ships_parent', "ALTER TABLE `{{table}}planets_ships` ADD CONSTRAINT `{{table}}planets_ships_parent` FOREIGN KEY (`planet_id`) REFERENCES `{{table}}planets` (`id`) ON DELETE CASCADE"];
	$QryForeignKeys['planets_defense'] = ['{{table}}planets_defense_parent', "ALTER TABLE `{{table}}planets_defense` ADD CONSTRAINT `{{table}}planets_defense_parent` FOREIGN KEY (`planet_id`) REFERENCES `{{table}}planets` (`id`) ON DELETE CASCADE"];

	$QryTriggersUsers[5] = "CREATE TRIGGER `player_rows_add` AFTER INSERT ON `{{table}}users` FOR EACH ROW BEGIN "
		. "INSERT INTO `{{table}}users_rpg` SET `player_id` = NEW.id; "
		. "INSERT INTO `{{table}}users_settings` SET `player_id` = NEW.id; "
		. "INSERT INTO `{{table}}users_mnl` SET `player_id` = NEW.id; END";
	$QryTriggersUsers[6] = "CREATE TRIGGER `planet_units_add` AFTER INSERT ON `{{table}}planets` FOR EACH ROW BEGIN "
		. "INSERT INTO `{{table}}planets_ships` SET `planet_id` = NEW.id; "
		. "INSERT INTO `{{table}}planets_defense` SET `planet_id` = NEW.id; END";

?>