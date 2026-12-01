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

$lang['user_reset_cheater'] = "Une action non autorisée a été détectée et votre compte en était à l'origine. En guise de sanction, votre compte a été remis à zéro par le système. Tricher, c'est pas bien.";
$lang['user_reset_attempt'] = "Tentative de triche";
$lang['user_reset_attempt_adm'] = "Tentative de triche détectée, ID du joueur : ";

$lang['user_level'] = array (
	'0' => 'Joueur',
	'1' => 'Modérateur',
	'2' => 'Opérateur',
	'3' => 'Administrateur',
);

$lang['sys_phalanx'] = "Phalange";
$lang['sys_overview'] = "Vue Générale";
$lang['mod_merchant'] = "Merchant";
$lang['sys_moon'] = "Lune";
$lang['sys_error'] = "Erreur";
$lang['sys_no_vars'] = "Le fichier vars.php n'est pas présent, veuillez contacter un administrateur !";
$lang['sys_attacker_lostunits'] = "L'attaquant a perdu au total %s unités.";
$lang['sys_defender_lostunits'] = "Le défenseur a perdu au total %s unités.";
$lang['sys_gcdrunits'] = "Un champ de débris contenant %s unités de %s et %s unités de %s se forme dans l'orbite de cette planète.";
$lang['sys_moonproba'] = "La probabilitée de création d'une lune est de : %d %% ";
$lang['sys_moonbuilt'] = "Une lune fait son apparition autour de la planète %s [%d:%d:%d] !";
$lang['sys_attack_title']    = "Les flottes suivantes se sont affrontées le %s :";
$lang['sys_attack_attacker_pos'] = "Attaquant %s [%s:%s:%s]";
$lang['sys_attack_techologies'] = "Armes: %d %% Bouclier: %d %% Coque: %d %% ";
$lang['sys_attack_defender_pos'] = "Défenseur %s [%s:%s:%s]";
$lang['sys_ship_type'] = "Type";
$lang['sys_ship_count'] = "Nombre";
$lang['sys_ship_weapon'] = "Armes";
$lang['sys_ship_shield'] = "Bouclier";
$lang['sys_ship_armour'] = "Coque";
$lang['sys_destroyed'] = "Détruit!";
$lang['sys_attack_attack_wave'] = 'La flotte attaquante tire %s fois avec une puissance totale de %s sur le défenseur. Les boucliers du défenseur absorbent %s points de dégâts.';
$lang['sys_attack_defend_wave'] = 'La flotte défensive tire %s fois avec une puissance totale de %s sur l\'attaquant. Les boucliers de l\'attaquant absorbent %s points de dégâts.';
$lang['sys_defense_repaired'] = '%s défenses ont pu être réparées.';
$lang['sys_attacker_won'] = "L'attaquant a gagné la bataille !";
$lang['sys_defender_won'] = "Le défenseur a gagné la bataille !";
$lang['sys_both_won'] = "La bataille se termine par un match nul !";
$lang['sys_stolen_resources'] = "Il emporte %s unités de %s, %s unités de %s et %s unités de %s.";
$lang['sys_rapport_build_time'] = "Rapport simulé en %s secondes";
$lang['sys_mess_tower'] = "Tour de contrôle";
$lang['sys_mess_attack_report'] = "Rapport de combat";
$lang['sys_spy_maretials'] = "Matières premières sur";
$lang['sys_spy_fleet'] = "Flotte";
$lang['sys_spy_defenses'] = "Défenses";
$lang['sys_mess_qg'] = "Quartier général";
$lang['sys_mess_spy_report'] = "Rapport d\'espionnage";
$lang['sys_mess_spy_lostproba'] = "Probabilité de destruction de la flotte d\'espionnage : %d %% ";
$lang['sys_mess_spy_control'] = "Contrôle aérospatial";
$lang['sys_mess_spy_activity'] = "Activité d'espionnage";
$lang['sys_mess_spy_ennemyfleet'] = "Une flotte ennemie de la planète";
$lang['sys_mess_spy_seen_at'] = "a été aperçue à proximité de votre planète";
$lang['sys_mess_spy_destroyed'] = "Votre flotte a été détruites !";
$lang['sys_object_arrival'] = "Arrivée sur une planète";
$lang['sys_stay_mess_stay'] = "Stationnement de flotte";
$lang['sys_stay_mess_start'] = "Votre flotte atteint la planète ";
$lang['sys_stay_mess_back'] = "Votre flotte retourne à la planète ";
$lang['sys_stay_mess_end'] = " et y livre les ressources suivantes :";
$lang['sys_stay_mess_bend'] = " et y restitue les ressources suivantes :";
$lang['sys_adress_planet'] = "[%s:%s:%s]";
$lang['sys_stay_mess_goods'] = "%s : %s, %s : %s, %s : %s";
$lang['sys_colo_mess_from'] = "Colonisation";
$lang['sys_colo_mess_report'] = "Rapport de colonisation";
$lang['sys_colo_defaultname'] = "Colonie";
$lang['sys_colo_arrival'] = "La flotte atteint les coordonnées ";
$lang['sys_colo_maxcolo'] = ", mais malheureusement la colonisation est impossible, vous ne pouvez pas avoir plus de ";
$lang['sys_colo_allisok'] = ", et les colons commencent à développer cette nouvelle partie de l\'empire.";
$lang['sys_colo_badpos']  = ", et les colons ont trouvé un environnement peu propice à l\'extention de votre empire. Ils ont décidé de rebrousser chemin totalement dégoutés";
$lang['sys_colo_notfree'] = ", et les colons n\'ont pas trouvé de planète à ces coordonnées. Ils sont forcés de rebrousser chemin totalement démoralisés";
$lang['sys_colo_planet']  = " planètes !";
$lang['sys_expe_report'] = "Rapport d\'expédition";
$lang['sys_recy_report'] = "Rapport d\'exploitation";
$lang['sys_expe_blackholl_1'] = "La flotte a été aspirée dans un trou noir, elle est partiellement détruite !";
$lang['sys_expe_blackholl_2'] = "La flotte a été aspirée dans un trou noir, elle est entièrement détruite !";
$lang['sys_expe_nothing_1'] = "Vos explorateurs sont passés à côté d\'une superbe SuperNova et ont prit de magnifiques photos. Mais ils n\'ont trouvés aucune ressources";
$lang['sys_expe_nothing_2'] = "Vos explorateurs ont passés tout le temps imparti dans la zone choisie. Mais ils n\'ont trouvés ni ressources ni planète.";
$lang['sys_expe_found_goods'] = "La flotte a découvert un planète non habitée !<br>Vos explorateurs ont récupérés %s de %s, %s de %s et %s de %s";
$lang['sys_expe_found_ships'] = "Vos explorateurs ont trouvés des vaisseaux abandonnés en parfait état de marche.<br>Ils ont trouvés : ";
$lang['sys_expe_back_home'] = "Votre flotte d\'expédition rentre à quai.";
$lang['sys_mess_transport'] = "Flotte de Transport";
$lang['sys_tran_mess_owner'] = "Une de vos flottes arrive sur %s %s. Elle livre %s unitées de %s, %s unitées de %s et %s unitées de %s.";
$lang['sys_tran_mess_user']  = "Une flotte alliée venant de %s %s arrive sur %s %s elle livre %s unitées de %s, %s unitées de %s et %s unitées de %s.";
$lang['sys_mess_fleetback'] = "Retour de flotte";
$lang['sys_tran_mess_back'] = "Une de vos flottes rentre de %s %s. La flotte ne livre pas de ressources.";
$lang['sys_recy_gotten'] = "Vous avez collecté %s unités de %s et %s unités de %s.";
$lang['sys_notenough_money'] = "Vous ne disposez pas de suffisement de ressources pour lancer la construction de %s. Vous disposez de %s de %s, %s de %s et de %s de %s le cout du batiment etait de %s de %s, %s de %s et de %s de %s.";
$lang['sys_nomore_level'] = "Vous tentez de détruire un batiment que vous ne possédez plus ( %s ).";
$lang['sys_buildlist'] = "Liste de construction";
$lang['sys_buildlist_fail'] = "Construction impossible";
$lang['sys_gain'] = "Gains";
$lang['sys_perte_attaquant'] = "Perte Attaquant";
$lang['sys_defender_losses'] = "Perte Defenseur";
$lang['sys_debris'] = "Débris";
$lang['sys_noaccess'] = "Accés refusé";
$lang['sys_noalloaw'] = "Vous n'avez pas accés à cette page";
$lang['sys_request_ok'] = "Votre requête à bien été envoyée !";
$lang['sys_ok'] = "OK";

//Destruction de lune
$lang['sys_destruc_title']    = "Tentative de destruction lunaire du %s :";
$lang['sys_mess_destruc_report'] = "Rapport de destruction";
$lang['sys_destruc_lune'] = "La probabilitée de destruction de lune est de : %d %% ";
$lang['sys_destruc_rip'] = "La probabilitée de destruction de la flotte d\'étoile de la mort est de : %d %% ";
$lang['sys_destruc_stop'] = "Le défenseur a réussi a bloquer la tentative de destruction de lune";
$lang['sys_destruc_mess1'] = "Cette flotte d\'étoile de la mort concentre leurs chocs de gravitons alternants sur cette lune";
$lang['sys_destruc_mess'] = "Une flotte de la planète %s [%d:%d:%d] atteint la lune de la planète en [%d:%d:%d]";
$lang['sys_destruc_echec'] = ". Des tremblements secouent la surface de la lune. Mais quelque chose se passe mal. Les canons de gravitons secouent la flotte d\'étoile de la mort, il y a retour fatal. Hélas ! La flotte d\'étoile de la mort explose en millions de fragments! L\'explosion détruit entièrement la flotte.";
$lang['sys_destruc_reussi'] = ", provoquant un tremblement puis un déchirement total de celle-ci. Tous les bàtiments sont détruits - Mission accomplie !La lune est détruite! La flotte rentre à la planète de départ.";
$lang['sys_destruc_null'] = ", visiblement la flotte ne développe pas la puissance nécessaire - Echec de la mission! La flotte rentre à la planète de départ.";



// Strings moved out of the PHP code
$lang['shortcut_deleted'] = 'Le raccourci a été supprimé !';
$lang['ally_transfer_title'] = 'Abandonner / transférer l\'alliance';
$lang['shortcut_header'] = 'Nom [Galaxie/Système solaire/Planète]';
$lang['banned_account_title'] = 'Votre compte a été suspendu !';
$lang['banned_account_text'] = 'VOUS AVEZ ÉTÉ BANNI !';
$lang['adm_planet_list'] = 'Liste des planètes';
$lang['adm_planet_universe'] = 'Univers planétaire';
$lang['adm_planet_name'] = 'Nom de la planète';
$lang['adm_moon_list'] = 'Liste des lunes';
$lang['adm_moon_universe'] = 'Univers lunaire';
$lang['adm_parent_planet'] = 'Planète mère';
$lang['adm_galaxy'] = 'Galaxie';
$lang['adm_system'] = 'Système';
$lang['adm_position'] = 'Emplacement';
$lang['adm_activity'] = 'Activité';
$lang['decl_title'] = 'DÉCLARATION DE MULTICOMPTE';
$lang['decl_player1'] = 'Premier joueur impliqué';
$lang['decl_player2'] = 'Second joueur impliqué';
$lang['decl_player3'] = 'Troisième joueur impliqué';
$lang['decl_reason'] = 'Raison du multicompte';
$lang['adm_unban_title'] = 'Débannir un joueur';
$lang['adm_unban_player'] = 'Joueur à débannir';
$lang['adm_unban_button'] = 'Débannir';
$lang['adm_mass_title'] = 'Message général';
$lang['adm_mass_subject'] = 'Sujet';
$lang['adm_mass_text'] = 'Texte';
$lang['adm_mass_characters'] = 'caractères';
$lang['adm_mass_default'] = 'Message administratif';
$lang['sys_send'] = 'Envoyer';
$lang['sys_yes'] = 'Oui';
$lang['sys_delete'] = 'Supprimer';
$lang['sys_save'] = 'Enregistrer';
$lang['sys_reset'] = 'Réinitialiser';
$lang['fg_group_title'] = 'Association de flotte';
$lang['fg_rename_group'] = 'Modifier le nom de l\'association';
$lang['fg_invite'] = 'Inviter des participants';
$lang['email_verify_heading'] = 'Vérification de l\'adresse e-mail';
$lang['email_verify_button'] = 'Vérifier l\'adresse';
$lang['pwreset_back_home'] = 'Retour à l\'accueil';
$lang['pwreset_new_password'] = 'Nouveau mot de passe';
$lang['pwreset_confirm'] = 'Confirmation';
$lang['pwreset_change'] = 'Changer le mot de passe';
$lang['adm_moon_count'] = 'Il y a %d lunes';
$lang['adm_planet_count'] = 'Il y a %d planètes';
$lang['clock_text'] = 'Nous sommes le %s et il est %s.';
$lang['fg_fleet'] = 'Flotte';
$lang['fg_target'] = 'Objectif';
$lang['fg_order'] = 'Ordre';
$lang['sys_error_title'] = 'Erreur';
$lang['sys_vacation_active'] = 'Vous êtes en mode vacances !';
$lang['sys_vacation_until'] = 'Vous êtes en mode vacances jusqu\'au %s. Vous ne pourrez modifier vos options qu\'après cette date.';
$lang['sys_vacation_title'] = 'Mode vacances';
$lang['sys_page_generated'] = 'Page générée en %s secondes avec %d requêtes.';
$lang['ally_not_found'] = 'Cette alliance n\'existe pas !';
$lang['ally_info_title'] = 'Informations sur l\'alliance';
$lang['ally_no_description'] = 'Cette alliance n\'a pas de description.';
$lang['ally_apply_link'] = 'Cliquez ici pour écrire votre candidature';
$lang['ally_circular_recipients'] = 'Les membres suivants ont reçu le message :';
$lang['ally_choose_application_option'] = 'Allez dans « Candidatures » et choisissez une option dans le formulaire !';
$lang['ally_no_applications'] = 'Il ne reste plus aucune candidature.';
$lang['pwreset_done'] = 'Mot de passe mis à jour. Vous pouvez vous connecter.';
$lang['pwreset_title'] = 'Nouveau mot de passe';
$lang['pwreset_invalid'] = 'Code invalide ou expiré. Vérifiez aussi que les deux mots de passe correspondent.';
$lang['pwreset_mail'] = 'Saisissez ce code sur la page de récupération XNova. Il expire dans 30 minutes.';
$lang['pwreset_sent'] = 'Si le compte existe et peut recevoir des e-mails, un code lui a été envoyé.';
$lang['email_verify_failed'] = 'La vérification a échoué. Vérifiez le code et l\'adresse de votre compte.';
$lang['email_verified'] = 'Votre adresse est vérifiée.';
$lang['email_verify_sent'] = 'Si votre adresse est valide et peut recevoir des e-mails, un code lui a été envoyé.';
$lang['email_verify_mail'] = 'Saisissez ce code dans XNova pour vérifier votre adresse. Il expire dans 30 minutes.';
$lang['email_verify_intro'] = 'Cette adresse peut être utilisée pour récupérer votre compte.';
$lang['email_verify_send_code'] = 'Envoyer un code de vérification';
$lang['email_code_received'] = 'Code reçu par e-mail';
$lang['email_back_to_options'] = 'Retour à mon compte';
$lang['colony_fleet_in_flight'] = 'Vous ne pouvez pas abandonner la colonie, il y a de la flotte en vol !';
$lang['ov_missiles_arrive'] = ' arrivent sur la planète ';
$lang['ov_missile_attack'] = 'Attaque de missiles (%d) de %s';
$lang['missile_attack_report'] = 'Attaque de %d missile(s) sur %s. Interceptés : %d. Unités de défense détruites : %d.';
$lang['adm_player_name'] = 'Nom du joueur';
$lang['adm_unban_done'] = 'Le joueur %s a bien été débanni !';
$lang['cr_attacker_lost'] = 'Le contact avec la flotte attaquante a été perdu.<br>(En d\'autres termes, elle a été abattue au premier tour.)';
$lang['declare_ip_done'] = 'Merci, votre demande a été prise en compte. Les autres joueurs concernés doivent également suivre cette procédure.';
$lang['declare_ip_invalid'] = 'Votre demande n\'est pas correctement formulée.';
$lang['declare_ip_title'] = 'Déclaration d\'IP partagée';
$lang['adm_declare_list_title'] = 'Joueurs ayant déclaré une IP partagée';
$lang['adm_single_moon'] = 'Il n\'y a qu\'une seule lune';
$lang['adm_single_planet'] = 'Il n\'y a qu\'une seule planète';
$lang['adm_moon_name'] = 'Nom de la lune';
$lang['banned_none'] = 'Il n\'y a pas de joueurs bannis';
$lang['buddy_text_too_long'] = 'Le texte ne doit pas dépasser 5000 caractères !';
$lang['shortcut_saved'] = 'Le raccourci a été enregistré !';
$lang['shortcut_edited'] = 'Le raccourci a été modifié !';
$lang['shortcut_title'] = 'Raccourcis';
$lang['shortcut_add'] = 'Ajouter';
$lang['shortcut_delete'] = 'Supprimer';
$lang['shortcut_save'] = 'Enregistrer';
$lang['shortcut_edit'] = 'Modifier';
$lang['shortcut_none'] = 'Pas de raccourcis';
$lang['sys_back'] = 'Retour';
$lang['fg_count'] = 'Nombre';
$lang['fg_departure'] = 'Départ';
$lang['fg_arrival_target'] = 'Arrivée (cible)';
$lang['fg_arrival_return'] = 'Arrivée (retour)';
$lang['fg_return_to'] = 'Retour à';
$lang['fg_max_slots'] = 'Nombre maximum de flottes atteint !';
$lang['fg_no_ships'] = 'Aucun vaisseau';
$lang['ann_title'] = 'Petites annonces';
$lang['ann_delivery'] = 'Infos de livraison';
$lang['ann_offered'] = 'Ressources à vendre';
$lang['ann_wanted'] = 'Ressources souhaitées';
$lang['ann_seller'] = 'Vendeur';
$lang['ann_galaxy'] = 'Galaxie';
$lang['ann_system'] = 'Système';
$lang['ann_action'] = 'Action';
$lang['ann_add'] = 'Ajouter une annonce';
$lang['ann_send'] = 'Envoyer';
$lang['ann_back'] = 'Retour aux annonces';
$lang['ann_invalid'] = 'Votre annonce est incorrecte. Elle n\'a pas été ajoutée.';
$lang['ann_saved'] = 'Votre annonce a bien été enregistrée !';
$lang['ann_delete'] = 'Supprimer';
$lang['gl_debris_tooltip_resources'] = 'Ressources';

// Created by Perberos. All rights reversed (C) 2006
// Complet by XNova Team. All rights reversed (C) 2008
$lang['banned_account_until'] = "Votre compte est suspendu jusqu'au %s.";

$lang['sys_update_pending'] = "Le jeu est en cours de mise à jour. Revenez dans quelques minutes.";
$lang['sys_update_pending_admin'] = "La base de données doit être mise à jour pour cette version du jeu. Appliquez la mise à jour dans <a href=\"index.php?page=admin/migrations\">Administration → Migrations de la base</a> ou lancez <code>php install/cli.php</code>.";

$lang['sys_too_many_requests'] = "Trop de tentatives. Patientez quelques minutes avant de réessayer.";
$lang['sys_too_many_requests_title'] = "Trop de tentatives";

$lang['sale_badge'] = "Soldes -%d %%";
?>