<br>
<table width="660">
<tr><td class="c">{{mkt_title}}</td></tr>
{{#if result}}<tr><th><span class="{{#if result_ok}}xn-stock-ok{{/if}}{{^result_ok}}xn-stock-error{{/result_ok}}">{{result}}</span></th></tr>{{/if}}
<tr><th style="text-align: left"><p>{{mkt_story}}</p><p>{{rules}}</p></th></tr>
</table>
{{^enabled}}<br><table width="660"><tr><th><span class="xn-stock-error">{{mkt_disabled}}</span></th></tr></table>{{/enabled}}
{{#if enabled}}
<br>
<form action="index.php?page=market" method="post">
<input type="hidden" name="action" value="publish">
<table width="660">
<tr><td class="c" colspan="3">{{mkt_publish_title}} {{{planet}}}</td></tr>
<tr><td class="c"></td><td class="c">{{mkt_resource}}</td><td class="c">{{mkt_amount}}</td></tr>
<tr>
	<th>{{mkt_i_offer}}</th>
	<th><select name="offer_resource">{{#each resources}}<option value="{{key}}">{{label}} ({{stock}})</option>{{/each}}</select></th>
	<th><input type="text" name="offer_amount" size="14" inputmode="numeric" placeholder="0"></th>
</tr>
<tr>
	<th>{{mkt_i_want}}</th>
	<th><select name="want_resource">{{#each resources}}<option value="{{key}}">{{label}}</option>{{/each}}</select></th>
	<th><input type="text" name="want_amount" size="14" inputmode="numeric" placeholder="0"></th>
</tr>
<tr><th colspan="3"><input type="submit" value="{{mkt_publish}}"></th></tr>
</table>
</form>
{{/if}}
<br>
<table width="660">
<tr><td class="c" colspan="8">{{mkt_offers}} &mdash; {{#each resources}}<a href="index.php?page=market&amp;resource={{key}}">{{#if selected}}<b>{{/if}}{{label}}{{#if selected}}</b>{{/if}}</a> {{/each}}<a href="index.php?page=market">{{mkt_all}}</a></td></tr>
<tr><td class="c">{{mkt_seller}}</td><td class="c">{{mkt_offered}}</td><td class="c">{{mkt_asked}}</td><td class="c">{{mkt_rate}}</td><td class="c">{{mkt_from}}</td><td class="c"></td><td class="c">{{mkt_shipping}}</td><td class="c"></td></tr>
{{^has_offers}}<tr><th colspan="8">{{mkt_no_offer}}</th></tr>{{/has_offers}}
{{#each offers}}
<tr><th>{{seller}}</th><th>{{offer}}</th><th>{{want}}</th><th>{{rate}}</th><th>[{{coordinates}}]</th><th>{{date}}</th><th>{{shipping}}</th>
<th>{{#if ../enabled}}<form action="index.php?page=market" method="post"><input type="hidden" name="action" value="accept"><input type="hidden" name="offer" value="{{id}}"><input type="submit" value="{{../mkt_accept}}"></form>{{/if}}</th></tr>
{{/each}}
<tr><th colspan="8"><small>{{mkt_accept_hint}}</small></th></tr>
</table>
<br>
<table width="660">
<tr><td class="c" colspan="6">{{mkt_own}}</td></tr>
{{^has_own}}<tr><th colspan="6">{{mkt_no_own}}</th></tr>{{/has_own}}
{{#each own}}
<tr><th>{{offer}}</th><th>{{want}}</th><th>[{{coordinates}}]</th><th>{{date}}</th><th>{{status}}</th>
<th>{{#if is_open}}<form action="index.php?page=market" method="post"><input type="hidden" name="action" value="cancel"><input type="hidden" name="offer" value="{{id}}"><input type="submit" value="{{../mkt_cancel}}"></form>{{/if}}</th></tr>
{{/each}}
</table>
<br>
<table width="660">
<tr><td class="c" colspan="6">{{mkt_convoys}}</td></tr>
<tr><td class="c">{{mkt_cargo}}</td><td class="c">{{mkt_route}}</td><td class="c">{{mkt_sender}}</td><td class="c">{{mkt_recipient}}</td><td class="c">{{mkt_arrival}}</td><td class="c"></td></tr>
{{^has_convoys}}<tr><th colspan="6">{{mkt_no_convoy}}</th></tr>{{/has_convoys}}
{{#each convoys}}
<tr><th>{{cargo}} ({{ships}} {{../mkt_cargos}})</th><th>[{{from}}] &rarr; [{{to}}]</th><th>{{sender}}</th><th>{{recipient}}</th><th>{{arrival}}<br>{{remaining}}</th><th>{{#if incoming}}{{../mkt_incoming}}{{/if}}{{^incoming}}{{../mkt_outgoing}}{{/incoming}}</th></tr>
{{/each}}
</table>
{{#if intercept_enabled}}
<br>
<table width="660">
<tr><td class="c" colspan="5">{{mkt_transit}}</td></tr>
<tr><th colspan="5" style="text-align: left">{{mkt_intercept_story}}</th></tr>
<tr><td class="c">{{mkt_cargo}}</td><td class="c">{{mkt_route}}</td><td class="c">{{mkt_sender}}</td><td class="c">{{mkt_recipient}}</td><td class="c">{{mkt_arrival}}</td></tr>
{{^has_targets}}<tr><th colspan="5">{{mkt_no_convoy}}</th></tr>{{/has_targets}}
{{#each targets}}
<tr><th>{{cargo}} ({{ships}} {{../mkt_cargos}})</th><th>[{{from}}] &rarr; [{{to}}]</th><th>{{sender}}</th><th>{{recipient}}</th><th>{{arrival}}<br>{{remaining}}</th></tr>
{{/each}}
</table>
{{/if}}
{{#if can_intercept}}
<br>
<form action="index.php?page=market" method="post">
<input type="hidden" name="action" value="intercept">
<table width="660">
<tr><td class="c" colspan="2">{{mkt_intercept_form}} {{{planet}}}</td></tr>
<tr><th>{{mkt_target}}</th><th><select name="convoy">{{#each targets}}<option value="{{id}}">{{cargo}} &rarr; [{{to}}], {{arrival}}</option>{{/each}}</select></th></tr>
{{#each ships}}<tr><th>{{name}} ({{count}})</th><th><input type="text" name="ship[{{id}}]" size="10" inputmode="numeric" placeholder="0"></th></tr>{{/each}}
<tr><th>{{mkt_speed}}</th><th><select name="speed">{{#each speeds}}<option value="{{value}}">{{percent}} %</option>{{/each}}</select></th></tr>
<tr><th colspan="2"><small>{{mkt_intercept_hint}}</small></th></tr>
<tr><th colspan="2"><input type="submit" value="{{mkt_intercept}}"></th></tr>
</table>
</form>
{{/if}}
