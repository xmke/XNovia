<?php

// Marché entre joueurs (Game\Market\Market).

$lang['mkt_title'] = 'Marché galactique';
$lang['mkt_story'] = 'Le marchand ne traite qu\'avec le Trésor impérial ; sur le marché galactique, les commandants échangent entre eux. Les marchandises proposées sont gardées en dépôt par la Compagnie des Routes Stellaires dès la publication ; une fois l\'offre acceptée, la Compagnie achemine les marchandises de chaque partie par convoi, en plein espace.';
$lang['mkt_rules'] = 'Au moins %s unités de chaque côté, %s offres ouvertes par commandant. La valeur proposée doit rester entre %s %% et %s %% de la valeur demandée, aux cours du marchand (1 cristal = 2 métal, 1 deutérium = 4 métal).';
$lang['mkt_publish_title'] = 'Publier une offre depuis';
$lang['mkt_resource'] = 'Ressource';
$lang['mkt_amount'] = 'Quantité';
$lang['mkt_i_offer'] = 'Je propose';
$lang['mkt_i_want'] = 'Je demande';
$lang['mkt_publish'] = 'Publier (les marchandises proposées quittent la planète)';
$lang['mkt_offers'] = 'Offres';
$lang['mkt_all'] = 'toutes';
$lang['mkt_seller'] = 'Vendeur';
$lang['mkt_offered'] = 'Proposé';
$lang['mkt_asked'] = 'Demandé';
$lang['mkt_rate'] = 'Prix unitaire';
$lang['mkt_from'] = 'Depuis';
$lang['mkt_no_offer'] = 'Aucune offre pour le moment.';
$lang['mkt_own'] = 'Vos offres';
$lang['mkt_no_own'] = 'Vous n\'avez publié aucune offre.';
$lang['mkt_cancel'] = 'Annuler';
$lang['mkt_status_open'] = 'ouverte';
$lang['mkt_status_accepted'] = 'acceptée';
$lang['mkt_status_cancelled'] = 'annulée';

$lang['mkt_result_published'] = 'Offre publiée : les marchandises sont en dépôt.';
$lang['mkt_result_cancelled'] = 'Offre annulée : les marchandises sont revenues sur la planète.';
$lang['mkt_result_resource'] = 'Choisissez deux ressources différentes.';
$lang['mkt_result_amount'] = 'Quantité invalide.';
$lang['mkt_result_ratio'] = 'La valeur proposée est trop éloignée de la valeur demandée (voir les règles ci-dessus).';
$lang['mkt_result_max'] = 'Vous avez déjà le nombre maximum d\'offres ouvertes.';
$lang['mkt_result_funds'] = 'Ressources insuffisantes sur la planète.';
$lang['mkt_result_offer'] = 'Cette offre n\'est plus disponible.';

$lang['mkt_shipping'] = 'Frais de port';
$lang['mkt_accept'] = 'Accepter';
$lang['mkt_accept_hint'] = 'Accepter paie le prix et les frais de port des deux convois (deutérium) depuis la planète actuelle ; les marchandises arrivent par convoi.';
$lang['mkt_convoys'] = 'Vos convois en vol';
$lang['mkt_no_convoy'] = 'Aucun convoi en vol.';
$lang['mkt_cargo'] = 'Cargaison';
$lang['mkt_cargos'] = 'grands transporteurs';
$lang['mkt_route'] = 'Trajet';
$lang['mkt_sender'] = 'Expéditeur';
$lang['mkt_recipient'] = 'Destinataire';
$lang['mkt_arrival'] = 'Arrivée';
$lang['mkt_incoming'] = 'entrant';
$lang['mkt_outgoing'] = 'sortant';
$lang['mkt_result_accepted'] = 'Offre acceptée : les deux convois sont en route.';
$lang['mkt_result_own'] = 'Vous ne pouvez pas accepter votre propre offre.';
$lang['mkt_company'] = 'Compagnie des Routes Stellaires';
$lang['mkt_delivered_subject'] = 'Convoi du marché livré';
$lang['mkt_delivered_message'] = 'Commandant, un convoi du marché a déchargé %s sur votre planète [%s].';
$lang['mkt_shipped_message'] = 'Commandant, votre convoi a livré %s à l\'acheteur en [%s] : l\'échange est conclu.';
$lang['mkt_convoy_short'] = '<br>Intercepté en chemin, le convoi a perdu %s unités.';

$lang['mkt_transit'] = 'Convois des autres commandants en vol';
$lang['mkt_intercept_story'] = 'Les convois traversent l\'espace libre. Une flotte qui atteint la destination d\'un convoi avant lui peut s\'y embusquer et tomber dessus à son arrivée : la cargaison des transporteurs détruits se répand dans l\'espace, vos soutes en prennent ce qu\'elles peuvent, le reste est perdu.';
$lang['mkt_intercept_form'] = 'Tendre une embuscade à un convoi depuis';
$lang['mkt_target'] = 'Convoi';
$lang['mkt_speed'] = 'Vitesse';
$lang['mkt_intercept'] = 'Envoyer la flotte';
$lang['mkt_intercept_hint'] = 'La flotte vole jusqu\'à la destination du convoi, l\'attend, le combat à son arrivée et revient avec son butin. Elle doit arriver avant le convoi.';
$lang['mkt_intercept_title'] = 'Interception d\'un convoi du marché en [%s] (%s)';
$lang['mkt_intercept_result'] = '<br>Cargaison répandue dans l\'espace : %s, récupérée par votre flotte : %s %s.<br>';
$lang['mkt_intercept_subject'] = 'Convoi intercepté';
$lang['mkt_result_intercepting'] = 'Votre flotte part s\'embusquer sur la route du convoi.';
$lang['mkt_result_convoy'] = 'Ce convoi n\'est plus en vol.';
$lang['mkt_result_ships'] = 'Choisissez des vaisseaux présents sur la planète.';
$lang['mkt_result_speed'] = 'Vitesse invalide.';
$lang['mkt_result_late'] = 'Votre flotte arriverait après le convoi : choisissez des vaisseaux plus rapides ou un convoi qui arrive plus tard.';
$lang['mkt_result_launch'] = 'La flotte n\'a pas pu partir (emplacements de flotte, mode vacances ou deutérium).';
$lang['mkt_destroyed_subject'] = 'Convoi du marché perdu';
$lang['mkt_destroyed_message'] = 'Commandant, le convoi du marché à destination de [%s] a été intercepté et a perdu toute sa cargaison. La Compagnie décline toute responsabilité pour les dangers de l\'espace libre.';
$lang['mkt_disabled'] = 'Le marché galactique est fermé dans cet univers : vous pouvez encore annuler vos offres ouvertes, les convois en vol seront livrés.';
$lang['mkt_result_closed'] = 'Cette action est fermée dans cet univers.';
