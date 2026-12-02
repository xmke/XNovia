<div class="adm-stack">
<div class="adm-grid adm-grid-4">
	<a class="adm-stat" href="index.php?page=admin/userlist"><span class="adm-stat-value">{{stat_players}}</span><span class="adm-stat-label">{{adm_ov_stat_players}}</span><span class="adm-stat-sub">{{stat_new}} {{adm_ov_stat_new}}</span></a>
	<div class="adm-stat"><span class="adm-stat-value">{{adm_ov_data_count}}</span><span class="adm-stat-label">{{adm_ov_stat_online}}</span><span class="adm-stat-sub">{{stat_active_day}} {{adm_ov_stat_day}}</span></div>
	<a class="adm-stat" href="index.php?page=admin/planetlist"><span class="adm-stat-value">{{stat_planets}}</span><span class="adm-stat-label">{{adm_ov_stat_planets}}</span><span class="adm-stat-sub">{{stat_moons}} {{adm_ov_stat_moons}}</span></a>
	<a class="adm-stat" href="index.php?page=admin/ShowFlyingFleets"><span class="adm-stat-value">{{stat_fleets}}</span><span class="adm-stat-label">{{adm_ov_stat_fleets}}</span><span class="adm-stat-sub">{{stat_banned}} {{adm_ov_stat_banned}}</span></a>
</div>

{{#stat_tickets}}<a class="adm-alert is-warning adm-block-link" href="index.php?page=admin/tickets"><strong>{{stat_tickets}}</strong> {{gm_ov_tickets}} &rarr;</a>{{/stat_tickets}}

<div class="adm-card">
	<div class="adm-card-head"><h3>{{adm_ov_infos}}</h3></div>
	<dl class="adm-dl">
		<dt>{{adm_ov_yourv}}</dt><dd>{{adm_ov_data_yourv}}</dd>
		<dt>{{adm_ov_lastv}}</dt><dd><a href="https://github.com/xmke/xnova">{{adm_ov_here}}</a></dd>
	</dl>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{adm_ov_onlin}}</h3><span class="adm-muted">{{adm_ov_count}} : {{adm_ov_data_count}}</span></div>
	<div class="adm-table-wrap">
	<table class="adm-table is-compact">
	<thead><tr>
		<th></th>
		<th><a href="index.php?page=admin/overview&cmd=sort&type=id">{{adm_ul_id}}</a></th>
		<th><a href="index.php?page=admin/overview&cmd=sort&type=username">{{adm_ul_name}}</a></th>
		<th><a href="index.php?page=admin/overview&cmd=sort&type=user_lastip">{{adm_ul_adip}}</a></th>
		<th><a href="index.php?page=admin/overview&cmd=sort&type=ally_name">{{adm_ov_ally}}</a></th>
		<th>{{adm_ov_point}}</th>
		<th><a href="index.php?page=admin/overview&cmd=sort&type=onlinetime">{{adm_ov_activ}}</a></th>
		<th>{{usr_email}}</th>
		<th>{{xp_raid}}</th>
		<th>{{xp_min}}</th>
		<th>{{lang_vacancy}}</th>
		<th>{{banned_lang}}</th>
		<th>{{usr_current_planet}}</th>
		<th>{{usr_current_page}}</th>
	</tr></thead>
	<tbody>
{{{adm_ov_data_table}}}
{{^adm_ov_data_count}}<tr><td colspan="14" class="adm-table-empty">{{adm_ov_none}}</td></tr>{{/adm_ov_data_count}}
	</tbody>
	</table>
	</div>
</div>
</div>
