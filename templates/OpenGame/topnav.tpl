<div id="header_top">
<center>
<table class="header">
<tbody>
<tr class="header">
	<td class="header">
		<center>
		<table class="header">
		<tbody>
		<tr class="header">
			<td class="header"><img src="{{skin_path}}planeten/small/s_{{image}}.jpg" height="50" width="50"></td>
			<td  class="header" valign="middle">
				<select size="1" data-change="navigate">
				{{#each planetlist}}
					<option {{#if currentSelectedPlanet}}selected="selected"{{/if}} value="index.php?page={{../current_page}}&amp;cp={{id}}&amp;re=0">{{name}} [{{galaxy}}:{{system}}:{{planet}}]</option>
				{{/each}}

				</select>
			</td>
		</tr>
		</tbody>
		</table>
		</center>
	</td>
	<td class="header">
		<table style="width: 508px;" class="header" id="resources" data-planet="{{planet_id}}" data-energy-max="{{energy_max_raw}}" data-resources="{{resources_state}}" padding-right="30" border="0" cellpadding="0" cellspacing="0">
		<tbody>
		<tr class="header">
			<td class="header" align="center" width="140"><img src="{{skin_path}}images/metall.gif" border="0" height="22" width="42"></td>
			<td class="header" align="center" width="140"><img src="{{skin_path}}images/kristall.gif" border="0" height="22" width="42"></td>
			<td class="header" align="center" width="140"><img src="{{skin_path}}images/deuterium.gif" border="0" height="22" width="42"></td>
			<td class="header" align="center" width="140"><img src="{{skin_path}}images/energie.gif" border="0" height="22" width="42"></td>
			<td class="header" align="center" width="140"><img src="{{skin_path}}images/message.gif" border="0" height="22" width="42"></td>
		</tr>
		<tr class="header">
			<td class="header" align="center" width="140"><i><b><span style="color:#ffffff">{{Metal}}</span></b></i></td>
			<td class="header" align="center" width="140"><i><b><span style="color:#ffffff">{{Crystal}}</span></b></i></td>
			<td class="header" align="center" width="140"><i><b><span style="color:#ffffff">{{Deuterium}}</span></b></i></td>
			<td class="header" align="center" width="140"><i><b><span style="color:#ffffff">{{Energy}}</span></b></i></td>
			<td class="header" align="center" width="140"><i><b><span style="color:#ffffff">{{Message}}</span></b></i></td>
		</tr>
		<tr class="header">
			<td class="header" align="center" width="140" data-resource="metal">{{{metal}}}</td>
			<td class="header" align="center" width="140" data-resource="crystal">{{{crystal}}}</td>
			<td class="header" align="center" width="140" data-resource="deuterium">{{{deuterium}}}</td>
			<td class="header" align="center" width="140" data-resource="energy">{{{energy}}}</td>
			<td class="header" align="center" width="140">{{#if new_messages}}<a href="index.php?page=messages">[ {{new_messages}} ]</a>{{/if}}{{^new_messages}}0{{/new_messages}}</td>
		</tr>
		</tbody>
		</table>
	</td>
</tr>
</tbody>
</table>
</center>
</div>
<script src="scripts/resources.js?v={{asset_v}}" defer></script>