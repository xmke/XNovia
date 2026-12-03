<div class="adm-stack">
<div class="adm-alert is-warning">{{gm_restore_explain}}</div>
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{gm_restore_combats}} <span class="adm-muted">({{list_total}})</span></h3>
		<form class="adm-search" action="index.php" method="get">
			<input type="hidden" name="page" value="admin/restore">
			<input type="search" name="player" value="{{player}}" placeholder="{{gm_sanction_player}}">
			<label><input type="checkbox" name="lost" value="0"{{#all}} checked{{/all}}> {{gm_restore_show_all}}</label>
			<input type="submit" value="{{adm_pg_search}}">
		</form>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th><a class="{{#sort.fought_at.active}}is-sorted{{/sort.fought_at.active}}" href="{{sort.fought_at.url}}">{{gm_date}} {{sort.fought_at.arrow}}</a></th>
		<th>{{gm_anom_attacker}}</th><th>{{gm_anom_defender}}</th><th>{{gm_planet}}</th><th>{{gm_restore_outcome}}</th>
		<th>{{gm_restore_attacker_lost}}</th><th>{{gm_restore_defender_lost}}</th><th></th>
	</tr></thead>
	<tbody>
{{#combats}}
	<tr>
		<td class="adm-nowrap">{{date}}{{#report}}<br><a href="index.php?page=combat_report&report={{report}}" target="_blank" rel="noopener">{{gm_restore_report}}</a>{{/report}}</td>
		<td>{{{attacker}}}</td><td>{{{defender}}}</td><td class="adm-left">{{{planet}}}</td><td>{{outcome}}</td>
		<td class="adm-left">{{{attacker_lost}}}{{^has_attacker}}<span class="adm-no">-</span>{{/has_attacker}}</td>
		<td class="adm-left">{{{defender_lost}}}{{^has_defender}}<span class="adm-no">-</span>{{/has_defender}}</td>
		<td class="adm-nowrap">
		{{#restored}}<span class="adm-yes">{{gm_restore_done}}</span><br><span class="adm-muted">{{restored_label}}</span>{{/restored}}
		{{^restored}}
			<form action="index.php?page=admin/restore" method="post">
				<input type="hidden" name="csrf_token" value="{{csrf_token}}">
				<input type="hidden" name="combat" value="{{id}}">
				{{#has_attacker}}<button type="submit" name="side" value="attacker" data-adm-confirm="{{gm_restore_confirm}}">{{gm_restore_attacker}}</button>{{/has_attacker}}
				{{#has_defender}}<button type="submit" name="side" value="defender" data-adm-confirm="{{gm_restore_confirm}}">{{gm_restore_defender}}</button>{{/has_defender}}
				{{#has_attacker}}{{#has_defender}}<button type="submit" class="adm-btn-primary" name="side" value="both" data-adm-confirm="{{gm_restore_confirm}}">{{gm_restore_both}}</button>{{/has_defender}}{{/has_attacker}}
			</form>
		{{/restored}}
		</td>
	</tr>
{{/combats}}
{{^combats}}<tr><td colspan="8" class="adm-table-empty">{{gm_none}}</td></tr>{{/combats}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">{{{pager}}}</div>
</div>
</div>
