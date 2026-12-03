<div class="adm-card adm-medium">
	<div class="adm-card-head"><h3>{{adm_pl_activ}}</h3><span class="adm-muted">{{adm_pl_they}} {{active_count}} {{adm_pl_apla}}</span></div>
	<table class="adm-table">
	<thead><tr>
		<th>{{adm_pl_name}}</th>
		<th>{{adm_pl_posit}}</th>
		<th>{{adm_pl_point}}</th>
		<th>{{adm_pl_since}}</th>
	</tr></thead>
	<tbody>
{{#each planets}}<tr><td class="adm-left">{{name}}</td><td>[{{galaxy}}:{{system}}:{{planet}}]</td><td class="adm-num">{{points}}</td><td class="adm-nowrap">{{idle}}</td></tr>{{/each}}
{{^active_count}}<tr><td colspan="4" class="adm-table-empty">-</td></tr>{{/active_count}}
	</tbody>
	</table>
</div>
