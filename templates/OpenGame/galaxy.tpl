<div style="top: 10px;" id="content">
<script src="scripts/galaxy.js?v={{asset_v}}" data-origin="{{origin}}" data-token="{{csrf_token}}"></script>
<body style="overflow: hidden;"><br><br>
<form action="index.php?page=galaxy&amp;mode=1" method="post" id="galaxy_form">
<input type="hidden" id="auto" value="dr">
<table border="0">
<tbody><tr><td>
	<table><tbody><tr>
		<td class="c" colspan="3">{{Galaxy}}</td></tr><tr>
		<td class="l"><input name="galaxyLeft" value="&lt;-" data-click="galaxy_submit" data-args="[&quot;galaxyLeft&quot;]" type="button"></td>
		<td class="l"><input name="galaxy" value="{{galaxy}}" size="5" maxlength="3" tabindex="1" type="text"></td>
		<td class="l"><input name="galaxyRight" value="-&gt;" data-click="galaxy_submit" data-args="[&quot;galaxyRight&quot;]" type="button"></td>
	</tr></tbody></table>
</td><td>
	<table><tbody><tr>
		<td class="c" colspan="3">{{Solar_system}}</td></tr><tr>
		<td class="l"><input name="systemLeft" value="&lt;-" data-click="galaxy_submit" data-args="[&quot;systemLeft&quot;]" type="button"></td>
		<td class="l"><input name="system" value="{{system}}" size="5" maxlength="3" tabindex="2" type="text"></td>
		<td class="l"><input name="systemRight" value="-&gt;" data-click="galaxy_submit" data-args="[&quot;systemRight&quot;]" type="button"></td>
	</tr></tbody></table>
</td>
</tr><tr>
	<td class="l" colspan="2" align="center"> <input value="{{Afficher}}" type="submit"></td>
</tr>
</tbody></table>
</form>
{{#with missile}}
<form action="index.php?page=missile_attack&amp;c={{current}}&amp;mode=2&amp;galaxy={{../galaxy}}&amp;system={{../system}}&amp;planet={{planet}}" method="POST">
<tr>
<table border="0">
<tr>
	<td class="c" colspan="2">{{../gm_launch}} [{{../galaxy}}:{{../system}}:{{planet}}]</td>
</tr>
<tr>
	<td class="c">{{{missiles_left}}} <input type="text" name="SendMI" size="2" maxlength="7" /></td>
	<td class="c">{{../gm_target}} <select name="Target">
		<option value="all" selected>{{../gm_all}}</option>
		{{#each targets}}<option value="{{value}}">{{label}}</option>{{/each}}
	</select></td>
</tr>
<tr>
	<td class="c" colspan="2"><input type="submit" name="aktion" value="{{../gm_send}}"></td>
</tr>
</table>
</form>
{{/with}}
<table width="569"><tbody>
<tr>
	<td class="c" colspan="8">{{Solar_system}} {{galaxy}}:{{system}}</td>
</tr><tr>
	<td class="c">{{Pos}}</td>
	<td class="c">{{Planet}}</td>
	<td class="c">{{Name}}</td>
	<td class="c">{{Moon}}</td>
	<td class="c">{{Debris}}</td>
	<td class="c">{{Player}}</td>
	<td class="c">{{Alliance}}</td>
	<td class="c">{{Actions}}</td>
</tr>
{{#each rows}}
<tr>
	<th width="30"><a href="#"{{#if tabindex}} tabindex="{{tabindex}}"{{/if}}>{{position}}</a></th>
	<th width="30">{{#with planet_cell}}<a style="cursor: pointer;" data-tooltip-content data-tooltip-options="{{../../tip_options}}"><template><table width="240">
		<tr><td class="c" colspan="2">{{../../gl_planet}} {{name}} [{{../../galaxy}}:{{../../system}}:{{../position}}]</td></tr>
		<tr><th width="80"><img src="{{../../skin_path}}planeten/small/s_{{image}}.jpg" height="75" width="75" /></th>
		<th align="left">{{#if ../other}}<a href="#" data-click="doit" data-args="[6, {{../../galaxy}}, {{../../system}}, {{../position}}, 1, {{../../probes}}]">{{../../mission_6}}</a><br /><br />{{/if}}{{#if phalanx}}<a href="index.php?page=phalanx&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=1&amp;{{../../csrf_query}}" data-click="popup">{{../../gl_phalanx}}</a><br />{{/if}}{{#if ../other}}<a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=1&amp;target_mission=1">{{../../mission_1}}</a><br /><a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=1&amp;target_mission=5">{{../../mission_5}}</a><br />{{/if}}{{#if ../own}}<a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=1&amp;target_mission=4">{{../../mission_4}}</a><br />{{/if}}<a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=1&amp;target_mission=3">{{../../mission_3}}</a></th></tr>
		</table></template><img src="{{../../skin_path}}planeten/small/s_{{image}}.jpg" height="30" width="30"></a>{{/with}}</th>
	<th style="white-space: nowrap;" width="130">{{#with name_cell}}{{#if name_color}}<font color="{{name_color}}">{{/if}}{{#if name_phalanx}}<a href="index.php?page=phalanx&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=1&amp;{{../../csrf_query}}" data-click="popup" title="{{../../gl_phalanx}}">{{name}}</a><br />{{/if}}{{^name_phalanx}}{{name}}{{/name_phalanx}}{{#if name_color}}</font>{{/if}}{{activity}}{{/with}}{{#if destroyed}}{{../gl_destroyedplanet}}{{/if}}</th>
	<th style="white-space: nowrap;" width="30">{{#with moon_cell}}<a style="cursor: pointer;" data-tooltip-content data-tooltip-options="{{../../tip_options}}"><template><table width="240">
		<tr><td class="c" colspan="2">{{../../Moon}}: {{name}} [{{../../galaxy}}:{{../../system}}:{{../position}}]</td></tr>
		<tr><th width="80"><img src="{{../../skin_path}}planeten/mond.jpg" height="75" width="75" /></th>
		<th><table>
			<tr><td class="c" colspan="2">{{../../caracters}}</td></tr>
			<tr><th>{{../../diameter}}</th><th>{{moon_diameter}}</th></tr>
			<tr><th>{{../../temperature}}</th><th>{{moon_temperature}}</th></tr>
			<tr><td class="c" colspan="2">{{../../Actions}}</td></tr>
			<tr><th colspan="2" align="center">{{#if other}}<a href="#" data-click="doit" data-args="[6, {{../../galaxy}}, {{../../system}}, {{../position}}, 3, {{../../probes}}]">{{../../mission_6}}</a><br /><br />{{/if}}<a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=3&amp;target_mission=3">{{../../mission_3}}</a><br />{{#if own}}<a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=3&amp;target_mission=4">{{../../mission_4}}</a><br />{{/if}}{{#if other}}<a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=3&amp;target_mission=1">{{../../mission_1}}</a><br /><a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=3&amp;target_mission=5">{{../../mission_5}}</a><br />{{/if}}{{#if destroy}}<a href="index.php?page=fleet&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;planettype=3&amp;target_mission=9">{{../../mission_9}}</a>{{/if}}</th></tr>
		</table></th></tr>
		</table></template><img src="{{../../skin_path}}planeten/small/s_mond.jpg" height="22" width="22"></a>{{/with}}</th>
	{{#with debris_cell}}<th style="{{debris_style}}background-image: none;" width="30"><a style="cursor: pointer;" data-tooltip-content data-tooltip-options="{{../../tip_options}}"><template><table width="240">
		<tr><td class="c" colspan="2">{{../../Debris}} [{{../../galaxy}}:{{../../system}}:{{../position}}]</td></tr>
		<tr><th width="80"><img src="{{../../skin_path}}planeten/debris.jpg" height="75" width="75" /></th>
		<th><table>
			<tr><td class="c" colspan="2">{{../../gl_resource}}</td></tr>
			<tr><th>{{../../Metal}} </th><th>{{debris_metal}}</th></tr>
			<tr><th>{{../../Crystal}} </th><th>{{debris_crystal}}</th></tr>
			<tr><td class="c" colspan="2">{{../../gl_action}}</td></tr>
			<tr><th colspan="2" align="left"><a href="#" data-click="doit" data-args="[8, {{../../galaxy}}, {{../../system}}, {{../position}}, 2, {{recyclers}}]">{{../../mission_8}}</a></th></tr>
		</table></th></tr>
		</table></template><img src="{{../../skin_path}}planeten/debris.jpg" height="22" width="22"></a></th>{{/with}}{{^debris_cell}}<th style="white-space: nowrap;" width="30"></th>{{/debris_cell}}
	<th width="150">{{#with player_cell}}<a style="cursor: pointer;" data-tooltip-content data-tooltip-options="{{../../tip_options}}"><template><table width="190">
		<tr><td class="c" colspan="2">{{../../Player}} {{username}} {{../../Place}} {{rank}}</td></tr>
		{{#if ../other}}<tr><td><a href="index.php?page=messages&amp;mode=write&amp;id={{../player_id}}">{{../../gl_sendmess}}</a></td></tr><tr><td><a href="index.php?page=buddy&amp;a=2&amp;u={{../player_id}}">{{../../gl_buddyreq}}</a></td></tr>{{/if}}
		<tr><td><a href="index.php?page=stat&amp;who=player&amp;start={{stats_start}}">{{../../gl_stats}}</a></td></tr>
		</table></template>{{#if status_class}}<span class="{{status_class}}">{{/if}}{{username}}{{#if status_class}}</span>{{/if}}{{#if has_status}}<font color="white">(</font>{{/if}}{{#if status_class}}<span class="{{status_class}}">{{/if}}{{#each status}}{{#if status_banned}}<a href="index.php?page=banned"><span class="banned">{{status_text}}</span></a>{{/if}}{{^status_banned}}{{#if status_span}}<span class="{{status_span}}">{{status_text}}</span>{{/if}}{{^status_span}}{{status_text}}{{/status_span}}{{/status_banned}}{{/each}}{{#if has_status}}<font color="white">)</font>{{/if}} {{#if admin_letter}}<font color="{{admin_color}}"><blink>{{admin_letter}}</blink></font>{{/if}}{{#if status_class}}</span>{{/if}}</a>{{/with}}</th>
	<th width="80">{{#with ally_cell}}<a style="cursor:pointer" data-tooltip-content data-tooltip-options="{{../../tip_options}}"><template><table width="240"><tr><td class="c">{{../../Alliance}} {{ally_name}} {{../../gl_with}} {{ally_members}} {{ally_members_label}}</td></tr><tr><td><a href="index.php?page=alliance&amp;mode=ainfo&amp;a={{ally_id}}">{{../../gl_ally_internal}}</a></td></tr><tr><td><a href="index.php?page=stat&amp;who=2">{{../../gl_stats}}</a></td></tr>{{#if ally_web}}<tr><td><a href="{{ally_web}}" target="_blank" rel="noopener noreferrer">{{../../gl_ally_web}}</a></td></tr>{{/if}}</table></template>{{ally_tag}}</a>{{/with}}</th>
	<th style="white-space: nowrap;" width="125">{{#with actions}}{{#if spy}}<a href="#" data-click="doit" data-args="[6, {{../../galaxy}}, {{../../system}}, {{../position}}, 1, {{../../probes}}]"><img src="{{../../skin_path}}img/e.gif" alt="{{../../gl_spy}}" title="{{../../gl_spy}}" border="0"></a>&nbsp;{{/if}}{{#if write}}<a href="index.php?page=messages&amp;mode=write&amp;id={{../player_id}}"><img src="{{../../skin_path}}img/m.gif" alt="{{../../gl_sendmess}}" title="{{../../gl_sendmess}}" border="0"></a>&nbsp;{{/if}}{{#if buddy}}<a href="index.php?page=buddy&amp;a=2&amp;u={{../player_id}}"><img src="{{../../skin_path}}img/b.gif" alt="{{../../gl_buddyreq}}" title="{{../../gl_buddyreq}}" border="0"></a>&nbsp;{{/if}}{{#if missile_link}}<a href="index.php?page=galaxy&amp;mode=2&amp;galaxy={{../../galaxy}}&amp;system={{../../system}}&amp;planet={{../position}}&amp;current={{../../current}}"><img src="{{../../skin_path}}img/r.gif" alt="{{../../gl_mipattack}}" title="{{../../gl_mipattack}}" border="0"></a>{{/if}}{{/with}}</th>
</tr>
{{/each}}
<tr>
	<th width="30">16</th>
	<th colspan="7"><a href="index.php?page=fleet&amp;galaxy={{galaxy}}&amp;system={{system}}&amp;planet=16;planettype=1&amp;target_mission=15">{{gf_unknowsp}}</a></th>
</tr>
<tr>
	<td class="c" colspan="6">( {{planet_count}} )</td>
	<td class="c" colspan="2"><a href="#" style="cursor: pointer;" data-tooltip-content data-tooltip-options=""><template><table width="240">
		<tr><td class="c" colspan="2">{{Legend}}</td></tr>
		<tr><td width="220">{{Strong_player}}</td><td><span class="strong">{{strong_player_shortcut}}</span></td></tr>
		<tr><td width="220">{{Weak_player}}</td><td><span class="noob">{{weak_player_shortcut}}</span></td></tr>
		<tr><td width="220">{{Way_vacation}}</td><td><span class="vacation">{{vacation_shortcut}}</span></td></tr>
		<tr><td width="220">{{Pendent_user}}</td><td><span class="banned">{{banned_shortcut}}</span></td></tr>
		<tr><td width="220">{{Inactive_7_days}}</td><td><span class="inactive">{{inactif_7_shortcut}}</span></td></tr>
		<tr><td width="220">{{Inactive_28_days}}</td><td><span class="longinactive">{{inactif_28_shortcut}}</span></td></tr>
		<tr><td width="220">Admin</td><td><font color="lime"><blink>A</blink></font></td></tr>
	</table></template>{{Legend}}</a></td>
</tr>
<tr>
	<td class="c" colspan="3"><span id="missiles">{{missiles}}</span> {{gf_mi_title}}</td>
	<td class="c" colspan="3"><span id="slots">{{fleets}}</span>/{{fleets_max}} {{gf_fleetslt}}</td>
	<td class="c" colspan="2"><span id="recyclers">{{recyclers_count}}</span> {{gf_rc_title}}<br><span id="probes">{{probes_count}}</span> {{gf_sp_title}}</td>
</tr>
<tr style="display: none;" id="fleetstatusrow">
	<th class="c" colspan="8"><!--<div id="fleetstatus"></div>--><table style="font-weight: bold" width="100%" id="fleetstatustable"><!-- will be filled with content later on while processing ajax replys --></table></th>
</tr>
</tbody></table></div>
