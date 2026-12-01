<script src="scripts/time.js?v={{asset_v}}"></script>
<br>
<table width="519">
	<tr><td class="c" colspan="4"><a href="index.php?page=overview&mode=renameplanet" title="{{Planet_menu}}">{{Planet}} "{{planet_name}}"</a> ({{user_username}})</td></tr>

{{#user_unreadMails}}
	<tr>
		<th colspan="4"><a href="index.php?page=messages">{{user_unreadMails_label}}</a></th></tr>
{{/user_unreadMails}}



	{{{Have_new_level_miner}}}
	{{{Have_new_level_raid}}}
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
	<tr><th>{{{moon_img}}}<br>{{{moon}}}</th>
	<th colspan="2"><img src="skins/epicblue/planeten/{{planet_image}}.jpg" height="200" width="200"><br>{{{building}}}</th>
	<th class="s"><table class="s" align="top" border="0"><tr>{{{anothers_planets}}}</tr></table></th></tr>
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
	{{{bannerframe}}}
</table>
{{{shipyard_queue_block}}}
<br>
{{ClickBanner}}
<br>