<form class="adm-form adm-stack" action="{{action}}" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{title}}</h3>
		<span>{{#owner_id}}{{gm_editor_owner}} : <a href="index.php?page=admin/player&id={{owner_id}}">{{owner}}</a>{{/owner_id}}</span>
	</div>
	{{#saved}}<div class="adm-card-body"><div class="adm-alert is-success">{{gm_editor_saved}} ({{saved_count}})</div></div>{{/saved}}
	{{#refreshed}}<div class="adm-card-body"><div class="adm-alert is-success">{{gm_editor_refreshed}}</div></div>{{/refreshed}}
	{{#is_planet}}<div class="adm-row"><span class="adm-label">{{gm_editor_production}}</span><div class="adm-control">{{production}} <span class="adm-muted">/ h</span> · {{Energy}} {{energy}} · <span class="adm-muted">{{gm_editor_last_update}} {{last_update}}</span> <button type="submit" name="refresh" value="1" formnovalidate>{{gm_editor_refresh}}</button></div></div>{{/is_planet}}
	{{#is_planet}}<div class="adm-row"><label class="adm-label" for="ed-name">{{gm_editor_name}}</label><div class="adm-control"><input id="ed-name" class="adm-w-l" name="name" value="{{name}}" maxlength="20"></div></div>{{/is_planet}}
	<div class="adm-card-body adm-muted">{{gm_editor_hint}}</div>
</div>
<div class="adm-grid adm-grid-2">
{{#sections}}
<div class="adm-card">
	<div class="adm-card-head"><h3>{{title}}</h3></div>
{{#fields}}
	<div class="adm-row"><label class="adm-label" for="ed-{{column}}">{{label}}</label><div class="adm-control"><input id="ed-{{column}}" class="adm-w-m" type="number" min="0" name="v[{{column}}]" value="{{value}}"></div></div>
{{/fields}}
</div>
{{/sections}}
</div>
<div class="adm-card"><div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{gm_editor_save}}" data-adm-confirm="{{gm_editor_confirm}}"></div></div>
</form>
