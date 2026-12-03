<?php

// Settings of the fleet insurance, the fleet commanders and the player market (Game\Features),
// shown in the lobby administration and on the admin page Game features.

$lang['feat_group_general'] = 'General settings';
$lang['feat_group_insurance'] = 'Fleet insurance';
$lang['feat_group_commanders'] = 'Fleet commanders';
$lang['feat_group_market'] = 'Galactic market';
$lang['feat_desc_insurance'] = 'Policy bought with a fleet: part of the ships destroyed in combat is refunded. Rate = base rate × loss history × target factor, kept between the minimum and the maximum.';
$lang['feat_desc_commanders'] = 'Admirals recruited with resources and put at the head of one fleet; they gain experience in combat and spend skill points.';
$lang['feat_desc_market'] = 'Offers between players, goods in escrow, delivered by convoys that other players can intercept.';

$lang['feat_ins_enabled'] = 'Insurance available';
$lang['feat_ins_coverage'] = 'Refund of the ships destroyed (% of their cost)';
$lang['feat_ins_base_rate'] = 'Base rate (hundredths of %, 500 = 5 %)';
$lang['feat_ins_min_rate'] = 'Minimum rate (hundredths of %)';
$lang['feat_ins_max_rate'] = 'Maximum rate (hundredths of %)';
$lang['feat_ins_history_days'] = 'Loss history (days)';
$lang['feat_ins_history_weight'] = 'Weight of the losses (%, 200 = up to ×3)';
$lang['feat_ins_target_min'] = 'Target factor: minimum (%)';
$lang['feat_ins_target_max'] = 'Target factor: maximum (%)';
$lang['feat_ins_free_target'] = 'Target factor of a free position (%)';

$lang['feat_cmd_enabled'] = 'Recruitment open';
$lang['feat_cmd_max'] = 'Commanders per player';
$lang['feat_cmd_max_level'] = 'Maximum level';
$lang['feat_cmd_max_points'] = 'Skill points per skill';
$lang['feat_cmd_bonus_attack'] = 'Attack per point (%)';
$lang['feat_cmd_bonus_speed'] = 'Speed per point (%)';
$lang['feat_cmd_bonus_fuel'] = 'Fuel saved per point (%)';
$lang['feat_cmd_xp_level'] = 'Experience per level² (level L needs this × L²)';
$lang['feat_cmd_xp_win'] = 'Experience of a battle won';
$lang['feat_cmd_xp_draw'] = 'Experience of a draw';
$lang['feat_cmd_xp_loss'] = 'Experience of a battle lost';
$lang['feat_cmd_xp_resources'] = 'Resources of enemy units destroyed per extra experience point';
$lang['feat_cmd_xp_bonus_max'] = 'Extra experience per battle: maximum';
$lang['feat_cmd_cost_metal'] = 'Recruitment: metal';
$lang['feat_cmd_cost_crystal'] = 'Recruitment: crystal';
$lang['feat_cmd_cost_deuterium'] = 'Recruitment: deuterium';
$lang['feat_cmd_cost_growth'] = 'Cost growth per commander alive (%, 200 = ×2)';
$lang['feat_cmd_capture_chance'] = 'Capture instead of death (%)';
$lang['feat_cmd_ransom_metal'] = 'Ransom per level + 1: metal';
$lang['feat_cmd_ransom_crystal'] = 'Ransom per level + 1: crystal';
$lang['feat_cmd_ransom_deuterium'] = 'Ransom per level + 1: deuterium';
$lang['feat_cmd_captivity_days'] = 'Captivity without ransom (days)';

$lang['feat_mkt_enabled'] = 'Market open';
$lang['feat_mkt_min_amount'] = 'Minimum amount per side';
$lang['feat_mkt_max_open'] = 'Open offers per player';
$lang['feat_mkt_min_ratio'] = 'Value offered / value asked: minimum (%)';
$lang['feat_mkt_max_ratio'] = 'Value offered / value asked: maximum (%)';
$lang['feat_mkt_convoy_speed'] = 'Speed of the convoys (1 to 10, 10 = 100 %)';
$lang['feat_mkt_intercept'] = 'Interception of the convoys';

$lang['feat_inconsistent'] = 'Inconsistent values: check « %s » (minimum above maximum, fuel saving of 90 %% or more, more points than can be earned, or a market ratio that excludes the merchant\'s rates).';

$lang['adm_features_explain'] = 'Settings of the current universe. They apply at once; when a feature is switched off, what is in progress (policies, commanders on duty, offers and convoys) is still settled. The lobby administration offers the same settings when it creates a universe.';
$lang['adm_features_saved'] = 'Settings saved.';
$lang['adm_features_reset'] = 'Default values';
$lang['adm_features_default'] = 'default:';
$lang['adm_features_save'] = 'Save';
$lang['adm_features_invalid'] = 'Invalid value for « %s »: a whole number between %s and %s.';
