<script src="scripts/fleets.js?v={{asset_v}}">
</script>
<script nonce="{{csp_nonce}}">
function getStorageFaktor() {
    return 1;
}
</script>
<br><center>
<form action="index.php?page=fleet_send" method="post">
<input type="hidden" name="thisresource1" value="{{metal}}" />
<input type="hidden" name="thisresource2" value="{{crystal}}" />
<input type="hidden" name="thisresource3" value="{{deuterium}}" />
<input type="hidden" name="consumption" value="{{consumption}}" />
<input type="hidden" name="dist" value="{{distance}}" />
<input type="hidden" name="thisgalaxy" value="{{this_galaxy}}" />
<input type="hidden" name="thissystem" value="{{this_system}}" />
<input type="hidden" name="thisplanet" value="{{this_planet}}" />
<input type="hidden" name="galaxy" value="{{galaxy}}" />
<input type="hidden" name="system" value="{{system}}" />
<input type="hidden" name="planet" value="{{planet}}" />
<input type="hidden" name="thisplanettype" value="{{this_planet_type}}" />
<input type="hidden" name="planettype" value="{{planet_type}}" />
<input type="hidden" name="speed" value="{{speed}}" />
<input type="hidden" name="speedfactor" value="{{speed_factor}}" />
<input type="hidden" name="usedfleet" value="{{used_fleet}}" />
{{#each ships}}
<input type="hidden" name="ship{{id}}" value="{{count}}" />
<input type="hidden" name="capacity{{id}}" value="{{capacity}}" />
<input type="hidden" name="consumption{{id}}" value="{{consumption}}" />
<input type="hidden" name="speed{{id}}" value="{{speed}}" />
{{/each}}
<table border="0" cellpadding="0" cellspacing="1" width="519">
<tbody>
<tr align="left" height="20">
	<td class="c" colspan="2">{{title}}</td>
</tr>
<tr align="left" valign="top">
<th width="50%">
	<table border="0" cellpadding="0" cellspacing="0" width="259">
	<tbody>
	<tr height="20">
		<td class="c" colspan="2">{{fl_mission}}</td>
	</tr>
	{{#if expedition}}
	<tr height="20">
		<th><input type="radio" name="mission" value="15" checked="checked">{{expedition_label}}<br /><br /><font color="red">{{fl_expe_warning}}</font></th>
	</tr>
	{{/if}}
	{{^expedition}}
	{{#each missions}}
	<tr height="20">
		<th><input id="inpuT_{{index}}" type="radio" name="mission" value="{{value}}"{{#if checked}} checked="checked"{{/if}}><label for="inpuT_{{index}}">{{label}}</label><br></th>
	</tr>
	{{/each}}
	{{^missions}}
	<tr height="20">
		<th><font color="red">{{fl_bad_mission}}</font></th>
	</tr>
	{{/missions}}
	{{#if extra_colonizers}}
	<tr id="colony-options" hidden>
		<th align="left">
			{{fl_colony_recovery}}<br>
			<label><input type="radio" name="dismantle" value="0" checked> {{fl_colony_return}}</label><br>
			<label><input type="radio" name="dismantle" value="1"> {{fl_colony_all}}</label>
		</th>
	</tr>
	<script nonce="{{csp_nonce}}">
	{
		const options = document.getElementById('colony-options');
		const form = options.closest('form');
		const refresh = () => options.hidden = !form.querySelector('input[name="mission"][value="7"]:checked');
		form.addEventListener('change', refresh);
		window.addEventListener('pageshow', refresh);
		refresh();
	}
	</script>
	{{/if}}
	{{/expedition}}
	</tbody>
	</table>
</th>
<th>
	<table border="0" cellpadding="0" cellspacing="0" width="259">
	<tbody>
	<tr height="20">
		<td colspan="3" class="c">{{fl_resources}}</td>
	</tr><tr height="20">
		<th>{{Metal}}</th>
		<th><a href="#" data-click="maxResource" data-args="[&quot;1&quot;]">{{fl_selmax}}</a></th>
		<th><input name="resource1" alt="{{Metal}} {{metal}}" size="10" data-change="calculateTransportCapacity" type="text"></th>
	</tr><tr height="20">
		<th>{{Crystal}}</th>
		<th><a href="#" data-click="maxResource" data-args="[&quot;2&quot;]">{{fl_selmax}}</a></th>
		<th><input name="resource2" alt="{{Crystal}} {{crystal}}" size="10" data-change="calculateTransportCapacity" type="text"></th>
	</tr><tr height="20">
		<th>{{Deuterium}}</th>
		<th><a href="#" data-click="maxResource" data-args="[&quot;3&quot;]">{{fl_selmax}}</a></th>
		<th><input name="resource3" alt="{{Deuterium}} {{deuterium}}" size="10" data-change="calculateTransportCapacity" type="text"></th>
	</tr><tr height="20">
		<th>{{fl_space_left}}</th>
		<th colspan="2"><div id="remainingresources">-</div></th>
	</tr><tr height="20">
		<th colspan="3"><a href="#" data-click="maxResources">{{fl_allresources}}</a></th>
	</tr><tr height="20">
		<th colspan="3">&nbsp;</th>
	</tr>
	{{#with stay}}
	<tr height="20">
		<td class="c" colspan="3">{{../fl_expe_staytime}}</td>
	</tr>
	<tr height="20">
		<th colspan="3"><select name="{{field}}">{{#each hours}}<option value="{{.}}">{{.}}</option>{{/each}}</select>{{../fl_expe_hours}}</th>
	</tr>
	{{/with}}
	{{#with insurance}}
	<tr height="20"><td class="c" colspan="3">{{../ins_title}}</td></tr>
	<tr height="20"><th colspan="3"><label><input type="checkbox" name="insure" value="1"> {{subscribe}}</label></th></tr>
	<tr height="20"><th colspan="3">{{premium}}</th></tr>
	<tr height="20"><th colspan="3"><small>{{factors}}</small></th></tr>
	{{/with}}
	{{#with commanders}}
	<tr height="20"><td class="c" colspan="3">{{../cmd_commander}}</td></tr>
	<tr height="20"><th colspan="3"><select name="commander"><option value="0">{{../cmd_none}}</option>{{#each list}}<option value="{{id}}">{{name}} ({{details}})</option>{{/each}}</select></th></tr>
	<tr height="20"><th colspan="3"><small>{{../cmd_fleet_hint}}</small></th></tr>
	{{/with}}
	</tbody>
	</table>
</th>
</tr><tr height="20">
	<th colspan="2"><input accesskey="z" value="{{fl_continue}}" type="submit"></th>
</tr>
</tbody>
</table>
</form></center>
