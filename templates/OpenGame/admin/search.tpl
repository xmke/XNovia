<form class="adm-card adm-search-big" action="index.php" method="get">
	<input type="hidden" name="page" value="admin/search">
	<input type="hidden" name="all" value="1">
	<div class="adm-card-body"><input type="search" name="q" value="{{query}}" placeholder="{{gm_search_hint}}" autofocus> <input class="adm-btn-primary" type="submit" value="{{gm_search_button}}"></div>
</form>
{{#if searched}}
<div class="adm-stack">
{{#each sections}}
<div class="adm-card">
	<div class="adm-card-head"><h3>{{title}} <span class="adm-muted">({{count}})</span></h3></div>
	<table class="adm-table">
	<thead><tr>{{#each headers}}<th>{{label}}</th>{{/each}}</tr></thead>
	<tbody>
{{#each rows}}<tr>{{#each cells}}<td>{{{html}}}</td>{{/each}}</tr>{{/each}}
{{#if empty}}<tr><td colspan="{{columns}}" class="adm-table-empty">{{../gm_none}}</td></tr>{{/if}}
	</tbody>
	</table>
</div>
{{/each}}
{{^sections}}<div class="adm-alert">{{gm_search_short}}</div>{{/sections}}
</div>
{{/if}}
