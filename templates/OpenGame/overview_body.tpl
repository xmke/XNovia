<script src="scripts/time.js?v={{asset_v}}"></script>
<br>
<table width="519">
	<tr><td class="c" colspan="4"><a href="index.php?page=overview&mode=renameplanet" title="{{Planet_menu}}">{{Planet}} "{{planet_name}}"</a> ({{user_username}})</td></tr>

{{#user_unreadMails}}
	<tr>
		<th colspan="4"><a href="index.php?page=messages">{{user_unreadMails_label}}</a></th></tr>
{{/user_unreadMails}}



	{{#new_level_miner}}<tr><th colspan="4"><a href="index.php?page=officers">{{{Have_new_level_miner}}}</a></th>{{/new_level_miner}}
	{{#new_level_raid}}<tr><th colspan="4"><a href="index.php?page=officers">{{{Have_new_level_raid}}}</a></th>{{/new_level_raid}}
	<tr><th>{{Server_time}}</th>
	<th colspan="3"><div id="clock" data-template="{{clock_text}}"></div></th></tr>
	<tr><th>{{MembersOnline}}</th>
	<th colspan="3">{{NumberMembersOnline}}</th></tr>
	{{#OverviewNewsFrame_Enabled}}
	<tr><th>{{ov_news_title}}</th><th colspan="3">{{{OverviewNewsFrame}}}</th></tr>
	{{/OverviewNewsFrame_Enabled}}
	
	<tr><td colspan="4" class="c">{{Events}}</td>
	</tr>
	{{{fleet_list}}}
	<tr><th>{{#moon_id}}<a href="index.php?page=overview&amp;cp={{moon_id}}&amp;re=0" title="{{moon}}"><img src="{{skin_path}}planeten/{{moon_image}}.jpg" height="50" width="50"></a>{{/moon_id}}<br>{{{moon}}}</th>
	<th colspan="2"><img src="{{skin_path}}planeten/{{planet_image}}.jpg" height="200" width="200"><br>{{#building}}{{{building_script}}}{{building_name}} ({{building_level}})<br /><div id="blc" class="z"><span id="blc-time">{{building_duration}}</span><br>{{{building_form}}}</div><script nonce="{{csp_nonce}}">startBuildCountdown({{building_seconds}});</script>{{/building}}{{^building}}{{Free}}{{/building}}</th>
	<th class="s"><table class="s" align="top" border="0"><tr>{{#planet_rows}}{{#planets}}<th>{{name}}<br><a href="index.php?page=overview&amp;cp={{id}}&amp;re=0" title="{{name}}"><img src="{{skin_path}}planeten/small/s_{{image}}.jpg" height="50" width="50"></a><br><center>{{#build_name}}{{build_name}} ({{build_level}})<br><font color="#7f7f7f">({{build_time}})</font>{{/build_name}}{{^build_name}}{{Free}}{{/build_name}}</center></th>{{/planets}}{{#more}}</tr><tr>{{/more}}{{/planet_rows}}</tr></table></th></tr>
	<tr><th>{{Diameter}}</th>
	<th colspan="3">{{planet_diameter}} km (<a title="{{Developed_fields}}">{{planet_field_current}}</a> / <a title="{{max_eveloped_fields}}">{{planet_field_max}}</a> {{fields}})</th></tr>
	<tr><th>{{Developed_fields}}</th>
	<th colspan="3" align="center"><div  style="border: 1px solid rgb(153, 153, 255); width: 400px;"><div  id="CaseBarre" style="background-color: {{case_barre_barcolor}}; width: {{case_barre}}px;"><span style="color:#CCF19F">{{case_pourcentage}}</span></div></div></th></tr>
	<tr><th>{{ov_off_level}}</th><th colspan="3" align="center"><table border="0" width="100%"><tbody><tr>
		<td align="center" width="50%" style="background-color: transparent;"><b>{{ov_off_mines}} : {{lvl_miner}}</b></td>
		<td align="center" width="50%" style="background-color: transparent;"><b>{{ov_off_raids}} : {{lvl_raid}}</b></td></tr></tbody></table></th></tr>
	<tr><th>{{ov_off_expe}}</th>
	<th colspan="3" align="center"><table border="0" width="100%"><tbody><tr>
		<td align="center" width="50%" style="background-color: transparent;"><b>{{ov_off_mines}} : {{xp_miner}} / {{lvl_up_miner}}</b></td>
		<td align="center" width="50%" style="background-color: transparent;"><b>{{ov_off_raids}} : {{xp_raid}} / {{lvl_up_raid}}</b></td></tr></tbody></table></th></tr>
	<tr><th>{{Temperature}}</th>
	<th colspan="3">{{ov_temp_from}} {{planet_temp_min}}{{ov_temp_unit}} {{ov_temp_to}} {{planet_temp_max}}{{ov_temp_unit}}</th></tr>
	<tr><th>{{Position}}</th>
	<th colspan="3"><a href="index.php?page=galaxy&mode=0&galaxy={{galaxy_galaxy}}&system={{galaxy_system}}">[{{galaxy_galaxy}}:{{galaxy_system}}:{{galaxy_planet}}]</a></th></tr>
	<tr><th>{{ov_local_cdr}}</th>
	<th colspan="3">{{Metal}} : {{metal_debris}} / {{Crystal}} : {{crystal_debris}}
	
	{{#has_debrisField}}
	&nbsp;-&nbsp;<form action="index.php?page=quickfleet" method="post" style="display:inline">
        <input type="hidden" name="csrf_token" value="{{recycle_csrf}}">
        <input type="hidden" name="mode" value="8">
        <input type="hidden" name="g" value="{{galaxy_galaxy}}">
        <input type="hidden" name="s" value="{{galaxy_system}}">
        <input type="hidden" name="p" value="{{galaxy_planet}}">
        <input type="hidden" name="t" value="2">
        <button type="submit">{{{recycle_string}}}</button>
    </form>

	{{/has_debrisField}}
	</th></tr>
	<tr><th>{{Points}}</th>
	<th colspan="3"><table border="0" width="100%"><tbody><tr>
		<td align="right" width="50%" style="background-color: transparent;"><b>{{ov_pts_build}} :</b></td>
		<td align="left" width="50%" style="background-color: transparent;"><b>{{user_points}}</b></td></tr>
		<tr><td align="right" width="50%" style="background-color: transparent;"><b>{{ov_pts_fleet}} :</b></td>
		<td align="left" width="50%" style="background-color: transparent;"><b>{{user_fleet}}</b></td></tr>
		<tr><td align="right" width="50%" style="background-color: transparent;"><b>{{ov_pts_reche}} :</b></td>
		<td align="left" width="50%" style="background-color: transparent;"><b>{{player_points_tech}}</b></td></tr>
		<tr><td align="right" width="50%" style="background-color: transparent;"><b>{{ov_pts_total}} :</b></td>
		<td align="left" width="50%" style="background-color: transparent;"><b>{{total_points}}</b></td></tr>
		<tr><td colspan="2" align="center" width="100%" style="background-color: transparent;"><b>({{Rank}} <a href="index.php?page=stat&range={{u_user_rank}}">{{user_rank}}</a> {{of}} {{max_users}})</b></td></tr></tbody></table></th></tr>
	<tr><th>{{Raids}}</th>
	<th colspan="3"><table border="0" width="100%"><tbody><tr>
		<td align="right" width="50%" style="background-color: transparent;"><b>{{NumberOfRaids}} :</b></td>
		<td align="left" width="50%" style="background-color: transparent;"><b>{{raids}}</b></td></tr>
		<tr><td align="right" width="50%" style="background-color: transparent;"><b>{{RaidsWin}} :</b></td>
		<td align="left" width="50%" style="background-color: transparent;"><b>{{raids_won}}</b></td></tr>
		<tr><td align="right" width="50%" style="background-color: transparent;"><b>{{RaidsLoose}} :</b></td>
		<td align="left" width="50%" style="background-color: transparent;"><b>{{raids_lost}}</b></td></tr></tbody></table></th></tr>
	{{#banner_url}}<th colspan="4"><img src="index.php?page=banner&amp;universe={{universe}}&amp;id={{user_id}}"><br>{{{InfoBanner}}}<br><input name="bannerlink" type="text" id="bannerlink" value="[img]{{banner_url}}[/img]" size="62"></th></tr>{{/banner_url}}
</table>
{{{shipyard_queue_block}}}
<br>
{{ClickBanner}}
<br>