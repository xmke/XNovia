<?php

// Réglages de l'assurance de flotte, des commandants de flotte et du marché entre joueurs
// (Game\Features), affichés dans l'administration du lobby et sur la page admin Fonctionnalités.

$lang['feat_group_general'] = 'Réglages généraux';
$lang['feat_group_insurance'] = 'Assurance de flotte';
$lang['feat_group_commanders'] = 'Commandants de flotte';
$lang['feat_group_market'] = 'Marché galactique';
$lang['feat_desc_insurance'] = 'Police souscrite avec une flotte : une partie des vaisseaux détruits en combat est remboursée. Taux = taux de base × historique de pertes × facteur de la cible, borné entre le minimum et le maximum.';
$lang['feat_desc_commanders'] = 'Amiraux recrutés contre des ressources et placés à la tête d\'une flotte ; ils gagnent de l\'expérience au combat et dépensent des points de compétence.';
$lang['feat_desc_market'] = 'Offres entre joueurs, marchandises en dépôt, livrées par des convois que les autres joueurs peuvent intercepter.';

$lang['feat_ins_enabled'] = 'Assurance disponible';
$lang['feat_ins_coverage'] = 'Remboursement des vaisseaux détruits (% de leur coût)';
$lang['feat_ins_base_rate'] = 'Taux de base (centièmes de %, 500 = 5 %)';
$lang['feat_ins_min_rate'] = 'Taux minimum (centièmes de %)';
$lang['feat_ins_max_rate'] = 'Taux maximum (centièmes de %)';
$lang['feat_ins_history_days'] = 'Historique de pertes (jours)';
$lang['feat_ins_history_weight'] = 'Poids des pertes (%, 200 = jusqu\'à ×3)';
$lang['feat_ins_target_min'] = 'Facteur de la cible : minimum (%)';
$lang['feat_ins_target_max'] = 'Facteur de la cible : maximum (%)';
$lang['feat_ins_free_target'] = 'Facteur d\'une position libre (%)';

$lang['feat_cmd_enabled'] = 'Recrutement ouvert';
$lang['feat_cmd_max'] = 'Commandants par joueur';
$lang['feat_cmd_max_level'] = 'Niveau maximum';
$lang['feat_cmd_max_points'] = 'Points par compétence';
$lang['feat_cmd_bonus_attack'] = 'Attaque par point (%)';
$lang['feat_cmd_bonus_speed'] = 'Vitesse par point (%)';
$lang['feat_cmd_bonus_fuel'] = 'Carburant économisé par point (%)';
$lang['feat_cmd_xp_level'] = 'Expérience par niveau² (le niveau N demande ce nombre × N²)';
$lang['feat_cmd_xp_win'] = 'Expérience d\'une bataille gagnée';
$lang['feat_cmd_xp_draw'] = 'Expérience d\'un match nul';
$lang['feat_cmd_xp_loss'] = 'Expérience d\'une bataille perdue';
$lang['feat_cmd_xp_resources'] = 'Ressources d\'unités ennemies détruites par point d\'expérience en plus';
$lang['feat_cmd_xp_bonus_max'] = 'Expérience en plus par bataille : maximum';
$lang['feat_cmd_cost_metal'] = 'Recrutement : métal';
$lang['feat_cmd_cost_crystal'] = 'Recrutement : cristal';
$lang['feat_cmd_cost_deuterium'] = 'Recrutement : deutérium';
$lang['feat_cmd_cost_growth'] = 'Hausse du coût par commandant en vie (%, 200 = ×2)';
$lang['feat_cmd_capture_chance'] = 'Capture plutôt que mort (%)';
$lang['feat_cmd_ransom_metal'] = 'Rançon par niveau + 1 : métal';
$lang['feat_cmd_ransom_crystal'] = 'Rançon par niveau + 1 : cristal';
$lang['feat_cmd_ransom_deuterium'] = 'Rançon par niveau + 1 : deutérium';
$lang['feat_cmd_captivity_days'] = 'Captivité sans rançon (jours)';

$lang['feat_mkt_enabled'] = 'Marché ouvert';
$lang['feat_mkt_min_amount'] = 'Quantité minimum de chaque côté';
$lang['feat_mkt_max_open'] = 'Offres ouvertes par joueur';
$lang['feat_mkt_min_ratio'] = 'Valeur proposée / valeur demandée : minimum (%)';
$lang['feat_mkt_max_ratio'] = 'Valeur proposée / valeur demandée : maximum (%)';
$lang['feat_mkt_convoy_speed'] = 'Vitesse des convois (1 à 10, 10 = 100 %)';
$lang['feat_mkt_intercept'] = 'Interception des convois';

$lang['feat_inconsistent'] = 'Valeurs incohérentes : vérifiez « %s » (minimum au-dessus du maximum, économie de carburant de 90 %% ou plus, plus de points que l\'on peut gagner, ou ratio du marché qui exclut les cours du marchand).';

$lang['adm_features_explain'] = 'Réglages de l\'univers actuel. Ils s\'appliquent tout de suite ; quand une fonctionnalité est coupée, ce qui est en cours (polices, commandants en mission, offres et convois) est quand même réglé. L\'administration du lobby propose les mêmes réglages à la création d\'un univers.';
$lang['adm_features_saved'] = 'Réglages enregistrés.';
$lang['adm_features_reset'] = 'Valeurs par défaut';
$lang['adm_features_default'] = 'défaut :';
$lang['adm_features_save'] = 'Enregistrer';
$lang['adm_features_invalid'] = 'Valeur invalide pour « %s » : un nombre entier entre %s et %s.';
