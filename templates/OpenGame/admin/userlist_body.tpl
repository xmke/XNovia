<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{adm_ul_ttle2}} <span class="adm-muted">({{list_total}})</span></h3>
		<form class="adm-search" action="index.php" method="get">
			<input type="hidden" name="page" value="admin/userlist">
			<input type="search" name="q" value="{{search}}" placeholder="{{adm_ul_name}}, {{adm_ul_mail}}, {{adm_ul_adip}}">
			<input type="submit" value="{{adm_pg_search}}">
		</form>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th><a class="{{#sort.id.active}}is-sorted{{/sort.id.active}}" href="{{sort.id.url}}">{{adm_ul_id}} {{sort.id.arrow}}</a></th>
		<th><a class="{{#sort.username.active}}is-sorted{{/sort.username.active}}" href="{{sort.username.url}}">{{adm_ul_name}} {{sort.username.arrow}}</a></th>
		<th><a class="{{#sort.email.active}}is-sorted{{/sort.email.active}}" href="{{sort.email.url}}">{{adm_ul_mail}} {{sort.email.arrow}}</a></th>
		<th><a class="{{#sort.user_lastip.active}}is-sorted{{/sort.user_lastip.active}}" href="{{sort.user_lastip.url}}">{{adm_ul_adip}} {{sort.user_lastip.arrow}}</a></th>
		<th><a class="{{#sort.register_time.active}}is-sorted{{/sort.register_time.active}}" href="{{sort.register_time.url}}">{{adm_ul_regd}} {{sort.register_time.arrow}}</a></th>
		<th><a class="{{#sort.onlinetime.active}}is-sorted{{/sort.onlinetime.active}}" href="{{sort.onlinetime.url}}">{{adm_ul_lconn}} {{sort.onlinetime.arrow}}</a></th>
		<th><a class="{{#sort.banned.active}}is-sorted{{/sort.banned.active}}" href="{{sort.banned.url}}">{{adm_ul_banned}} {{sort.banned.arrow}}</a></th>
		<th>{{adm_ul_actio}}</th>
	</tr></thead>
	<tbody>
{{{adm_ul_table}}}
{{^list_total}}<tr><td colspan="8" class="adm-table-empty">-</td></tr>{{/list_total}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">{{{pager}}}</div>
</div>
