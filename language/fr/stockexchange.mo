<?php

// Stock exchange (Game\StockExchange): the Hélion Stellar Exchange.

$lang['stock_name'] = 'Bourse stellaire d\'Hélion';
$lang['stock_decimal_point'] = ',';
$lang['stock_tagline'] = 'Financez les routes hyperspatiales, touchez les dividendes de la conquête.';
$lang['stock_story'] = 'Fondée par les premières guildes minières de la Bordure, la Bourse stellaire d\'Hélion finance les autoroutes hyperspatiales, les chantiers orbitaux et les colonies naissantes de tout l\'univers. Chacune de vos planètes peut y ouvrir un <b>Plan d\'Épargne Planétaire</b> (PEP) et acheter des parts de la <b>Compagnie des Routes Stellaires</b> en livrant son métal, son cristal et son deutérium au comptoir orbital.';
$lang['stock_rules_title'] = 'Règlement de la Bourse';
$lang['stock_rule_index'] = 'Toutes les 24 heures, la cloche de clôture fixe l\'<b>indice HXS</b> : un dividende compris entre %s %% et %s %% des parts détenues.';
$lang['stock_rule_payout'] = 'À chaque clôture, les dividendes sont livrés dans les entrepôts de la planète du compte et un relevé vous est transmis par le réseau subspatial.';
$lang['stock_rule_pending'] = 'Les parts achetées après une clôture sont <b>en cours de règlement</b> : elles rapportent à partir de la clôture suivante.';
$lang['stock_rule_withdraw'] = 'Vous pouvez revendre vos parts à tout moment, sans frais : la cargaison revient sur la planète du compte. Un compte vidé est clôturé.';
$lang['stock_rule_accounts'] = 'Le Conseil de la Bourse autorise %s PEP par commandant.';
$lang['stock_rule_abandon'] = 'Une colonie qui détient un PEP ne peut pas être abandonnée : revendez d\'abord ses parts.';

$lang['stock_board'] = 'Tableau des cotations';
$lang['stock_rate_today'] = 'Indice HXS de la séance';
$lang['stock_rate_hint'] = 'versé à la prochaine clôture';
$lang['stock_next_close'] = 'Prochaine clôture';
$lang['stock_in'] = 'dans';
$lang['stock_accounts_used'] = 'PEP ouverts';
$lang['stock_suspended'] = 'Les cotations sont suspendues par le Conseil de la Bourse : aucun dividende n\'est versé et les achats sont fermés, mais vous pouvez revendre vos parts.';

$lang['stock_buy_title'] = 'Acheter des parts depuis %s [%s]';
$lang['stock_available'] = 'En entrepôt';
$lang['stock_quantity'] = 'Quantité à investir';
$lang['stock_all'] = 'tout';
$lang['stock_buy'] = 'Acheter des parts';
$lang['stock_opens_account'] = 'Ce premier achat ouvrira un PEP pour cette planète.';
$lang['stock_moon_refused'] = 'Le comptoir orbital n\'accepte que les planètes : les lunes ne peuvent pas ouvrir de PEP.';
$lang['stock_limit_reached'] = 'Vous détenez déjà le nombre maximum de PEP. Revendez toutes les parts d\'un compte pour en ouvrir un ici.';

$lang['stock_portfolio'] = 'Votre portefeuille';
$lang['stock_no_account'] = 'Aucun PEP ouvert pour le moment. Rendez-vous au comptoir orbital de l\'une de vos planètes pour acheter vos premières parts.';
$lang['stock_planet'] = 'Planète';
$lang['stock_resource'] = 'Ressource';
$lang['stock_invested'] = 'Parts actives';
$lang['stock_pending'] = 'En règlement';
$lang['stock_pending_hint'] = 'Parts en cours de règlement : elles deviennent actives à la clôture du %s et versent leur premier dividende à celle du %s.';
$lang['stock_projected'] = 'Dividende prévu';
$lang['stock_earned'] = 'Dernier dividende perçu';
$lang['stock_sell'] = 'Revendre';
$lang['stock_sell_all'] = 'Tout revendre';
$lang['stock_current'] = 'planète actuelle';
$lang['stock_total'] = 'Total';
$lang['stock_totals'] = 'Totaux du portefeuille';
$lang['stock_holdings'] = 'Parts détenues';

$lang['stock_result_deposited'] = 'Ordre exécuté : vos parts sont en cours de règlement et rapporteront dès la clôture suivante.';
$lang['stock_result_withdrawn'] = 'Parts revendues : la cargaison a été livrée sur la planète du compte.';
$lang['stock_result_amount'] = 'Quantité invalide : indiquez des nombres entiers positifs.';
$lang['stock_result_funds'] = 'Ressources insuffisantes dans les entrepôts de la planète.';
$lang['stock_result_max'] = 'Le nombre maximum de PEP est atteint.';
$lang['stock_result_planet'] = 'Ce compte ou cette planète n\'est pas disponible.';
$lang['stock_result_balance'] = 'Vous ne détenez pas autant de parts sur ce compte.';
$lang['stock_result_closed'] = 'Les achats sont fermés : la Bourse est suspendue.';
$lang['stock_disabled'] = 'Il n\'y a pas de Bourse stellaire dans cet univers.';
$lang['stock_abandon_refused'] = 'Cette colonie détient un Plan d\'Épargne Planétaire : revendez d\'abord ses parts à la Bourse stellaire.';

$lang['stock_statement_subject'] = 'Relevé de dividendes';
$lang['stock_statement_intro'] = 'Commandant, la cloche de clôture a retenti sur le parquet d\'Hélion. Indice HXS appliqué : <b>%s</b>. Les dividendes suivants ont été livrés dans les entrepôts de vos planètes :<br>';
$lang['stock_statement_outro'] = '<br>Les parts en cours de règlement sont désormais actives. Indice de la nouvelle séance : <b>%s</b>.<br><i>Compagnie des Routes Stellaires &mdash; Bourse stellaire d\'Hélion</i>';
