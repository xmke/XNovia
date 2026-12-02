<div class="adm-stack">
<div class="adm-alert">
	{{#with_generated}}{{gm_stats_with_generated}} <a href="index.php?page=admin/statistics">{{gm_stats_hide_generated}}</a>{{/with_generated}}
	{{^with_generated}}{{gm_stats_without_generated}} <a href="index.php?page=admin/statistics&generated=1">{{gm_stats_show_generated}}</a>{{/with_generated}}
</div>
<div class="adm-grid adm-grid-4">
	<div class="adm-stat"><span class="adm-stat-value">{{total}}</span><span class="adm-stat-label">{{gm_stats_players}}</span><span class="adm-stat-sub">{{vacation}} {{gm_stats_vacation}}</span></div>
	<div class="adm-stat"><span class="adm-stat-value">{{day}}</span><span class="adm-stat-label">{{gm_stats_active_day}}</span></div>
	<div class="adm-stat"><span class="adm-stat-value">{{week}}</span><span class="adm-stat-label">{{gm_stats_active_week}}</span></div>
	<div class="adm-stat"><span class="adm-stat-value">{{month}}</span><span class="adm-stat-label">{{gm_stats_active_month}}</span></div>
</div>
<div class="adm-grid adm-grid-2">
	<div class="adm-card"><div class="adm-card-head"><h3>{{gm_stats_registrations}}</h3><span class="adm-muted">{{registrations_total}} {{gm_stats_in_30_days}}</span></div><div class="adm-card-body">{{{registrations_chart}}}</div></div>
	<div class="adm-card"><div class="adm-card-head"><h3>{{gm_stats_last_seen}}</h3></div><div class="adm-card-body">{{{activity_chart}}}</div></div>
</div>
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_stats_retention}}</h3></div>
	<div class="adm-card-body adm-muted">{{gm_stats_retention_explain}}</div>
	<table class="adm-table">
	<thead><tr><th>{{gm_stats_week}}</th><th>{{gm_stats_registered}}</th><th>{{gm_stats_back_d1}}</th><th>{{gm_stats_back_d7}}</th><th>{{gm_stats_still_active}}</th></tr></thead>
	<tbody>{{#cohorts}}<tr><td>{{week}}</td><td class="adm-num">{{registered}}</td><td>{{d1}}</td><td>{{d7}}</td><td class="adm-gold">{{active}}</td></tr>{{/cohorts}}</tbody>
	</table>
</div>
<div class="adm-grid adm-grid-3">
	<div class="adm-card"><div class="adm-card-head"><h3>{{gm_stats_stock}}</h3><span class="adm-muted">{{planets}} {{adm_ov_stat_planets}}</span></div><div class="adm-card-body">{{{stock_chart}}}</div></div>
	<div class="adm-card"><div class="adm-card-head"><h3>{{gm_stats_points}}</h3></div><div class="adm-card-body">{{{points_chart}}}</div></div>
	<div class="adm-card"><div class="adm-card-head"><h3>{{gm_stats_top}}</h3></div><div class="adm-card-body">{{{top_chart}}}</div></div>
</div>
</div>
