<nav class="adm-tabs">{{#each tabs}}<a class="adm-tab{{#if active}} is-active{{/if}}" href="index.php?page={{page}}&tab={{code}}">{{label}}</a>{{/each}}</nav>
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{#each tabs}}{{#if active}}{{label}}{{/if}}{{/each}}</h3>
		{{#if has_period}}<span>{{gm_multi_period}} {{#each periods}}<a class="adm-btn-link{{#if active}} adm-gold{{/if}}" href="index.php?page={{page}}&tab={{tab}}&days={{days}}">{{days}} {{../adm_bn_days}}</a> {{/each}}</span>{{/if}}
	</div>
	<div class="adm-card-body adm-muted">{{explain}}</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>{{#each headers}}<th>{{label}}</th>{{/each}}</tr></thead>
	<tbody>
{{#each rows}}<tr>{{#each cells}}<td>{{{html}}}</td>{{/each}}</tr>{{/each}}
{{^rows}}<tr><td colspan="{{columns}}" class="adm-table-empty">{{gm_none}}</td></tr>{{/rows}}
	</tbody>
	</table>
	</div>
</div>
