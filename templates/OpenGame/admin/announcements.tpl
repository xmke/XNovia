<div class="adm-stack">
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_news_preview}}</h3></div>
	<div class="adm-card-body">{{{preview}}}{{^preview}}<span class="adm-muted">{{gm_news_preview_empty}}</span>{{/preview}}</div>
</div>

<div class="adm-grid adm-grid-2">
<form class="adm-form adm-card" action="index.php?page=admin/announcements" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<input type="hidden" name="id" value="{{form_id}}">
	<div class="adm-card-head"><h3>{{#if form_id}}{{gm_news_edit}}{{/if}}{{^form_id}}{{gm_news_new}}{{/form_id}}</h3>{{#if form_id}}<a href="index.php?page=admin/announcements">{{gm_news_new}}</a>{{/if}}</div>
	<div class="adm-row"><label class="adm-label" for="nw-title">{{gm_news_title}}</label><div class="adm-control"><input id="nw-title" class="adm-w-l" name="title" value="{{form_title}}" maxlength="120"></div></div>
	<div class="adm-row is-stacked"><label class="adm-label" for="nw-body">{{gm_news_body}}</label><div class="adm-control"><textarea id="nw-body" name="body" rows="4" maxlength="2000">{{form_body}}</textarea></div></div>
	<div class="adm-row"><label class="adm-label" for="nw-level">{{gm_news_level}}</label><div class="adm-control"><select id="nw-level" name="level">{{#each levels}}<option value="{{code}}"{{#if selected}} selected{{/if}}>{{label}}</option>{{/each}}</select></div></div>
	<div class="adm-row"><label class="adm-label" for="nw-start">{{gm_news_from}}</label><div class="adm-control"><input id="nw-start" type="datetime-local" name="starts_at" value="{{form_starts}}" required></div></div>
	<div class="adm-row"><label class="adm-label" for="nw-end">{{gm_until}}</label><div class="adm-control"><input id="nw-end" type="datetime-local" name="ends_at" value="{{form_ends}}" required></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" name="save_news" value="{{gm_editor_save}}"></div>
</form>

<form class="adm-form adm-card{{#if maintenance_running}} is-danger{{/if}}" action="index.php?page=admin/announcements" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<div class="adm-card-head"><h3>{{gm_maint_title}}</h3>{{#if maintenance_label}}<span class="{{#if maintenance_running}}adm-bad{{/if}}{{^maintenance_running}}adm-gold{{/maintenance_running}}">{{#if maintenance_running}}{{gm_maint_running}}{{/if}}{{^maintenance_running}}{{#if maintenance_planned}}{{gm_maint_planned}}{{/if}}{{/maintenance_running}} {{maintenance_label}}</span>{{/if}}</div>
	<div class="adm-card-body adm-muted">{{gm_maint_explain}}</div>
	<div class="adm-row"><label class="adm-label" for="mt-start">{{gm_news_from}}</label><div class="adm-control"><input id="mt-start" type="datetime-local" name="maintenance_start" value="{{maintenance_start}}"{{^is_admin}} disabled{{/is_admin}}></div></div>
	<div class="adm-row"><label class="adm-label" for="mt-end">{{gm_until}}<span class="adm-hint">{{gm_maint_end_hint}}</span></label><div class="adm-control"><input id="mt-end" type="datetime-local" name="maintenance_end" value="{{maintenance_end}}"{{^is_admin}} disabled{{/is_admin}}></div></div>
	<div class="adm-row is-stacked"><label class="adm-label" for="mt-reason">{{gm_maint_reason}}</label><div class="adm-control"><textarea id="mt-reason" name="maintenance_reason" rows="3" maxlength="500"{{^is_admin}} disabled{{/is_admin}}>{{maintenance_reason}}</textarea></div></div>
	{{#if is_admin}}<div class="adm-card-foot">{{#if maintenance_label}}<input class="adm-btn-danger" type="submit" name="cancel_maintenance" value="{{gm_maint_cancel}}" formnovalidate>{{/if}}<input class="adm-btn-primary" type="submit" name="save_maintenance" value="{{gm_maint_schedule}}"></div>{{/if}}
</form>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_news_list}}</h3></div>
	<form action="index.php?page=admin/announcements" method="post">
	<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<table class="adm-table">
	<thead><tr><th>{{gm_news_title}}</th><th>{{gm_news_level}}</th><th>{{gm_news_from}}</th><th>{{gm_until}}</th><th>{{gm_sanction_state}}</th><th>{{gm_log_staff}}</th><th></th></tr></thead>
	<tbody>
{{#each news}}
	<tr><td class="adm-left"><strong>{{title}}</strong><br><span class="adm-muted">{{body}}</span></td><td>{{level}}</td><td class="adm-nowrap">{{starts}}</td><td class="adm-nowrap">{{ends}}</td><td><span class="{{state_class}}">{{state}}</span></td><td>{{author}}</td>
		<td class="adm-nowrap"><a class="adm-btn-link" href="index.php?page=admin/announcements&edit={{id}}">{{../gm_edit}}</a> <button type="submit" class="adm-btn-danger" name="delete" value="{{id}}" data-adm-confirm="{{../gm_news_delete}} ?">{{../gm_news_delete}}</button></td></tr>
{{/each}}
{{^news}}<tr><td colspan="7" class="adm-table-empty">{{gm_none}}</td></tr>{{/news}}
	</tbody>
	</table>
	</form>
</div>
</div>
