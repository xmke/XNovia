<?php

// Player market (Game\Market\Market).

$lang['mkt_title'] = 'Galactic market';
$lang['mkt_story'] = 'The merchant only deals with the Imperial treasury; on the galactic market, commanders trade between themselves. The goods offered are held in escrow by the Stellar Lanes Company from the publication; once an offer is accepted, the Company carries each side\'s goods by convoy, through open space.';
$lang['mkt_rules'] = 'At least %s units per side, %s open offers per commander. The value offered must stay between %s %% and %s %% of the value asked, at the merchant\'s rates (1 crystal = 2 metal, 1 deuterium = 4 metal).';
$lang['mkt_publish_title'] = 'Publish an offer from';
$lang['mkt_resource'] = 'Resource';
$lang['mkt_amount'] = 'Amount';
$lang['mkt_i_offer'] = 'I offer';
$lang['mkt_i_want'] = 'I want';
$lang['mkt_publish'] = 'Publish (the goods offered leave the planet)';
$lang['mkt_offers'] = 'Offers';
$lang['mkt_all'] = 'all';
$lang['mkt_seller'] = 'Seller';
$lang['mkt_offered'] = 'Offered';
$lang['mkt_asked'] = 'Asked';
$lang['mkt_rate'] = 'Price per unit';
$lang['mkt_from'] = 'From';
$lang['mkt_no_offer'] = 'No offer for now.';
$lang['mkt_own'] = 'Your offers';
$lang['mkt_no_own'] = 'You have not published any offer.';
$lang['mkt_cancel'] = 'Cancel';
$lang['mkt_status_open'] = 'open';
$lang['mkt_status_accepted'] = 'accepted';
$lang['mkt_status_cancelled'] = 'cancelled';

$lang['mkt_result_published'] = 'Offer published: the goods are in escrow.';
$lang['mkt_result_cancelled'] = 'Offer cancelled: the goods are back on the planet.';
$lang['mkt_result_resource'] = 'Choose two different resources.';
$lang['mkt_result_amount'] = 'Invalid amount.';
$lang['mkt_result_ratio'] = 'The value offered is too far from the value asked (see the rules above).';
$lang['mkt_result_max'] = 'You already have the maximum number of open offers.';
$lang['mkt_result_funds'] = 'Not enough resources on the planet.';
$lang['mkt_result_offer'] = 'This offer is no longer available.';

$lang['mkt_shipping'] = 'Shipping';
$lang['mkt_accept'] = 'Accept';
$lang['mkt_accept_hint'] = 'Accepting pays the price and the shipping of both convoys (deuterium) from the current planet; the goods arrive by convoy.';
$lang['mkt_convoys'] = 'Your convoys in flight';
$lang['mkt_no_convoy'] = 'No convoy in flight.';
$lang['mkt_cargo'] = 'Cargo';
$lang['mkt_cargos'] = 'large cargos';
$lang['mkt_route'] = 'Route';
$lang['mkt_sender'] = 'Sender';
$lang['mkt_recipient'] = 'Recipient';
$lang['mkt_arrival'] = 'Arrival';
$lang['mkt_incoming'] = 'incoming';
$lang['mkt_outgoing'] = 'outgoing';
$lang['mkt_result_accepted'] = 'Offer accepted: both convoys are on their way.';
$lang['mkt_result_own'] = 'You cannot accept your own offer.';
$lang['mkt_company'] = 'Stellar Lanes Company';
$lang['mkt_delivered_subject'] = 'Market convoy delivered';
$lang['mkt_delivered_message'] = 'Commander, a market convoy has unloaded %s on your planet [%s].';
$lang['mkt_shipped_message'] = 'Commander, your convoy has delivered %s to the buyer at [%s]: the trade is complete.';
$lang['mkt_convoy_short'] = '<br>Intercepted on the way, the convoy lost %s units.';

$lang['mkt_transit'] = 'Convoys of other commanders in flight';
$lang['mkt_intercept_story'] = 'Convoys fly through open space. A fleet that reaches the destination of a convoy before it can lie in wait and fall on it when it arrives: the cargo of the destroyed cargos spills into space, your holds take what they can carry, the rest is lost.';
$lang['mkt_intercept_form'] = 'Lie in wait for a convoy from';
$lang['mkt_target'] = 'Convoy';
$lang['mkt_speed'] = 'Speed';
$lang['mkt_intercept'] = 'Send the fleet';
$lang['mkt_intercept_hint'] = 'The fleet flies to the destination of the convoy, waits for it, fights it on its arrival and comes back with its loot. It must arrive before the convoy.';
$lang['mkt_intercept_title'] = 'Interception of a market convoy at [%s] (%s)';
$lang['mkt_intercept_result'] = '<br>Cargo spilled into space: %s, taken by your fleet: %s %s.<br>';
$lang['mkt_intercept_subject'] = 'Convoy intercepted';
$lang['mkt_result_intercepting'] = 'Your fleet is on its way to lie in wait for the convoy.';
$lang['mkt_result_convoy'] = 'This convoy is no longer in flight.';
$lang['mkt_result_ships'] = 'Choose ships available on the planet.';
$lang['mkt_result_speed'] = 'Invalid speed.';
$lang['mkt_result_late'] = 'Your fleet would arrive after the convoy: choose faster ships or a convoy arriving later.';
$lang['mkt_result_launch'] = 'The fleet could not leave (fleet slots, vacation mode or deuterium).';
$lang['mkt_destroyed_subject'] = 'Market convoy lost';
$lang['mkt_destroyed_message'] = 'Commander, the market convoy bound for [%s] was intercepted and lost all its cargo. The Company declines any liability for the dangers of open space.';
$lang['mkt_disabled'] = 'The galactic market is closed in this universe: you can still cancel your open offers, the convoys in flight will be delivered.';
$lang['mkt_result_closed'] = 'This action is closed in this universe.';
