<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{gm_log_title}} <span class="adm-muted">({{list_total}})</span></h3>
		<form class="adm-search" action="index.php" method="get">
			<input type="hidden" name="page" value="admin/staff_log">
			<select name="staff"><option value="">{{gm_log_all_staff}}</option>{{#staff_names}}<option value="{{name}}"{{#selected}} selected{{/selected}}>{{name}}</option>{{/staff_names}}</select>
			<select name="action"><option value="">{{gm_log_all_actions}}</option>{{#actions}}<option value="{{code}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/actions}}</select>
			<input type="search" name="q" value="{{search}}" placeholder="{{gm_log_target}}">
			<input type="submit" value="{{adm_pg_search}}">
		</form>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th><a class="{{#sort.created_at.active}}is-sorted{{/sort.created_at.active}}" href="{{sort.created_at.url}}">{{gm_date}} {{sort.created_at.arrow}}</a></th>
		<th><a class="{{#sort.staff.active}}is-sorted{{/sort.staff.active}}" href="{{sort.staff.url}}">{{gm_log_staff}} {{sort.staff.arrow}}</a></th>
		<th><a class="{{#sort.action.active}}is-sorted{{/sort.action.active}}" href="{{sort.action.url}}">{{gm_log_action}} {{sort.action.arrow}}</a></th>
		<th>{{gm_log_target}}</th>
		<th>{{gm_log_details}}</th>
		<th>IP</th>
	</tr></thead>
	<tbody>
{{{rows}}}
{{^list_total}}<tr><td colspan="6" class="adm-table-empty">{{gm_log_empty}}</td></tr>{{/list_total}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">{{{pager}}}</div>
</div>
