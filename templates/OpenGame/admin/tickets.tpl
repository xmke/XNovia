<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{adm_tickets}} <span class="adm-muted">({{list_total}})</span> {{#open_count}}<span class="adm-bad">{{open_count}} {{gm_ticket_waiting}}</span>{{/open_count}}</h3>
		<form class="adm-search" action="index.php" method="get">
			<input type="hidden" name="page" value="admin/tickets">
			<select name="status">{{#statuses}}<option value="{{code}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/statuses}}</select>
			<select name="category"><option value="">{{gm_ticket_all_categories}}</option>{{#categories}}<option value="{{code}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/categories}}</select>
			<input type="submit" value="{{adm_pg_search}}">
		</form>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th>#</th><th>{{support_subject}}</th><th>{{gm_sanction_player}}</th><th>{{support_category}}</th><th>{{support_reported}}</th><th>{{gm_sanction_state}}</th>
		<th><a class="{{#sort.created_at.active}}is-sorted{{/sort.created_at.active}}" href="{{sort.created_at.url}}">{{gm_ticket_created}} {{sort.created_at.arrow}}</a></th>
		<th><a class="{{#sort.updated_at.active}}is-sorted{{/sort.updated_at.active}}" href="{{sort.updated_at.url}}">{{support_updated}} {{sort.updated_at.arrow}}</a></th>
	</tr></thead>
	<tbody>
{{#tickets}}
	<tr><td>{{id}}</td><td class="adm-left"><a href="index.php?page=admin/tickets&id={{id}}">{{subject}}</a></td><td>{{{player}}}</td><td>{{category}}</td><td>{{{reported}}}</td><td><span class="{{status_class}}">{{status}}</span></td><td class="adm-nowrap">{{created}}</td><td class="adm-nowrap">{{updated}}</td></tr>
{{/tickets}}
{{^tickets}}<tr><td colspan="8" class="adm-table-empty">{{gm_none}}</td></tr>{{/tickets}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">{{{pager}}}</div>
</div>
