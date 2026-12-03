<br>
<table width="660">
<tr><td class="c">{{cmd_title}}</td></tr>
{{#result}}<tr><th><span class="{{#result_ok}}xn-stock-ok{{/result_ok}}{{^result_ok}}xn-stock-error{{/result_ok}}">{{result}}</span></th></tr>{{/result}}
<tr><th style="text-align: left"><p>{{cmd_story}}</p><p>{{rules}}</p></th></tr>
</table>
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
{{/commanders}}
</table>
