<br>
<form id="production-settings" action="" method="post">
<table width="569">
<tbody>
<tr>
	<td class="c" colspan="5">{{Production_of_resources_in_the_planet}}</td>
</tr><tr>
	<th height="22"></th>
	<th width="60">{{Metal}}</th>
	<th width="60">{{Crystal}}</th>
	<th width="60">{{Deuterium}}</th>
	<th width="60">{{Energy}}</th>
</tr><tr>
	<th height="22">{{Basic_income}}</th>
	<td class="k">{{{metal_basic_income}}}</td>
	<td class="k">{{{crystal_basic_income}}}</td>
	<td class="k">{{{deuterium_basic_income}}}</td>
	<td class="k">{{{energy_basic_income}}}</td>
</tr>
{{{resource_row}}}
<tr>
	<th height="22">{{Stores_capacity}}</th>
	<td class="k"><font data-capacity="metal" color="{{#if metal_full}}#ff0000{{/if}}{{^metal_full}}#00ff00{{/metal_full}}">{{metal_max}} {{k}}</font></td>
	<td class="k"><font data-capacity="crystal" color="{{#if crystal_full}}#ff0000{{/if}}{{^crystal_full}}#00ff00{{/crystal_full}}">{{crystal_max}} {{k}}</font></td>
	<td class="k"><font data-capacity="deuterium" color="{{#if deuterium_full}}#ff0000{{/if}}{{^deuterium_full}}#00ff00{{/deuterium_full}}">{{deuterium_max}} {{k}}</font></td>
	<td class="k"><span style="color:#00ff00">-</span></td>
	<td class="k"><input name="action" value="{{Calcule}}" type="submit"></td>
</tr><tr>
	<th height="22">Total:</th>
	<td class="k">{{{metal_total}}}</td>
	<td class="k">{{{crystal_total}}}</td>
	<td class="k">{{{deuterium_total}}}</td>
	<td class="k">{{{energy_total}}}</td>
</tr>
</tbody>
</table>
</form>
<br>
<table id="production-periods" width="569">
<tbody>
<tr>
	<td class="c" colspan="4">{{Widespread_production}}</td>
</tr><tr>
	<th>&nbsp;</th>
	<th>{{Daily}}</th>
	<th>{{Weekly}}</th>
	<th>{{Monthly}}</th>
</tr><tr>
	<th>{{Metal}}</th>
	<th>{{{daily_metal}}}</th>
	<th>{{{weekly_metal}}}</th>
	<th>{{{monthly_metal}}}</th>
</tr><tr>
	<th>{{Crystal}}</th>
	<th>{{{daily_crystal}}}</th>
	<th>{{{weekly_crystal}}}</th>
	<th>{{{monthly_crystal}}}</th>
</tr><tr>
	<th>{{Deuterium}}</th>
	<th>{{{daily_deuterium}}}</th>
	<th>{{{weekly_deuterium}}}</th>
	<th>{{{monthly_deuterium}}}</th>
</tr>
</tbody>
</table>
<br>
<table width="569">
<tbody>
<tr>
	<td class="c" colspan="3">{{Storage_state}}</td>
</tr><tr>
	<th>{{Metal}}</th>
	<th data-storage="metal">{{metal_storage}}</th>
	<th width="250">
		<div style="border: 1px solid rgb(153, 153, 255); width: 250px;">
		<div id="AlmMBar" data-fill="metal" style="background-color: {{metal_storage_barcolor}}; width: {{metal_storage_bar}}px;">
		&nbsp;
		</div>
		</div>
	</th>
</tr><tr>
	<th>{{Crystal}}</th>
	<th data-storage="crystal">{{crystal_storage}}</th>
	<th width="250">
		<div style="border: 1px solid rgb(153, 153, 255); width: 250px;">
		<div id="AlmCBar" data-fill="crystal" style="background-color: {{crystal_storage_barcolor}}; width: {{crystal_storage_bar}}px; opacity: 0.98;">
		&nbsp;
		</div>
		</div>
	</th>
</tr><tr>
	<th>{{Deuterium}}</th>
	<th data-storage="deuterium">{{deuterium_storage}}</th>
	<th width="250">
		<div style="border: 1px solid rgb(153, 153, 255); width: 250px;">
		<div id="AlmDBar" data-fill="deuterium" style="background-color: {{deuterium_storage_barcolor}}; width: {{deuterium_storage_bar}}px;">
		&nbsp;
		</div>
		</div>
	</th>
</tr>
</tbody>
</table>
<br>