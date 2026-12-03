<div class="adm-stack">
<div class="adm-grid adm-grid-4">
	<div class="adm-stat"><span class="adm-stat-value">{{db_size}}</span><span class="adm-stat-label">{{gm_health_db_size}}</span><span class="adm-stat-sub">{{db_tables}} {{gm_health_tables}}</span></div>
	<a class="adm-stat{{#migrations_pending}} is-alert{{/migrations_pending}}" href="index.php?page=admin/migrations"><span class="adm-stat-value">{{code_version}}</span><span class="adm-stat-label">{{adm_migrations}}</span><span class="adm-stat-sub">{{#migrations_pending}}{{gm_health_pending}}{{/migrations_pending}}{{^migrations_pending}}{{gm_health_uptodate}}{{/migrations_pending}}</span></a>
	<div class="adm-stat{{#late_count}} is-alert{{/late_count}}"><span class="adm-stat-value">{{late_count}}</span><span class="adm-stat-label">{{gm_health_late_fleets}}</span></div>
	<a class="adm-stat{{#errors_day}} is-alert{{/errors_day}}" href="index.php?page=admin/errors"><span class="adm-stat-value">{{errors_day}}</span><span class="adm-stat-label">{{gm_health_errors_day}}</span><span class="adm-stat-sub">{{errors_total}} {{gm_health_in_total}}</span></a>
</div>

<div class="adm-grid adm-grid-2">
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_health_tasks}}</h3></div>
	<div class="adm-card-body adm-muted">{{gm_health_tasks_explain}}</div>
	<table class="adm-table">
	<thead><tr><th>{{gm_health_task}}</th><th>{{gm_health_every}}</th><th>{{gm_health_last_run}}</th><th>{{gm_sanction_state}}</th></tr></thead>
	<tbody>{{#tasks}}<tr><td class="adm-left">{{name}}</td><td>{{interval}}</td><td class="adm-nowrap">{{last}} {{#ago}}<span class="adm-muted">({{ago}})</span>{{/ago}}</td><td><span class="{{state_class}}">{{state}}</span></td></tr>{{/tasks}}</tbody>
	</table>
</div>
<div class="adm-card">
	<div class="adm-card-head"><h3>PHP</h3><span class="adm-muted">{{server_time}}</span></div>
	<dl class="adm-dl">
		<dt>{{gm_health_version}}</dt><dd>{{php_version}} <span class="adm-muted">({{php_sapi}})</span></dd>
		<dt>memory_limit</dt><dd>{{memory_limit}}</dd>
		<dt>max_execution_time</dt><dd>{{max_execution}}</dd>
		<dt>OPcache</dt><dd>{{#opcache}}<span class="adm-yes">{{gm_health_ok}}</span>{{/opcache}}{{^opcache}}<span class="adm-warn">{{gm_health_off}}</span>{{/opcache}}</dd>
		<dt>{{gm_health_extensions}}</dt><dd>{{#extensions}}<span class="{{#loaded}}adm-yes{{/loaded}}{{^loaded}}adm-bad{{/loaded}}">{{name}}</span> {{/extensions}}</dd>
		<dt>{{gm_health_disk}}</dt><dd class="{{#disk_low}}adm-bad{{/disk_low}}">{{disk_free}} / {{disk_total}}</dd>
		<dt>{{gm_health_db_server}}</dt><dd>{{db_server}}</dd>
	</dl>
</div>
</div>

<div class="adm-grid adm-grid-2">
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_health_largest}}</h3></div>
	<table class="adm-table">
	<thead><tr><th>{{gm_health_table}}</th><th>{{gm_health_rows}}</th><th>{{gm_health_size}}</th><th>{{gm_health_free}}</th></tr></thead>
	<tbody>{{#tables}}<tr><td class="adm-left adm-mono">{{name}}</td><td class="adm-num">{{rows}}</td><td class="adm-num">{{size}}</td><td class="adm-num adm-muted">{{free}}</td></tr>{{/tables}}</tbody>
	</table>
</div>
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_health_cache}}</h3><a class="adm-btn-link" href="index.php?page=admin/ClearTplCache">{{adm_cache}}</a></div>
	<table class="adm-table">
	<thead><tr><th>{{gm_health_folder}}</th><th>{{gm_health_files}}</th><th>{{gm_health_size}}</th><th>{{gm_health_writable}}</th></tr></thead>
	<tbody>{{#cache}}<tr><td class="adm-left adm-mono">{{path}}</td><td class="adm-num">{{files}}</td><td class="adm-num">{{size}}</td><td>{{#writable}}<span class="adm-yes">{{gm_health_ok}}</span>{{/writable}}{{^writable}}<span class="adm-bad">{{gm_health_not_writable}}</span>{{/writable}}</td></tr>{{/cache}}</tbody>
	</table>
</div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_health_late_fleets}} <span class="adm-muted">({{late_count}})</span></h3></div>
	<div class="adm-card-body adm-muted">{{gm_health_late_explain}}</div>
	<table class="adm-table">
	<thead><tr><th>ID</th><th>{{gm_sanction_player}}</th><th>{{gm_mission}}</th><th>{{gm_arrival}}</th><th>{{gm_health_late_by}}</th></tr></thead>
	<tbody>
{{#late_fleets}}<tr><td>{{id}}</td><td>{{{owner}}}</td><td>{{{mission}}}</td><td class="adm-nowrap">{{due}}</td><td class="adm-warn">{{late}}</td></tr>{{/late_fleets}}
{{^late_fleets}}<tr><td colspan="5" class="adm-table-empty">{{gm_none}}</td></tr>{{/late_fleets}}
	</tbody>
	</table>
</div>
</div>
