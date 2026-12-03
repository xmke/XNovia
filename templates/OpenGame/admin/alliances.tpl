<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{adm_alliances}} <span class="adm-muted">({{list_total}})</span></h3>
		<form class="adm-search" action="index.php" method="get">
			<input type="hidden" name="page" value="admin/alliances">
			<input type="search" name="q" value="{{search}}" placeholder="{{gm_ally_name}}, Tag">
			<input type="submit" value="{{adm_pg_search}}">
		</form>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th><a class="{{#if sort.tag.active}}is-sorted{{/if}}" href="{{sort.tag.url}}">Tag {{sort.tag.arrow}}</a></th>
		<th><a class="{{#if sort.name.active}}is-sorted{{/if}}" href="{{sort.name.url}}">{{gm_ally_name}} {{sort.name.arrow}}</a></th>
		<th>{{gm_ally_owner}}</th>
		<th><a class="{{#if sort.members.active}}is-sorted{{/if}}" href="{{sort.members.url}}">{{gm_members}} {{sort.members.arrow}}</a></th>
		<th><a class="{{#if sort.points.active}}is-sorted{{/if}}" href="{{sort.points.url}}">{{gm_player_points}} {{sort.points.arrow}}</a></th>
		<th><a class="{{#if sort.created.active}}is-sorted{{/if}}" href="{{sort.created.url}}">{{gm_ally_created}} {{sort.created.arrow}}</a></th>
	</tr></thead>
	<tbody>
{{#each alliances}}
	<tr><td><a href="index.php?page=admin/alliances&id={{id}}">{{tag}}</a></td><td class="adm-left"><a href="index.php?page=admin/alliances&id={{id}}">{{name}}</a></td><td>{{{owner}}}</td><td class="adm-num">{{members}}</td><td class="adm-num">{{points}}</td><td class="adm-nowrap">{{created}}</td></tr>
{{/each}}
{{^alliances}}<tr><td colspan="6" class="adm-table-empty">{{gm_none}}</td></tr>{{/alliances}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">{{{pager}}}</div>
</div>
