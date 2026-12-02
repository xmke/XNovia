<form class="adm-card adm-search-big" action="index.php" method="get">
	<input type="hidden" name="page" value="admin/search">
	<input type="hidden" name="all" value="1">
	<div class="adm-card-body"><input type="search" name="q" value="{{query}}" placeholder="{{gm_search_hint}}" autofocus> <input class="adm-btn-primary" type="submit" value="{{gm_search_button}}"></div>
</form>
{{#searched}}
<div class="adm-stack">
{{#sections}}
<div class="adm-card">
	<div class="adm-card-head"><h3>{{title}} <span class="adm-muted">({{count}})</span></h3></div>
	<table class="adm-table">
	<thead><tr>{{#headers}}<th>{{label}}</th>{{/headers}}</tr></thead>
	<tbody>
{{#rows}}<tr>{{#cells}}<td>{{{html}}}</td>{{/cells}}</tr>{{/rows}}
{{#empty}}<tr><td colspan="{{columns}}" class="adm-table-empty">{{gm_none}}</td></tr>{{/empty}}
	</tbody>
	</table>
</div>
{{/sections}}
{{^sections}}<div class="adm-alert">{{gm_search_short}}</div>{{/sections}}
</div>
{{/searched}}
