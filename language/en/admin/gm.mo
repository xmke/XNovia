<?php
// Game Master pages of the administration.

// Staff action log
$lang['gm_date'] = 'Date';
$lang['gm_log_title'] = 'Staff action log';
$lang['gm_log_staff'] = 'Staff member';
$lang['gm_log_action'] = 'Action';
$lang['gm_log_target'] = 'Target';
$lang['gm_log_details'] = 'Details';
$lang['gm_log_empty'] = 'No action recorded.';
$lang['gm_log_all_staff'] = 'Whole staff';
$lang['gm_log_all_actions'] = 'Every action';
$lang['gm_act_ban'] = 'Ban';
$lang['gm_act_unban'] = 'Ban lifted';
$lang['gm_act_credit'] = 'Resources credited';
$lang['gm_act_add_moon'] = 'Moon created';
$lang['gm_act_password'] = 'Password changed';
$lang['gm_act_level'] = 'Level changed';
$lang['gm_act_delete_player'] = 'Player deleted';
$lang['gm_act_settings'] = 'Settings';
$lang['gm_act_mass_message'] = 'Message to everyone';
$lang['gm_act_reset'] = 'Universe reset';
$lang['gm_act_sales'] = 'Sales';
$lang['gm_act_random_players'] = 'Random players';
$lang['gm_act_statbuilder'] = 'Points recomputed';
$lang['gm_act_migrations'] = 'Migrations';
$lang['gm_act_errors_purge'] = 'Errors purged';
$lang['gm_act_messages_delete'] = 'Messages deleted';
$lang['gm_act_cache'] = 'Cache cleared';
$lang['gm_act_queue_fix'] = 'Queues repaired';

// Player sheet and shared words
$lang['gm_none'] = 'None';
$lang['gm_until'] = 'Until';
$lang['gm_edit'] = 'Edit';
$lang['gm_duration'] = 'Duration';
$lang['gm_planet'] = 'Planet';
$lang['gm_fields'] = 'Fields';
$lang['gm_mission'] = 'Mission';
$lang['gm_other_player'] = 'Other player';
$lang['gm_from'] = 'From';
$lang['gm_to'] = 'To';
$lang['gm_ships'] = 'Ships';
$lang['gm_cargo'] = 'Cargo';
$lang['gm_arrival'] = 'Due';
$lang['gm_returning'] = 'returning';
$lang['gm_player_title'] = 'Player sheet';
$lang['gm_player_unknown'] = 'Player not found.';
$lang['gm_player_role_player'] = 'Player';
$lang['gm_player_online'] = 'Online';
$lang['gm_player_vacation'] = 'Vacation mode';
$lang['gm_player_banned'] = 'Banned until';
$lang['gm_player_email'] = 'Email';
$lang['gm_player_registered'] = 'Registered';
$lang['gm_player_last_online'] = 'Last online';
$lang['gm_player_ip'] = 'IP address';
$lang['gm_player_agent'] = 'Browser';
$lang['gm_player_same_ip'] = 'Same IP address';
$lang['gm_player_alliance'] = 'Alliance';
$lang['gm_player_points'] = 'Points';
$lang['gm_player_points_detail'] = 'Buildings / research / fleet / defense';
$lang['gm_player_raids'] = 'Raids (total / won / lost)';
$lang['gm_player_resources'] = 'Resources on the planets';
$lang['gm_player_write'] = 'Write';
$lang['gm_player_level'] = 'Change the level';
$lang['gm_player_edit'] = 'Edit the player';
$lang['gm_player_quick_ban'] = 'Ban';
$lang['gm_player_quick_credit'] = 'Credit resources';
$lang['gm_player_planets'] = 'Planets and moons';
$lang['gm_player_home'] = 'Home planet';
$lang['gm_player_fleets'] = 'Flying fleets';
$lang['gm_player_research'] = 'Research';
$lang['gm_player_sanctions'] = 'Sanctions';
$lang['gm_player_staff_actions'] = 'Staff actions';

// Global search
$lang['gm_members'] = 'Members';
$lang['gm_search_title'] = 'Search';
$lang['gm_search_players'] = 'Players';
$lang['gm_search_planets'] = 'Planets and moons';
$lang['gm_search_alliances'] = 'Alliances';
$lang['gm_search_ip'] = 'IP addresses';
$lang['gm_search_hint'] = 'Player, email, planet, coordinates (1:42:7), alliance, tag or IP address';
$lang['gm_search_button'] = 'Search';
$lang['gm_search_short'] = 'Type at least 2 characters.';

// Graduated sanctions
$lang['gm_sanction_new'] = 'New sanction';
$lang['gm_sanction_player'] = 'Player';
$lang['gm_sanction_type'] = 'Sanction';
$lang['gm_sanction_reason'] = 'Reason';
$lang['gm_sanction_details'] = 'Details';
$lang['gm_sanction_details_hint'] = 'Sent to the player with the reason.';
$lang['gm_sanction_duration_hint'] = 'Ignored for a warning.';
$lang['gm_sanction_apply'] = 'Sanction';
$lang['gm_sanction_history'] = 'Sanction history';
$lang['gm_sanction_all_types'] = 'Every sanction';
$lang['gm_sanction_running'] = 'Running';
$lang['gm_sanction_over'] = 'Over';
$lang['gm_sanction_lifted'] = 'Lifted';
$lang['gm_sanction_lift'] = 'Lift';
$lang['gm_sanction_state'] = 'State';
$lang['gm_sanction_need_duration'] = 'Give a duration for muted messaging or a ban.';
$lang['gm_player_former_bans'] = 'Former bans';
$lang['gm_act_sanction_warning'] = 'Warning';
$lang['gm_act_sanction_mute'] = 'Messaging muted';
$lang['gm_act_sanction_ban'] = 'Ban';
$lang['gm_act_sanction_lift'] = 'Sanction lifted';

// Planet and player editor
$lang['gm_editor_planet'] = 'Planet editor';
$lang['gm_editor_player'] = 'Player editor';
$lang['gm_editor_unknown'] = 'Not found.';
$lang['gm_editor_owner'] = 'Owner';
$lang['gm_editor_name'] = 'Name';
$lang['gm_editor_saved'] = 'Changes saved';
$lang['gm_editor_hint'] = 'Every changed value is written to the staff log (old → new value) and the points of the player are computed again.';
$lang['gm_editor_save'] = 'Save';
$lang['gm_editor_confirm'] = 'Save these changes?';
$lang['gm_editor_section_resources'] = 'Resources';
$lang['gm_editor_section_build'] = 'Buildings';
$lang['gm_editor_section_fleet'] = 'Ships';
$lang['gm_editor_section_defense'] = 'Defenses';
$lang['gm_editor_section_tech'] = 'Research';
$lang['gm_editor_section_officer'] = 'Officers';
$lang['gm_editor_rpg_points'] = 'Officer points';
$lang['gm_act_edit_planet'] = 'Planet edited';
$lang['gm_act_edit_player'] = 'Player edited';

// Unban and unmute from the player sheet
$lang['gm_player_muted'] = 'Messaging muted until';
$lang['gm_player_unban'] = 'Unban';
$lang['gm_player_unmute'] = 'Unmute the messaging';
$lang['gm_act_unmute'] = 'Messaging unmuted';

// Alliances
$lang['gm_ally_unknown'] = 'Alliance not found.';
$lang['gm_ally_name'] = 'Name';
$lang['gm_ally_owner'] = 'Founder';
$lang['gm_ally_created'] = 'Created';
$lang['gm_ally_web'] = 'Website';
$lang['gm_ally_applicants'] = 'Applications';
$lang['gm_ally_rename'] = 'Rename';
$lang['gm_ally_rename_empty'] = 'The name and the tag are required.';
$lang['gm_ally_rename_taken'] = 'Another alliance already uses this name or tag.';
$lang['gm_ally_dissolve'] = 'Dissolve the alliance';
$lang['gm_ally_dissolve_text'] = 'Every member leaves the alliance, the applications are cancelled and the alliance is deleted. This cannot be undone.';
$lang['gm_ally_joined'] = 'Joined';
$lang['gm_ally_make_leader'] = 'Make founder';
$lang['gm_ally_kick'] = 'Kick';
$lang['gm_act_ally_rename'] = 'Alliance renamed';
$lang['gm_act_ally_kick'] = 'Kicked from an alliance';
$lang['gm_act_ally_leader'] = 'Founder changed';
$lang['gm_act_ally_dissolve'] = 'Alliance dissolved';

// Multiple account detection
$lang['gm_multi_tab_ip'] = 'Shared IP addresses';
$lang['gm_multi_tab_transfers'] = 'One-way transfers';
$lang['gm_multi_tab_fleets'] = 'Fleets between linked accounts';
$lang['gm_multi_period'] = 'Period:';
$lang['gm_multi_players'] = 'Players';
$lang['gm_multi_linked'] = 'Yes';
$lang['gm_multi_sent'] = 'Sent';
$lang['gm_multi_returned'] = 'Returned';
$lang['gm_multi_one_way'] = 'One way';
$lang['gm_multi_deliveries'] = 'Deliveries';
$lang['gm_multi_same_ip'] = 'Same IP';
$lang['gm_multi_last'] = 'Last';
$lang['gm_multi_explain_ip'] = 'Addresses used by at least two players during the period, from the connection history (the local address is ignored).';
$lang['gm_multi_explain_transfers'] = 'Resources delivered by transport from a player to another. An almost one-way transfer between two players sharing an address is a classic sign of pushing.';
$lang['gm_multi_explain_fleets'] = 'Fleets flying between two players who already used the same IP address.';

// Refresh of the production in the planet editor
$lang['gm_editor_production'] = 'Production';
$lang['gm_editor_last_update'] = 'updated on';
$lang['gm_editor_refresh'] = 'Refresh the production';
$lang['gm_editor_refreshed'] = 'Resources and production of the planet updated.';
$lang['gm_act_refresh_planet'] = 'Production refreshed';

// Anomalies
$lang['gm_anom_tab_points'] = 'Abnormal point gains';
$lang['gm_anom_tab_raids'] = 'Repeated raids';
$lang['gm_anom_tab_fleets'] = 'Oversized fleets';
$lang['gm_anom_before'] = 'Before';
$lang['gm_anom_now'] = 'Now';
$lang['gm_anom_gain'] = 'Gain';
$lang['gm_anom_growth'] = 'Growth';
$lang['gm_anom_attacker'] = 'Attacker';
$lang['gm_anom_defender'] = 'Defender';
$lang['gm_anom_attacks'] = 'Attacks';
$lang['gm_anom_last_day'] = 'In 24 h';
$lang['gm_anom_loot'] = 'Loot';
$lang['gm_anom_value'] = 'Value';
$lang['gm_anom_vs_median'] = 'Against the median';
$lang['gm_anom_explain_points'] = 'Players whose points grew the most during the period, from the daily record of the points. In red: a gain of at least 5 times the median gain or points doubled.';
$lang['gm_anom_explain_raids'] = 'Players who attacked the same planet several times. In red: more than %d attacks on the same planet within 24 hours.';
$lang['gm_anom_explain_fleets'] = 'Flying fleets by value (cost of their ships), compared with the median fleet.';
$lang['gm_anom_points_since'] = 'No record old enough yet: compared with the first record of %s.';
$lang['gm_anom_points_none'] = 'No record of the points yet (taken once a day).';
$lang['gm_anom_fleets_median'] = 'Value of the median fleet: %s.';

// Production of the planet in the editor (read only)
$lang['gm_editor_production_state'] = 'Production';
$lang['gm_editor_production_level'] = 'Production level';
$lang['gm_editor_level'] = 'Level';
$lang['gm_editor_basic_income'] = 'Basic income';
$lang['gm_editor_storage'] = 'Storage capacity';
$lang['gm_editor_per_hour'] = 'Total per hour';
$lang['gm_editor_per_day'] = 'Total per day';

// Announcements and scheduled maintenance
$lang['gm_news_preview'] = 'Banner shown to the players';
$lang['gm_news_preview_empty'] = 'No banner right now.';
$lang['gm_news_new'] = 'New announcement';
$lang['gm_news_edit'] = 'Edit the announcement';
$lang['gm_news_title'] = 'Title';
$lang['gm_news_body'] = 'Text';
$lang['gm_news_level'] = 'Style';
$lang['gm_news_from'] = 'From';
$lang['gm_news_list'] = 'Announcements';
$lang['gm_news_delete'] = 'Delete';
$lang['gm_news_invalid'] = 'Give a title or a text, and an end after the start.';
$lang['gm_news_level_info'] = 'Information';
$lang['gm_news_level_warning'] = 'Important';
$lang['gm_news_level_event'] = 'Event';
$lang['gm_news_state_running'] = 'Shown';
$lang['gm_news_state_planned'] = 'Scheduled';
$lang['gm_news_state_over'] = 'Over';
$lang['gm_maint_title'] = 'Scheduled maintenance';
$lang['gm_maint_explain'] = 'The game is closed to the players between these two dates (the staff keeps access). The maintenance is announced in the banner 48 hours before.';
$lang['gm_maint_end_hint'] = 'Empty: until cancelled.';
$lang['gm_maint_reason'] = 'Message shown to the players';
$lang['gm_maint_schedule'] = 'Schedule';
$lang['gm_maint_cancel'] = 'Cancel the maintenance';
$lang['gm_maint_running'] = 'Running:';
$lang['gm_maint_planned'] = 'Planned:';
$lang['gm_maint_invalid'] = 'Give a start, and an end after the start.';
$lang['gm_act_news_add'] = 'Announcement published';
$lang['gm_act_news_edit'] = 'Announcement edited';
$lang['gm_act_news_delete'] = 'Announcement deleted';
$lang['gm_act_maintenance'] = 'Maintenance scheduled';
$lang['gm_act_maintenance_cancel'] = 'Maintenance cancelled';

// Calendar of the events
$lang['gm_event_calendar'] = 'Calendar';
$lang['gm_event_new'] = 'New event';
$lang['gm_event_edit'] = 'Edit the event';
$lang['gm_event_type'] = 'Bonus';
$lang['gm_event_factor'] = 'Multiplier';
$lang['gm_event_now'] = 'now';
$lang['gm_event_title_hint'] = 'Shown in the banner of the players.';
$lang['gm_event_list'] = 'Events';
$lang['gm_event_how'] = 'How it works';
$lang['gm_event_explain'] = 'During an event, the chosen setting is multiplied for the players: production of the mines, speed of the fleets or speed of construction and research. The stored settings do not change. The event is announced in the banner of the game pages while it runs. Several events of the same type multiply each other.';
$lang['gm_event_invalid'] = 'Choose a bonus, a start and an end after the start.';
$lang['gm_event_type_production'] = 'Production';
$lang['gm_event_type_fleet'] = 'Fleet speed';
$lang['gm_event_type_build'] = 'Construction speed';
$lang['gm_event_day_1'] = 'Mon';
$lang['gm_event_day_2'] = 'Tue';
$lang['gm_event_day_3'] = 'Wed';
$lang['gm_event_day_4'] = 'Thu';
$lang['gm_event_day_5'] = 'Fri';
$lang['gm_event_day_6'] = 'Sat';
$lang['gm_event_day_7'] = 'Sun';
$lang['gm_act_event_add'] = 'Event scheduled';
$lang['gm_act_event_edit'] = 'Event edited';
$lang['gm_act_event_delete'] = 'Event deleted';

// Statistics
$lang['gm_stats_without_generated'] = 'Players made by the random player generator are left out.';
$lang['gm_stats_show_generated'] = 'Include them';
$lang['gm_stats_with_generated'] = 'Generated players are included.';
$lang['gm_stats_hide_generated'] = 'Leave them out';
$lang['gm_stats_players'] = 'Players';
$lang['gm_stats_vacation'] = 'on vacation';
$lang['gm_stats_active_day'] = 'Active in 24 h';
$lang['gm_stats_active_week'] = 'Active in 7 days';
$lang['gm_stats_active_month'] = 'Active in 30 days';
$lang['gm_stats_registrations'] = 'Registrations per day';
$lang['gm_stats_in_30_days'] = 'in 30 days';
$lang['gm_stats_last_seen'] = 'Players by day of last connection';
$lang['gm_stats_retention'] = 'Retention';
$lang['gm_stats_retention_explain'] = 'Players registered each week: share back at least one day, then one week after registering, and share still active in the last 7 days.';
$lang['gm_stats_week'] = 'Week of';
$lang['gm_stats_registered'] = 'Registered';
$lang['gm_stats_back_d1'] = 'Back after 1 day';
$lang['gm_stats_back_d7'] = 'Back after 7 days';
$lang['gm_stats_still_active'] = 'Active this week';
$lang['gm_stats_stock'] = 'Resources in stock';
$lang['gm_stats_points'] = 'Points by category';
$lang['gm_stats_top'] = 'Top players';

// Tickets
$lang['gm_ticket_all'] = 'All';
$lang['gm_ticket_all_categories'] = 'Every category';
$lang['gm_ticket_waiting'] = 'waiting';
$lang['gm_ticket_created'] = 'Opened';
$lang['gm_ticket_reply_hint'] = 'The player is told by message in their language.';
$lang['gm_ticket_answer_close'] = 'Send and close';
$lang['gm_ticket_reopen'] = 'Open again';
$lang['gm_act_ticket_reply'] = 'Ticket answered';
$lang['gm_act_ticket_close'] = 'Ticket closed';
$lang['gm_ov_tickets'] = 'tickets waiting';

// Server health
$lang['gm_health_db_size'] = 'Database size';
$lang['gm_health_tables'] = 'tables';
$lang['gm_health_pending'] = 'Migrations pending';
$lang['gm_health_uptodate'] = 'Up to date';
$lang['gm_health_late_fleets'] = 'Late fleets';
$lang['gm_health_errors_day'] = 'Errors in 24 h';
$lang['gm_health_in_total'] = 'in total';
$lang['gm_health_tasks'] = 'Periodic tasks';
$lang['gm_health_tasks_explain'] = 'These tasks are run by the pages of the players once their interval has passed. Being late means few visits in the universe.';
$lang['gm_health_task'] = 'Task';
$lang['gm_health_every'] = 'Every';
$lang['gm_health_last_run'] = 'Last run';
$lang['gm_health_ok'] = 'OK';
$lang['gm_health_late'] = 'Late';
$lang['gm_health_never'] = 'Never';
$lang['gm_health_off'] = 'Off';
$lang['gm_health_task_ranks'] = 'Rankings';
$lang['gm_health_task_snapshot'] = 'Daily record of the points';
$lang['gm_health_task_cleanup'] = 'Player cleanup';
$lang['gm_health_task_stock'] = 'Stock exchange close';
$lang['gm_health_version'] = 'Version';
$lang['gm_health_extensions'] = 'Extensions';
$lang['gm_health_disk'] = 'Free disk';
$lang['gm_health_db_server'] = 'Database server';
$lang['gm_health_largest'] = 'Largest tables';
$lang['gm_health_table'] = 'Table';
$lang['gm_health_rows'] = 'Rows (estimate)';
$lang['gm_health_size'] = 'Size';
$lang['gm_health_free'] = 'Free space';
$lang['gm_health_cache'] = 'Cache';
$lang['gm_health_folder'] = 'Folder';
$lang['gm_health_files'] = 'Files';
$lang['gm_health_writable'] = 'Writable';
$lang['gm_health_not_writable'] = 'No';
$lang['gm_health_late_explain'] = 'Fleets whose arrival or return passed more than 5 minutes ago. They are processed when their owner or target opens a page of the game.';
$lang['gm_health_late_by'] = 'Late by';

// Restoration after a bug
$lang['gm_restore_explain'] = 'After a bug, give back the ships lost in a combat: to the attacker on the planet its fleet left from, to the defender on the attacked planet (or their home planet if it changed hands). Each combat can be restored once; the players are told by message and their points are computed again. Only combats since the log was enabled are listed.';
$lang['gm_restore_combats'] = 'Combats';
$lang['gm_restore_show_all'] = 'Also show combats without losses';
$lang['gm_restore_outcome'] = 'Outcome';
$lang['gm_restore_attacker_lost'] = 'Lost by the attacker';
$lang['gm_restore_defender_lost'] = 'Lost by the defender';
$lang['gm_restore_report'] = 'Report';
$lang['gm_restore_done'] = 'Restored';
$lang['gm_restore_attacker'] = 'Give back to the attacker';
$lang['gm_restore_defender'] = 'Give back to the defender';
$lang['gm_restore_both'] = 'Give back to both';
$lang['gm_restore_confirm'] = 'Give back these ships? This combat cannot be restored again.';
$lang['gm_restore_invalid'] = 'Combat not found or already restored.';
$lang['gm_restore_outcome_a'] = 'Attacker won';
$lang['gm_restore_outcome_r'] = 'Defender won';
$lang['gm_restore_outcome_w'] = 'Draw';
$lang['gm_act_restore_ships'] = 'Ships given back';
