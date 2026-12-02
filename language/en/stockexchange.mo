<?php

// Stock exchange (Game\StockExchange): the Helion Stellar Exchange.

$lang['stock_name'] = 'Helion Stellar Exchange';
$lang['stock_decimal_point'] = '.';
$lang['stock_tagline'] = 'Fund the hyperspace lanes, collect the dividends of conquest.';
$lang['stock_story'] = 'Founded by the first mining guilds of the Rim, the Helion Stellar Exchange finances the hyperspace highways, orbital shipyards and young colonies of the whole universe. Each of your planets may open a <b>Planetary Savings Plan</b> (PSP) there and buy shares of the <b>Stellar Lanes Company</b> by delivering its metal, crystal and deuterium to the orbital trading post.';
$lang['stock_rules_title'] = 'Exchange regulations';
$lang['stock_rule_index'] = 'Every 24 hours the closing bell sets the <b>HXS index</b>: a dividend between %s %% and %s %% of the shares held.';
$lang['stock_rule_payout'] = 'At each close, the dividends are delivered to the storage of the account\'s planet and a statement reaches you through the subspace network.';
$lang['stock_rule_pending'] = 'Shares bought after a close are <b>settling</b>: they earn from the next close.';
$lang['stock_rule_withdraw'] = 'You may sell your shares at any time, free of charge: the cargo returns to the account\'s planet. An emptied account is closed.';
$lang['stock_rule_accounts'] = 'The Exchange Council allows %s PSP per commander.';
$lang['stock_rule_abandon'] = 'A colony holding a PSP cannot be abandoned: sell its shares first.';

$lang['stock_board'] = 'Quotation board';
$lang['stock_rate_today'] = 'HXS index of the session';
$lang['stock_rate_hint'] = 'paid at the next close';
$lang['stock_next_close'] = 'Next close';
$lang['stock_in'] = 'in';
$lang['stock_accounts_used'] = 'Open PSPs';
$lang['stock_suspended'] = 'Trading is suspended by the Exchange Council: no dividend is paid and buying is closed, but you may sell your shares.';

$lang['stock_buy_title'] = 'Buy shares from %s [%s]';
$lang['stock_available'] = 'In storage';
$lang['stock_quantity'] = 'Amount to invest';
$lang['stock_all'] = 'all';
$lang['stock_buy'] = 'Buy shares';
$lang['stock_opens_account'] = 'This first purchase will open a PSP for this planet.';
$lang['stock_moon_refused'] = 'The orbital trading post only deals with planets: moons cannot open a PSP.';
$lang['stock_limit_reached'] = 'You already hold the maximum number of PSPs. Sell every share of an account to open one here.';

$lang['stock_portfolio'] = 'Your portfolio';
$lang['stock_no_account'] = 'No PSP open yet. Visit the orbital trading post of one of your planets to buy your first shares.';
$lang['stock_planet'] = 'Planet';
$lang['stock_resource'] = 'Resource';
$lang['stock_invested'] = 'Active shares';
$lang['stock_pending'] = 'Settling';
$lang['stock_pending_hint'] = 'Settling shares: they become active at the close of %s and pay their first dividend at the close of %s.';
$lang['stock_projected'] = 'Expected dividend';
$lang['stock_earned'] = 'Last dividend received';
$lang['stock_sell'] = 'Sell';
$lang['stock_sell_all'] = 'Sell everything';
$lang['stock_current'] = 'current planet';
$lang['stock_total'] = 'Total';
$lang['stock_totals'] = 'Portfolio totals';
$lang['stock_holdings'] = 'Shares held';

$lang['stock_result_deposited'] = 'Order filled: your shares are settling and will earn from the next close.';
$lang['stock_result_withdrawn'] = 'Shares sold: the cargo was delivered to the account\'s planet.';
$lang['stock_result_amount'] = 'Invalid amount: enter positive whole numbers.';
$lang['stock_result_funds'] = 'Not enough resources in the planet\'s storage.';
$lang['stock_result_max'] = 'The maximum number of PSPs is reached.';
$lang['stock_result_planet'] = 'This account or planet is not available.';
$lang['stock_result_balance'] = 'You do not hold that many shares on this account.';
$lang['stock_result_closed'] = 'Buying is closed: the Exchange is suspended.';
$lang['stock_disabled'] = 'There is no Stellar Exchange in this universe.';
$lang['stock_abandon_refused'] = 'This colony holds a Planetary Savings Plan: sell its shares at the Stellar Exchange first.';

$lang['stock_statement_subject'] = 'Dividend statement';
$lang['stock_statement_intro'] = 'Commander, the closing bell has rung on the Helion trading floor. HXS index applied: <b>%s</b>. The following dividends were delivered to the storage of your planets:<br>';
$lang['stock_statement_outro'] = '<br>Settling shares are now active. Index of the new session: <b>%s</b>.<br><i>Stellar Lanes Company &mdash; Helion Stellar Exchange</i>';
