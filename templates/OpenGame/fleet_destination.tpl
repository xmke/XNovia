{{#not_enough}}{{fl_noenought}}{{/not_enough}}
<script src="scripts/fleets.js?v={{asset_v}}"></script>
<script nonce="{{csp_nonce}}">
function getStorageFaktor() {
	return 1
}
</script>
<form action="index.php?page=fleet_mission" method="post">
{{#ships}}
<input type="hidden" name="consumption{{id}}" value="{{consumption}}" />
<input type="hidden" name="speed{{id}}" value="{{speed}}" />
<input type="hidden" name="capacity{{id}}" value="{{capacity}}" />
<input type="hidden" name="ship{{id}}" value="{{count}}" />
{{/ships}}
<input type="hidden" name="speedallsmin" value="{{speed_min}}" />
<input type="hidden" name="usedfleet" value="{{used_fleet}}" />
<input type="hidden" name="thisgalaxy" value="{{this_galaxy}}" />
<input type="hidden" name="thissystem" value="{{this_system}}" />
<input type="hidden" name="thisplanet" value="{{this_planet}}" />
<input type="hidden" name="galaxyend" value="{{galaxy_end}}" />
<input type="hidden" name="systemend" value="{{system_end}}" />
<input type="hidden" name="planetend" value="{{planet_end}}" />
<input type="hidden" name="speedfactor" value="{{speed_factor}}" />
<input type="hidden" name="thisplanettype" value="{{this_planet_type}}" />
<input type="hidden" name="thisresource1" value="{{metal}}" />
<input type="hidden" name="thisresource2" value="{{crystal}}" />
<input type="hidden" name="thisresource3" value="{{deuterium}}" />
<br><div><center>
<table width="519" border="0" cellpadding="0" cellspacing="1">
<tr height="20">
	<td colspan="2" class="c">{{fl_floten1_ttl}}</td>
</tr>
<tr height="20">
	<th width="50%">{{fl_dest}}</th>
	<th>
		<input name="galaxy" size="3" maxlength="2" data-change="shortInfo" data-keyup="shortInfo" value="{{galaxy}}" />
		<input name="system" size="3" maxlength="3" data-change="shortInfo" data-keyup="shortInfo" value="{{system}}" />
		<input name="planet" size="3" maxlength="2" data-change="shortInfo" data-keyup="shortInfo" value="{{planet}}" />
		<select name="planettype" data-change="shortInfo" data-keyup="shortInfo">
			<option value="1"{{#type_planet}} selected{{/type_planet}}>{{fl_planet}} </option>
			<option value="2"{{#type_debris}} selected{{/type_debris}}>{{fl_ruins}} </option>
			<option value="3"{{#type_moon}} selected{{/type_moon}}>{{fl_moon}} </option>
		</select>
	</th>
</tr>
<tr height="20">
	<th>{{fl_speed}}</th>
	<th>
		<select name="speed" data-change="shortInfo" data-keyup="shortInfo">
			{{#speeds}}<option value="{{value}}">{{percent}}</option>{{/speeds}}
		</select> %
	</th>
</tr>
<tr height="20">
	<th>{{fl_dist}}</th>
	<th><div id="distance">-</div></th>
</tr><tr height="20">
	<th>{{fl_fltime}}</th>
	<th><div id="duration">-</div></th>
</tr><tr height="20">
	<th>{{fl_deute_need}}</th>
	<th><div id="consumption">-</div></th>
</tr><tr height="20">
	<th>{{fl_speed_max}}</th>
	<th><div id="maxspeed">-</div></th>
</tr><tr height="20">
	<th>{{fl_max_load}}</th>
	<th><div id="storage">-</div></th>
</tr>
<tr height="20">
	<td colspan="2" class="c">{{fl_shortcut}} <a href="index.php?page=fleetshortcut">{{fl_shortlnk}}</a></td>
</tr>
{{#has_shortcuts}}
{{#shortcuts}}<tr height="20">{{#cells}}<th><a href="#" data-click="setTarget shortInfo" data-args="[{{galaxy}},{{system}},{{planet}},{{type}}]">{{name}} {{galaxy}}:{{system}}:{{planet}} {{label}}</a></th>{{/cells}}{{#pad}}<th></th>{{/pad}}</tr>{{/shortcuts}}
{{/has_shortcuts}}
{{^has_shortcuts}}
<tr height="20">
	<th colspan="2">{{fl_noshortc}}</th>
</tr>
{{/has_shortcuts}}
<tr height="20">
	<td colspan="2" class="c">{{fl_myplanets}}</td>
</tr>
{{#has_colonies}}
{{#colonies}}<tr height="20">{{#cells}}<th><a href="#" data-click="setTarget shortInfo" data-args="[{{galaxy}},{{system}},{{planet}},{{type}}]">{{name}} {{galaxy}}:{{system}}:{{planet}}</a></th>{{/cells}}{{#pad}}<th>&nbsp;</th>{{/pad}}</tr>{{/colonies}}
{{/has_colonies}}
{{^has_colonies}}
<tr height="20"><th colspan="2">{{fl_nocolonies}}</th></tr>
{{/has_colonies}}
<tr height="20">
	<td colspan="2" class="c">{{fl_grattack}}</td>
</tr>
<tr height="20">
	<th colspan="2">-</th>
</tr>
<tr height="20">
	<th colspan="2"><input type="submit" value="{{fl_continue}}" /></th>
</tr>
</table>
</div></center>
<input type="hidden" name="target_mission" value="{{target_mission}}" />
</form>
<script nonce="{{csp_nonce}}">shortInfo(); </script>
