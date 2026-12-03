<div class="adm-stack">
<div class="adm-card">
	<div class="adm-card-head"><h3>[{{tag}}] {{name}} <span class="adm-muted">#{{id}}</span></h3><a href="index.php?page=admin/alliances">&larr; {{adm_alliances}}</a></div>
	<dl class="adm-dl">
		<dt>{{gm_ally_owner}}</dt><dd>{{{owner}}}</dd>
		<dt>{{gm_members}}</dt><dd>{{member_count}}</dd>
		<dt>{{gm_ally_created}}</dt><dd>{{created}}</dd>
		<dt>{{gm_ally_web}}</dt><dd>{{web}}</dd>
		<dt>{{gm_ally_applicants}}</dt><dd>{{{applicants}}}{{^applicants}}<span class="adm-no">-</span>{{/applicants}}</dd>
	</dl>
</div>

<div class="adm-grid adm-grid-2">
<form class="adm-form adm-card" action="index.php?page=admin/alliances&id={{id}}" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<div class="adm-card-head"><h3>{{gm_ally_rename}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="al-name">{{gm_ally_name}}</label><div class="adm-control"><input id="al-name" class="adm-w-l" name="name" value="{{name}}" maxlength="32" required></div></div>
	<div class="adm-row"><label class="adm-label" for="al-tag">Tag</label><div class="adm-control"><input id="al-tag" class="adm-w-m" name="tag" value="{{tag}}" maxlength="8" required></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" name="rename" value="{{gm_ally_rename}}"></div>
</form>
{{#if can_dissolve}}
<form class="adm-card is-danger" action="index.php?page=admin/alliances&id={{id}}" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<div class="adm-card-head"><h3>{{gm_ally_dissolve}}</h3></div>
	<div class="adm-card-body"><div class="adm-alert is-danger">{{gm_ally_dissolve_text}}</div></div>
	<div class="adm-card-foot"><input class="adm-btn-danger" type="submit" name="dissolve" value="{{gm_ally_dissolve}}" data-adm-confirm="{{gm_ally_dissolve}} [{{tag}}] ?"></div>
</form>
{{/if}}
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_members}} <span class="adm-muted">({{member_count}})</span></h3></div>
	<form action="index.php?page=admin/alliances&id={{id}}" method="post">
	<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<table class="adm-table">
	<thead><tr><th>{{gm_sanction_player}}</th><th>{{gm_player_points}}</th><th>{{gm_ally_joined}}</th><th>{{gm_player_last_online}}</th><th></th></tr></thead>
	<tbody>
{{#each members}}
	<tr>
		<td class="adm-left">{{{link}}}{{#if is_owner}} <span class="adm-gold">★ {{../gm_ally_owner}}</span>{{/if}}</td>
		<td class="adm-num">{{points}}</td><td class="adm-nowrap">{{joined}}</td><td class="adm-nowrap">{{online}}</td>
		<td>{{^is_owner}}<button type="submit" name="leader" value="{{id}}" data-adm-confirm="{{../gm_ally_make_leader}} ?">{{../gm_ally_make_leader}}</button> <button type="submit" class="adm-btn-danger" name="kick" value="{{id}}" data-adm-confirm="{{../gm_ally_kick}} ?">{{../gm_ally_kick}}</button>{{/is_owner}}</td>
	</tr>
{{/each}}
{{^members}}<tr><td colspan="5" class="adm-table-empty">{{gm_none}}</td></tr>{{/members}}
	</tbody>
	</table>
	</form>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_player_staff_actions}}</h3></div>
	<table class="adm-table">
	<thead><tr><th>{{gm_date}}</th><th>{{gm_log_staff}}</th><th>{{gm_log_action}}</th><th>{{gm_log_details}}</th><th>IP</th></tr></thead>
	<tbody>
{{{staff_log}}}
{{^staff_log}}<tr><td colspan="5" class="adm-table-empty">{{gm_none}}</td></tr>{{/staff_log}}
	</tbody>
	</table>
</div>
</div>
