<div class="adm-stack">
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_event_calendar}}</h3><span>{{#if sales_running}}<span class="adm-gold">{{adm_sales}} : {{gm_until}} {{sales_until}}</span>{{/if}} <a class="adm-btn-link" href="index.php?page=admin/sales">{{adm_sales}}</a></span></div>
	<table class="adm-table adm-calendar">
	<thead><tr>{{#if weekdays}}<th>{{name}}</th>{{/if}}</tr></thead>
	<tbody>
{{#each weeks}}<tr>{{#each days}}<td class="{{#if today}}is-today{{/if}}{{#if past}} is-past{{/if}}"><span class="adm-calendar-day">{{day}}</span>{{#each items}}<span class="adm-calendar-item {{class}}">{{label}}</span>{{/each}}</td>{{/each}}</tr>{{/each}}
	</tbody>
	</table>
</div>

<div class="adm-grid adm-grid-2">
<form class="adm-form adm-card" action="index.php?page=admin/events" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<input type="hidden" name="id" value="{{form_id}}">
	<div class="adm-card-head"><h3>{{#if form_id}}{{gm_event_edit}}{{/if}}{{^form_id}}{{gm_event_new}}{{/form_id}}</h3>{{#if form_id}}<a href="index.php?page=admin/events">{{gm_event_new}}</a>{{/if}}</div>
	<div class="adm-row"><label class="adm-label" for="ev-type">{{gm_event_type}}</label><div class="adm-control"><select id="ev-type" name="type">{{#each types}}<option value="{{code}}"{{#if selected}} selected{{/if}}>{{label}} ({{../gm_event_now}} {{current}})</option>{{/each}}</select></div></div>
	<div class="adm-row"><label class="adm-label" for="ev-factor">{{gm_event_factor}}<span class="adm-hint">{{min}} – {{max}}</span></label><div class="adm-control">× <input id="ev-factor" class="adm-w-s" type="number" name="factor" min="{{min}}" max="{{max}}" step="0.05" value="{{form_factor}}" required></div></div>
	<div class="adm-row"><label class="adm-label" for="ev-title">{{gm_news_title}}<span class="adm-hint">{{gm_event_title_hint}}</span></label><div class="adm-control"><input id="ev-title" class="adm-w-l" name="title" value="{{form_title}}" maxlength="120"></div></div>
	<div class="adm-row"><label class="adm-label" for="ev-start">{{gm_news_from}}</label><div class="adm-control"><input id="ev-start" type="datetime-local" name="starts_at" value="{{form_starts}}" required></div></div>
	<div class="adm-row"><label class="adm-label" for="ev-end">{{gm_until}}</label><div class="adm-control"><input id="ev-end" type="datetime-local" name="ends_at" value="{{form_ends}}" required></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{gm_editor_save}}"></div>
</form>
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_event_how}}</h3></div>
	<div class="adm-card-body">{{gm_event_explain}}</div>
</div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_event_list}}</h3></div>
	<form action="index.php?page=admin/events" method="post">
	<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<table class="adm-table">
	<thead><tr><th>{{gm_event_type}}</th><th>{{gm_news_title}}</th><th>{{gm_news_from}}</th><th>{{gm_until}}</th><th>{{gm_sanction_state}}</th><th>{{gm_log_staff}}</th><th></th></tr></thead>
	<tbody>
{{#each events}}
	<tr><td class="adm-gold">{{label}}</td><td class="adm-left">{{title}}</td><td class="adm-nowrap">{{starts}}</td><td class="adm-nowrap">{{ends}}</td><td><span class="{{state_class}}">{{state}}</span></td><td>{{author}}</td>
		<td class="adm-nowrap"><a class="adm-btn-link" href="index.php?page=admin/events&edit={{id}}">{{../gm_edit}}</a> <button type="submit" class="adm-btn-danger" name="delete" value="{{id}}" data-adm-confirm="{{../gm_news_delete}} ?">{{../gm_news_delete}}</button></td></tr>
{{/each}}
{{^events}}<tr><td colspan="7" class="adm-table-empty">{{gm_none}}</td></tr>{{/events}}
	</tbody>
	</table>
	</form>
</div>
</div>
