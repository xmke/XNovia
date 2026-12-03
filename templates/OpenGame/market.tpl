<br>
<table width="660">
<tr><td class="c">{{mkt_title}}</td></tr>
{{#result}}<tr><th><span class="{{#result_ok}}xn-stock-ok{{/result_ok}}{{^result_ok}}xn-stock-error{{/result_ok}}">{{result}}</span></th></tr>{{/result}}
<tr><th style="text-align: left"><p>{{mkt_story}}</p><p>{{rules}}</p></th></tr>
</table>
{{^enabled}}<br><table width="660"><tr><th><span class="xn-stock-error">{{mkt_disabled}}</span></th></tr></table>{{/enabled}}
{{#enabled}}
<br>
<form action="index.php?page=market" method="post">
<input type="hidden" name="action" value="publish">
<table width="660">
<tr><td class="c" colspan="3">{{mkt_publish_title}} {{{planet}}}</td></tr>
<tr><td class="c"></td><td class="c">{{mkt_resource}}</td><td class="c">{{mkt_amount}}</td></tr>
<tr>
	<th>{{mkt_i_offer}}</th>
	<th><select name="offer_resource">{{#resources}}<option value="{{key}}">{{label}} ({{stock}})</option>{{/resources}}</select></th>
	<th><input type="text" name="offer_amount" size="14" inputmode="numeric" placeholder="0"></th>
</tr>
<tr>
	<th>{{mkt_i_want}}</th>
	<th><select name="want_resource">{{#resources}}<option value="{{key}}">{{label}}</option>{{/resources}}</select></th>
	<th><input type="text" name="want_amount" size="14" inputmode="numeric" placeholder="0"></th>
</tr>
<tr><th colspan="3"><input type="submit" value="{{mkt_publish}}"></th></tr>
</table>
</form>
{{/enabled}}
<br>
<table width="660">
<tr><td class="c" colspan="8">{{mkt_offers}} &mdash; {{#resources}}<a href="index.php?page=market&amp;resource={{key}}">{{#selected}}<b>{{/selected}}{{label}}{{#selected}}</b>{{/selected}}</a> {{/resources}}<a href="index.php?page=market">{{mkt_all}}</a></td></tr>
<tr><td class="c">{{mkt_seller}}</td><td class="c">{{mkt_offered}}</td><td class="c">{{mkt_asked}}</td><td class="c">{{mkt_rate}}</td><td class="c">{{mkt_from}}</td><td class="c"></td><td class="c">{{mkt_shipping}}</td><td class="c"></td></tr>
{{^has_offers}}<tr><th colspan="8">{{mkt_no_offer}}</th></tr>{{/has_offers}}
{{#offers}}
<tr><th>{{seller}}</th><th>{{offer}}</th><th>{{want}}</th><th>{{rate}}</th><th>[{{coordinates}}]</th><th>{{date}}</th><th>{{shipping}}</th>
<th>{{#enabled}}<form action="index.php?page=market" method="post"><input type="hidden" name="action" value="accept"><input type="hidden" name="offer" value="{{id}}"><input type="submit" value="{{mkt_accept}}"></form>{{/enabled}}</th></tr>
{{/offers}}
<tr><th colspan="8"><small>{{mkt_accept_hint}}</small></th></tr>
</table>
<br>
<table width="660">
<tr><td class="c" colspan="6">{{mkt_own}}</td></tr>
{{^has_own}}<tr><th colspan="6">{{mkt_no_own}}</th></tr>{{/has_own}}
{{#own}}
<tr><th>{{offer}}</th><th>{{want}}</th><th>[{{coordinates}}]</th><th>{{date}}</th><th>{{status}}</th>
<th>{{#is_open}}<form action="index.php?page=market" method="post"><input type="hidden" name="action" value="cancel"><input type="hidden" name="offer" value="{{id}}"><input type="submit" value="{{mkt_cancel}}"></form>{{/is_open}}</th></tr>
{{/own}}
</table>
<br>
<table width="660">
<tr><td class="c" colspan="6">{{mkt_convoys}}</td></tr>
<tr><td class="c">{{mkt_cargo}}</td><td class="c">{{mkt_route}}</td><td class="c">{{mkt_sender}}</td><td class="c">{{mkt_recipient}}</td><td class="c">{{mkt_arrival}}</td><td class="c"></td></tr>
{{^has_convoys}}<tr><th colspan="6">{{mkt_no_convoy}}</th></tr>{{/has_convoys}}
{{#convoys}}
<tr><th>{{cargo}} ({{ships}} {{mkt_cargos}})</th><th>[{{from}}] &rarr; [{{to}}]</th><th>{{sender}}</th><th>{{recipient}}</th><th>{{arrival}}<br>{{remaining}}</th><th>{{#incoming}}{{mkt_incoming}}{{/incoming}}{{^incoming}}{{mkt_outgoing}}{{/incoming}}</th></tr>
{{/convoys}}
</table>
{{#intercept_enabled}}
<br>
<table width="660">
<tr><td class="c" colspan="5">{{mkt_transit}}</td></tr>
<tr><th colspan="5" style="text-align: left">{{mkt_intercept_story}}</th></tr>
<tr><td class="c">{{mkt_cargo}}</td><td class="c">{{mkt_route}}</td><td class="c">{{mkt_sender}}</td><td class="c">{{mkt_recipient}}</td><td class="c">{{mkt_arrival}}</td></tr>
{{^has_targets}}<tr><th colspan="5">{{mkt_no_convoy}}</th></tr>{{/has_targets}}
{{#targets}}
<tr><th>{{cargo}} ({{ships}} {{mkt_cargos}})</th><th>[{{from}}] &rarr; [{{to}}]</th><th>{{sender}}</th><th>{{recipient}}</th><th>{{arrival}}<br>{{remaining}}</th></tr>
{{/targets}}
</table>
{{/intercept_enabled}}
{{#can_intercept}}
<br>
<form action="index.php?page=market" method="post">
<input type="hidden" name="action" value="intercept">
<table width="660">
<tr><td class="c" colspan="2">{{mkt_intercept_form}} {{{planet}}}</td></tr>
<tr><th>{{mkt_target}}</th><th><select name="convoy">{{#targets}}<option value="{{id}}">{{cargo}} &rarr; [{{to}}], {{arrival}}</option>{{/targets}}</select></th></tr>
{{#ships}}<tr><th>{{name}} ({{count}})</th><th><input type="text" name="ship[{{id}}]" size="10" inputmode="numeric" placeholder="0"></th></tr>{{/ships}}
<tr><th>{{mkt_speed}}</th><th><select name="speed">{{#speeds}}<option value="{{value}}">{{percent}} %</option>{{/speeds}}</select></th></tr>
<tr><th colspan="2"><small>{{mkt_intercept_hint}}</small></th></tr>
<tr><th colspan="2"><input type="submit" value="{{mkt_intercept}}"></th></tr>
</table>
</form>
{{/can_intercept}}
