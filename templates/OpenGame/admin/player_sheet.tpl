<div class="adm-stack">
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{username}} <span class="adm-muted">#{{id}} · {{role}}</span></h3>
		<span>
			{{#is_online}}<span class="adm-yes">{{gm_player_online}}</span>{{/is_online}}
			{{#vacation}}<span class="adm-warn">{{gm_player_vacation}}</span>{{/vacation}}
			{{#banned}}<span class="adm-bad">{{gm_player_banned}} {{banned_until}}</span>{{/banned}}
			{{#muted}}<span class="adm-warn">{{gm_player_muted}} {{muted_until}}</span>{{/muted}}
		</span>
	</div>
	<div class="adm-grid adm-grid-2">
		<dl class="adm-dl">
			<dt>{{gm_player_email}}</dt><dd>{{email}}{{^email}}<span class="adm-no">{{adm_ul_no_account}}</span>{{/email}}{{#verified}} <span class="adm-yes">✓</span>{{/verified}}</dd>
			<dt>{{gm_player_registered}}</dt><dd>{{registered}}</dd>
			<dt>{{gm_player_last_online}}</dt><dd>{{online}} <span class="adm-muted">({{online_ago}})</span></dd>
			<dt>{{gm_player_ip}}</dt><dd><a href="index.php?page=admin/panel&result=ip_search&ip={{ip}}">{{ip}}</a></dd>
			<dt>{{gm_player_agent}}</dt><dd class="adm-muted">{{agent}}</dd>
			<dt>{{gm_player_same_ip}}</dt><dd>{{{same_ip}}}{{^same_ip}}<span class="adm-no">-</span>{{/same_ip}}</dd>
		</dl>
		<dl class="adm-dl">
			<dt>{{gm_player_alliance}}</dt><dd>{{#alliance_id}}<a href="index.php?page=admin/alliances&id={{alliance_id}}">{{alliance}}</a>{{/alliance_id}}{{^alliance_id}}<span class="adm-no">-</span>{{/alliance_id}}</dd>
			<dt>{{gm_player_points}}</dt><dd class="adm-gold">{{total_points}} <span class="adm-muted">(#{{rank}})</span></dd>
			<dt>{{gm_player_points_detail}}</dt><dd>{{points_detail}}</dd>
			<dt>{{gm_player_raids}}</dt><dd>{{raids}}</dd>
			<dt>{{gm_player_resources}}</dt><dd>{{total_metal}} / {{total_crystal}} / {{total_deuterium}}</dd>
		</dl>
	</div>
	<div class="adm-card-foot">
		<a class="adm-btn-link" href="index.php?page=messages&mode=write&id={{id}}">{{gm_player_write}}</a>
		{{#can_level}}<a class="adm-btn-link" href="index.php?page=admin/panel&action=usr_level">{{gm_player_level}}</a>{{/can_level}}
		{{#can_edit}}<a class="adm-btn-link" href="index.php?page=admin/editor&player={{id}}">{{gm_player_edit}}</a>{{/can_edit}}
		<a class="adm-btn-link" href="index.php?page=admin/staff_log&q={{username}}">{{gm_log_title}}</a>
		{{#can_ban}}
		{{#banned}}<form method="post" action="index.php?page=admin/sanctions"><input type="hidden" name="csrf_token" value="{{csrf_token}}"><input type="hidden" name="return" value="{{id}}"><button type="submit" class="adm-btn-primary" name="lift_all" value="ban" data-adm-confirm="{{gm_player_unban}} {{username}} ?">{{gm_player_unban}}</button></form>{{/banned}}
		{{#muted}}<form method="post" action="index.php?page=admin/sanctions"><input type="hidden" name="csrf_token" value="{{csrf_token}}"><input type="hidden" name="return" value="{{id}}"><button type="submit" class="adm-btn-primary" name="lift_all" value="mute">{{gm_player_unmute}}</button></form>{{/muted}}
		{{/can_ban}}
	</div>
</div>

<div class="adm-grid adm-grid-2">
{{{sanction_form}}}
{{#can_credit}}
<form class="adm-form adm-card" action="index.php?page=admin/add_money" method="post">
<input type="hidden" name="mode" value="addit">
	<div class="adm-card-head"><h3>{{gm_player_quick_credit}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="qc-planet">{{gm_planet}}</label><div class="adm-control"><select id="qc-planet" name="id">{{#planets}}<option value="{{id}}">{{name}} [{{coords}}]{{#is_moon}} ☾{{/is_moon}}</option>{{/planets}}</select></div></div>
	<div class="adm-row"><label class="adm-label" for="qc-metal">{{Metal}}</label><div class="adm-control"><input id="qc-metal" class="adm-w-m" type="number" name="metal" value="0"></div></div>
	<div class="adm-row"><label class="adm-label" for="qc-crystal">{{Crystal}}</label><div class="adm-control"><input id="qc-crystal" class="adm-w-m" type="number" name="crystal_amount" value="0"></div></div>
	<div class="adm-row"><label class="adm-label" for="qc-deut">{{Deuterium}}</label><div class="adm-control"><input id="qc-deut" class="adm-w-m" type="number" name="deut" value="0"></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{adm_am_add}}"></div>
</form>
{{/can_credit}}
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_player_planets}} <span class="adm-muted">({{planet_count}})</span></h3></div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr><th>ID</th><th>{{gm_planet}}</th><th>{{adm_pg_position}}</th><th>{{gm_fields}}</th><th>{{Metal}}</th><th>{{Crystal}}</th><th>{{Deuterium}}</th><th>{{Energy}}</th><th>{{adm_activity}}</th>{{#can_edit}}<th></th>{{/can_edit}}</tr></thead>
	<tbody>
{{#planets}}
	<tr>
		<td>{{id}}</td>
		<td class="adm-left">{{#is_home}}<span class="adm-gold" title="{{gm_player_home}}">★</span> {{/is_home}}{{#is_moon}}☾ {{/is_moon}}{{name}}</td>
		<td><a href="index.php?page=galaxy&mode=0&galaxy={{galaxy}}&system={{system}}">[{{coords}}]</a></td>
		<td>{{fields}}</td>
		<td class="adm-num">{{metal}}</td>
		<td class="adm-num">{{crystal}}</td>
		<td class="adm-num">{{deuterium}}</td>
		<td class="adm-num">{{energy}}</td>
		<td class="adm-nowrap">{{updated}}</td>
		{{#can_edit}}<td><a href="index.php?page=admin/editor&planet={{id}}">{{gm_edit}}</a></td>{{/can_edit}}
	</tr>
{{/planets}}
	</tbody>
	</table>
	</div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_player_fleets}}</h3></div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr><th>ID</th><th></th><th>{{gm_mission}}</th><th>{{gm_other_player}}</th><th>{{gm_from}}</th><th>{{gm_to}}</th><th>{{gm_ships}}</th><th>{{gm_cargo}}</th><th>{{gm_arrival}}</th></tr></thead>
	<tbody>
{{#fleets}}
	<tr><td>{{id}}</td><td>{{#outgoing}}<span class="adm-gold">→</span>{{/outgoing}}{{^outgoing}}<span class="adm-bad">←</span>{{/outgoing}}</td><td>{{mission}}{{#returning}} <span class="adm-muted">({{gm_returning}})</span>{{/returning}}</td><td>{{{other}}}</td><td>[{{from}}]</td><td>[{{to}}]</td><td class="adm-num">{{ships}}</td><td class="adm-num">{{cargo}}</td><td class="adm-nowrap">{{arrival}}</td></tr>
{{/fleets}}
{{^fleets}}<tr><td colspan="9" class="adm-table-empty">{{gm_none}}</td></tr>{{/fleets}}
	</tbody>
	</table>
	</div>
</div>

<div class="adm-grid adm-grid-2">
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_player_research}}</h3></div>
	<table class="adm-table"><tbody>
{{#research}}<tr><td class="adm-left">{{name}}</td><td class="adm-num">{{level}}</td></tr>{{/research}}
	</tbody></table>
</div>
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_player_former_bans}}</h3></div>
	<table class="adm-table">
	<thead><tr><th>{{gm_date}}</th><th>{{gm_until}}</th><th>{{adm_bn_reas}}</th><th>{{gm_log_staff}}</th></tr></thead>
	<tbody>
{{#bans}}<tr><td class="adm-nowrap">{{date}}</td><td class="adm-nowrap">{{until}}</td><td class="adm-left">{{reason}}</td><td>{{author}}</td></tr>{{/bans}}
{{^bans}}<tr><td colspan="4" class="adm-table-empty">{{gm_none}}</td></tr>{{/bans}}
	</tbody>
	</table>
</div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_player_sanctions}}</h3></div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr><th>{{gm_date}}</th><th>{{gm_sanction_type}}</th><th>{{gm_sanction_reason}}</th><th>{{gm_until}}</th><th>{{gm_log_staff}}</th><th>{{gm_sanction_state}}</th><th></th></tr></thead>
	<tbody>
{{{sanctions}}}
{{^sanctions}}<tr><td colspan="7" class="adm-table-empty">{{gm_none}}</td></tr>{{/sanctions}}
	</tbody>
	</table>
	</div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_player_staff_actions}}</h3></div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr><th>{{gm_date}}</th><th>{{gm_log_staff}}</th><th>{{gm_log_action}}</th><th>{{gm_log_details}}</th><th>IP</th></tr></thead>
	<tbody>
{{{log}}}
{{^log}}<tr><td colspan="5" class="adm-table-empty">{{gm_none}}</td></tr>{{/log}}
	</tbody>
	</table>
	</div>
</div>
</div>
