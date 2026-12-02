<div class="adm-stack">
{{{sanction_form}}}
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{gm_sanction_history}} <span class="adm-muted">({{list_total}})</span></h3>
		<form class="adm-search" action="index.php" method="get">
			<input type="hidden" name="page" value="admin/sanctions">
			<select name="type"><option value="">{{gm_sanction_all_types}}</option>{{#types}}<option value="{{code}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/types}}</select>
			<label><input type="checkbox" name="active" value="1"{{#active_only}} checked{{/active_only}}> {{gm_sanction_running}}</label>
			<input type="submit" value="{{adm_pg_search}}">
		</form>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th><a class="{{#sort.created_at.active}}is-sorted{{/sort.created_at.active}}" href="{{sort.created_at.url}}">{{gm_date}} {{sort.created_at.arrow}}</a></th>
		<th><a class="{{#sort.player.active}}is-sorted{{/sort.player.active}}" href="{{sort.player.url}}">{{gm_sanction_player}} {{sort.player.arrow}}</a></th>
		<th>{{gm_sanction_type}}</th><th>{{gm_sanction_reason}}</th>
		<th><a class="{{#sort.expires_at.active}}is-sorted{{/sort.expires_at.active}}" href="{{sort.expires_at.url}}">{{gm_until}} {{sort.expires_at.arrow}}</a></th>
		<th>{{gm_log_staff}}</th><th>{{gm_sanction_state}}</th><th></th>
	</tr></thead>
	<tbody>
{{{rows}}}
{{^list_total}}<tr><td colspan="8" class="adm-table-empty">{{gm_none}}</td></tr>{{/list_total}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">{{{pager}}}</div>
</div>
</div>
