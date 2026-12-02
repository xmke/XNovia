<nav class="adm-tabs">{{#tabs}}<a class="adm-tab{{#active}} is-active{{/active}}" href="index.php?page=admin/multi_detect&tab={{code}}">{{label}}</a>{{/tabs}}</nav>
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{#tabs}}{{#active}}{{label}}{{/active}}{{/tabs}}</h3>
		{{#has_period}}<span>{{gm_multi_period}} {{#periods}}<a class="adm-btn-link{{#active}} adm-gold{{/active}}" href="index.php?page=admin/multi_detect&tab={{tab}}&days={{days}}">{{days}} {{adm_bn_days}}</a> {{/periods}}</span>{{/has_period}}
	</div>
	<div class="adm-card-body adm-muted">{{explain}}</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>{{#headers}}<th>{{label}}</th>{{/headers}}</tr></thead>
	<tbody>
{{#rows}}<tr>{{#cells}}<td>{{{html}}}</td>{{/cells}}</tr>{{/rows}}
{{^rows}}<tr><td colspan="{{columns}}" class="adm-table-empty">{{gm_none}}</td></tr>{{/rows}}
	</tbody>
	</table>
	</div>
</div>
