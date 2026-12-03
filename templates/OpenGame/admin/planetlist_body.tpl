<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{adm_planet_universe}} <span class="adm-muted">({{list_total}})</span></h3>
		<form class="adm-search" action="index.php" method="get">
			<input type="hidden" name="page" value="admin/planetlist">
			<input type="search" name="q" value="{{search}}" placeholder="{{adm_planet_name}}, {{adm_pg_owner}}">
			<input type="submit" value="{{adm_pg_search}}">
		</form>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th><a class="{{#if sort.id.active}}is-sorted{{/if}}" href="{{sort.id.url}}">ID {{sort.id.arrow}}</a></th>
		<th><a class="{{#if sort.name.active}}is-sorted{{/if}}" href="{{sort.name.url}}">{{adm_planet_name}} {{sort.name.arrow}}</a></th>
		<th><a class="{{#if sort.owner.active}}is-sorted{{/if}}" href="{{sort.owner.url}}">{{adm_pg_owner}} {{sort.owner.arrow}}</a></th>
		<th><a class="{{#if sort.position.active}}is-sorted{{/if}}" href="{{sort.position.url}}">{{adm_pg_position}} {{sort.position.arrow}}</a></th>
		<th><a class="{{#if sort.last_update.active}}is-sorted{{/if}}" href="{{sort.last_update.url}}">{{adm_activity}} {{sort.last_update.arrow}}</a></th>
	</tr></thead>
	<tbody>
{{{rows}}}
{{^list_total}}<tr><td colspan="5" class="adm-table-empty">-</td></tr>{{/list_total}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">{{{pager}}}</div>
</div>
