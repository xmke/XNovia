<div class="adm-stack adm-medium">
<div class="adm-grid adm-grid-2">
	<div class="adm-stat"><span class="adm-stat-value">{{code_version}}</span><span class="adm-stat-label">{{adm_mig_code}}</span></div>
	<div class="adm-stat{{#has_pending}} is-alert{{/has_pending}}"><span class="adm-stat-value">{{database_version}}</span><span class="adm-stat-label">{{adm_mig_database}}</span></div>
</div>
{{#has_pending}}
<form class="adm-card" action="index.php?page=admin/migrations" method="post">
	<div class="adm-card-body"><div class="adm-alert is-warning">{{adm_mig_explain}}</div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{adm_mig_run}}"></div>
</form>
{{/has_pending}}
{{^has_pending}}
<div class="adm-alert is-success adm-center">{{adm_mig_uptodate}}</div>
{{/has_pending}}
<div class="adm-card">
	<div class="adm-card-head"><h3>{{adm_mig_title}}</h3></div>
	<table class="adm-table">
	<thead><tr><th>{{adm_mig_id}}</th><th>{{adm_mig_description}}</th><th>{{adm_mig_status}}</th></tr></thead>
	<tbody>
{{#migrations}}
	<tr>
		<td class="adm-nowrap">{{id}}</td><td class="adm-left">{{description}}</td><td class="adm-nowrap"><span class="{{#pending}}adm-warn{{/pending}}{{^pending}}adm-yes{{/pending}}">{{status}}</span></td>
	</tr>
{{/migrations}}
	</tbody>
	</table>
</div>
</div>
