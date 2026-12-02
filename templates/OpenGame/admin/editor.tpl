<form class="adm-form adm-stack" action="{{action}}" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{title}}</h3>
		<span>{{#owner_id}}{{gm_editor_owner}} : <a href="index.php?page=admin/player&id={{owner_id}}">{{owner}}</a>{{/owner_id}}</span>
	</div>
	{{#saved}}<div class="adm-card-body"><div class="adm-alert is-success">{{gm_editor_saved}} ({{saved_count}})</div></div>{{/saved}}
	{{#refreshed}}<div class="adm-card-body"><div class="adm-alert is-success">{{gm_editor_refreshed}}</div></div>{{/refreshed}}
	{{#is_planet}}<div class="adm-row"><span class="adm-label">{{gm_editor_production}}</span><div class="adm-control"><span class="adm-muted">{{gm_editor_last_update}} {{last_update}}</span> <button type="submit" name="refresh" value="1" formnovalidate>{{gm_editor_refresh}}</button></div></div>{{/is_planet}}
	{{#is_planet}}<div class="adm-row"><label class="adm-label" for="ed-name">{{gm_editor_name}}</label><div class="adm-control"><input id="ed-name" class="adm-w-l" name="name" value="{{name}}" maxlength="20"></div></div>{{/is_planet}}
	<div class="adm-card-body adm-muted">{{gm_editor_hint}}</div>
</div>
{{#resources}}
<div class="adm-card">
	<div class="adm-card-head"><h3>{{title}}</h3></div>
{{#fields}}
	<div class="adm-row"><label class="adm-label" for="ed-{{column}}">{{label}}</label><div class="adm-control"><input id="ed-{{column}}" class="adm-w-m" type="number" min="0" name="v[{{column}}]" value="{{value}}"></div></div>
{{/fields}}
</div>
{{/resources}}
{{#has_production}}
<div class="adm-card">
	<div class="adm-card-head"><h3>{{gm_editor_production_state}}</h3><span class="{{#production_low}}adm-bad{{/production_low}}{{^production_low}}adm-yes{{/production_low}}">{{gm_editor_production_level}} : {{production_level}} %</span></div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr><th></th><th>{{gm_editor_level}}</th><th>%</th><th>{{Metal}}</th><th>{{Crystal}}</th><th>{{Deuterium}}</th><th>{{Energy}}</th></tr></thead>
	<tbody>
	<tr><td class="adm-left">{{gm_editor_basic_income}}</td><td></td><td></td><td class="adm-num">{{{basic_metal}}}</td><td class="adm-num">{{{basic_crystal}}}</td><td class="adm-num">{{{basic_deuterium}}}</td><td class="adm-num">{{{basic_energy}}}</td></tr>
{{#production_rows}}
	<tr><td class="adm-left">{{name}}</td><td>{{level}}</td><td>{{percent}} %</td><td class="adm-num">{{{metal}}}</td><td class="adm-num">{{{crystal}}}</td><td class="adm-num">{{{deuterium}}}</td><td class="adm-num">{{{energy}}}</td></tr>
{{/production_rows}}
	<tr><td class="adm-left">{{gm_editor_storage}}</td><td></td><td></td>
		<td class="adm-num {{#storage_metal.full}}adm-bad{{/storage_metal.full}}">{{storage_metal.capacity}}</td>
		<td class="adm-num {{#storage_crystal.full}}adm-bad{{/storage_crystal.full}}">{{storage_crystal.capacity}}</td>
		<td class="adm-num {{#storage_deuterium.full}}adm-bad{{/storage_deuterium.full}}">{{storage_deuterium.capacity}}</td><td></td></tr>
	</tbody>
	<tfoot>
	<tr><td class="adm-left">{{gm_editor_per_hour}}</td><td></td><td></td><td class="adm-num">{{{total_metal}}}</td><td class="adm-num">{{{total_crystal}}}</td><td class="adm-num">{{{total_deuterium}}}</td><td class="adm-num">{{{total_energy}}}</td></tr>
	<tr><td class="adm-left">{{gm_editor_per_day}}</td><td></td><td></td><td class="adm-num">{{daily_metal}}</td><td class="adm-num">{{daily_crystal}}</td><td class="adm-num">{{daily_deuterium}}</td><td></td></tr>
	</tfoot>
	</table>
	</div>
</div>
{{/has_production}}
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
