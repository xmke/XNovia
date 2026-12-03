<br>
<table width="660">
<tr><td class="c">{{cmd_title}}</td></tr>
{{#result}}<tr><th><span class="{{#result_ok}}xn-stock-ok{{/result_ok}}{{^result_ok}}xn-stock-error{{/result_ok}}">{{result}}</span></th></tr>{{/result}}
<tr><th style="text-align: left"><p>{{cmd_story}}</p><p>{{rules}}</p></th></tr>
</table>
{{^enabled}}<br><table width="660"><tr><th><span class="xn-stock-error">{{cmd_disabled}}</span></th></tr></table>{{/enabled}}
{{#enabled}}
<br>
<form action="index.php?page=commanders" method="post">
<input type="hidden" name="action" value="recruit">
<table width="660">
<tr><td class="c" colspan="2">{{cmd_recruit_title}} ({{alive}} / {{max}})</td></tr>
{{#can_recruit}}
<tr><th>{{cmd_cost}}</th><th>{{cost_metal}} {{Metal}}, {{cost_crystal}} {{Crystal}}, {{cost_deuterium}} {{Deuterium}}</th></tr>
<tr><th colspan="2"><input type="submit" value="{{cmd_recruit}}"></th></tr>
{{/can_recruit}}
{{^can_recruit}}<tr><th colspan="2">{{cmd_max_reached}}</th></tr>{{/can_recruit}}
</table>
</form>
{{/enabled}}
<br>
<table width="660">
<tr><td class="c" colspan="5">{{cmd_list}}</td></tr>
{{^has_commanders}}<tr><th colspan="5">{{cmd_none_yet}}</th></tr>{{/has_commanders}}
{{#commanders}}
<tr><td class="c" colspan="5">{{name}} &mdash; {{cmd_level}} {{level}} &mdash; {{status}}</td></tr>
<tr>
	<th>{{cmd_xp}}: {{xp}} / {{next}}<br><span class="xn-stock-meter"><span style="width: {{progress}}%"></span></span></th>
	{{#skills}}
	<th>{{label}}: {{points}} / {{max}} (+{{bonus}} %)
	{{#can_train}}<form action="index.php?page=commanders" method="post" style="display: inline"><input type="hidden" name="action" value="train"><input type="hidden" name="commander" value="{{id}}"><input type="hidden" name="skill" value="{{key}}"><input type="submit" value="+"></form>{{/can_train}}
	</th>
	{{/skills}}
	<th>{{cmd_battles}}: {{battles}}<br>{{cmd_free_points}}: {{free}}
	{{#is_idle}}<form action="index.php?page=commanders" method="post"><input type="hidden" name="action" value="dismiss"><input type="hidden" name="commander" value="{{id}}"><input type="submit" value="{{cmd_dismiss}}"></form>{{/is_idle}}
	</th>
</tr>
{{#ransom}}
<tr><th colspan="5"><form action="index.php?page=commanders" method="post"><input type="hidden" name="action" value="ransom"><input type="hidden" name="commander" value="{{id}}">{{cmd_ransom}}: {{ransom}} <input type="submit" value="{{cmd_pay_ransom}}"></form></th></tr>
{{/ransom}}
{{/commanders}}
</table>
{{#has_prisoners}}
<br>
<table width="660">
<tr><td class="c" colspan="4">{{cmd_prisoners}}</td></tr>
<tr><td class="c">{{cmd_commander}}</td><td class="c">{{cmd_owner}}</td><td class="c">{{cmd_ransom}}</td><td class="c">{{cmd_release}}</td></tr>
{{#prisoners}}
<tr><th>{{name}} ({{cmd_level}} {{level}})</th><th>{{owner}}</th><th>{{ransom}}</th><th>{{release}}</th></tr>
{{/prisoners}}
<tr><th colspan="4"><small>{{cmd_prisoners_hint}}</small></th></tr>
</table>
{{/has_prisoners}}
