<div class="xn-stock">
<br>
<div class="xn-stock-hero">
	<div class="xn-stock-strip">{{stock_board}}</div>
	<div class="xn-stock-title">
		<h1>{{stock_name}}</h1>
		<p>{{stock_tagline}}</p>
	</div>
	<div class="xn-stock-board">
		<div><span class="xn-stock-label">{{stock_rate_today}}</span><span class="xn-stock-rate">{{rate}} %</span><span class="xn-stock-hint">{{stock_rate_hint}}</span></div>
		<div><span class="xn-stock-label">{{stock_next_close}}</span><span class="xn-stock-value">{{next_close}}</span>{{#if next_close_in}}<span class="xn-stock-hint">{{stock_in}} {{next_close_in}}</span>{{/if}}</div>
		<div><span class="xn-stock-label">{{stock_accounts_used}}</span><span class="xn-stock-value">{{accounts_used}} / {{accounts_max}}</span><span class="xn-stock-meter"><span style="width: {{accounts_percent}}%"></span></span></div>
	</div>
</div>
<table width="660" class="xn-stock-table">
{{#if result}}<tr><th><span class="{{#if result_ok}}xn-stock-ok{{/if}}{{^result_ok}}xn-stock-error{{/result_ok}}">{{result}}</span></th></tr>{{/if}}
{{^enabled}}<tr><th><span class="xn-stock-error">{{stock_suspended}}</span></th></tr>{{/enabled}}
<tr><th class="xn-stock-story"><p>{{{stock_story}}}</p></th></tr>
</table>

{{#if enabled}}
<br>
<form action="index.php?page=stock_exchange" method="post">
<input type="hidden" name="action" value="deposit">
<table width="660" class="xn-stock-table">
<tr><td class="c" colspan="3">{{{buy_title}}}</td></tr>
{{#if is_moon}}<tr><th colspan="3">{{stock_moon_refused}}</th></tr>{{/if}}
{{#if limit_reached}}<tr><th colspan="3">{{stock_limit_reached}}</th></tr>{{/if}}
{{#if can_deposit}}
<tr><td class="c">{{stock_resource}}</td><td class="c">{{stock_available}}</td><td class="c">{{stock_quantity}}</td></tr>
{{#each available}}
<tr>
	<th class="xn-stock-res"><img src="{{icon}}" alt="" width="42" height="22">{{label}}</th>
	<th>{{amount}}</th>
	<th><input type="text" name="{{key}}" id="stock-{{key}}" size="14" inputmode="numeric" placeholder="0"> <button type="button" class="xn-link" data-stock-fill="stock-{{key}}" data-stock-max="{{max}}">{{../stock_all}}</button></th>
</tr>
{{/each}}
{{#if opens_account}}<tr><th colspan="3" class="xn-stock-hint">{{stock_opens_account}}</th></tr>{{/if}}
<tr><th colspan="3"><input type="submit" class="xn-stock-buy" value="{{stock_buy}}"></th></tr>
{{/if}}
</table>
</form>
{{/if}}

<br>
{{#each accounts}}
<form id="stock-sell-{{planet_id}}" action="index.php?page=stock_exchange" method="post">
<input type="hidden" name="action" value="withdraw">
<input type="hidden" name="planet" value="{{planet_id}}">
</form>
{{/each}}
<table width="660" class="xn-stock-table">
<tr><td class="c" colspan="6">{{stock_portfolio}}</td></tr>
{{^has_accounts}}<tr><th colspan="6">{{stock_no_account}}</th></tr>{{/has_accounts}}
{{#each accounts}}
<tr><td class="c xn-stock-account" colspan="6">{{name}} [{{coordinates}}]{{#if is_current}} &mdash; <i>{{../stock_current}}</i>{{/if}}</td></tr>
<tr>
	<td class="c">{{../stock_resource}}</td><td class="c">{{../stock_invested}}</td><td class="c">{{../stock_pending}}</td>
	<td class="c">{{../stock_projected}}</td><td class="c">{{../stock_earned}}</td><td class="c">{{../stock_sell}}</td>
</tr>
{{#each resources}}
<tr>
	<th class="xn-stock-res"><img src="{{icon}}" alt="" width="42" height="22">{{label}}</th>
	<th>{{invested}}</th>
	<th>{{#if has_pending}}<span class="xn-stock-pending">{{pending}}</span>{{/if}}{{^has_pending}}0{{/has_pending}}</th>
	<th class="xn-stock-ok">+{{projected}}</th>
	<th>{{earned}}</th>
	<th><input type="text" name="{{key}}" form="stock-sell-{{../planet_id}}" size="12" inputmode="numeric" placeholder="0"></th>
</tr>
{{/each}}
{{#if pending_hint}}<tr><th colspan="6" class="xn-stock-hint">{{pending_hint}}</th></tr>{{/if}}
<tr><th colspan="6"><input type="submit" form="stock-sell-{{planet_id}}" value="{{../stock_sell}}"> <input type="submit" form="stock-sell-{{planet_id}}" name="all" value="{{../stock_sell_all}}"></th></tr>
{{/each}}
{{#if has_accounts}}
<tr><td class="c" colspan="6">{{stock_totals}}</td></tr>
<tr><td class="c">{{stock_resource}}</td><td class="c" colspan="2">{{stock_holdings}}</td><td class="c">{{stock_projected}}</td><td class="c" colspan="2">{{stock_earned}}</td></tr>
{{#each totals}}
<tr><th class="xn-stock-res"><img src="{{icon}}" alt="" width="42" height="22">{{label}}</th><th colspan="2">{{invested}}</th><th class="xn-stock-ok">+{{projected}}</th><th colspan="2">{{earned}}</th></tr>
{{/each}}
{{/if}}
</table>

<br>
<table width="660" class="xn-stock-table">
<tr><td class="c">{{stock_rules_title}}</td></tr>
<tr><th class="xn-stock-rules"><ul>
	<li>{{{rule_index}}}</li>
	<li>{{stock_rule_payout}}</li>
	<li>{{{stock_rule_pending}}}</li>
	<li>{{stock_rule_withdraw}}</li>
	<li>{{rule_accounts}}</li>
	<li>{{stock_rule_abandon}}</li>
</ul></th></tr>
</table>
</div>
<script nonce="{{csp_nonce}}">
document.querySelectorAll('[data-stock-fill]').forEach(function (button) {
	button.addEventListener('click', function () {
		document.getElementById(button.dataset.stockFill).value = button.dataset.stockMax;
	});
});
</script>
