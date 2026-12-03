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
				{{#planetlist}}
					<option {{#currentSelectedPlanet}}selected="selected"{{/currentSelectedPlanet}} value="index.php?page={{current_page}}&amp;cp={{id}}&amp;re=0">{{name}} [{{galaxy}}:{{system}}:{{planet}}]</option>
				{{/planetlist}}

				</select>
			</td>
		</tr>
		</tbody>
		</table>
		</center>
	</td>
	<td class="header">
		<table style="width: 508px;" class="header" id="resources" padding-right="30" border="0" cellpadding="0" cellspacing="0">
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
			<td class="header" align="center" width="140">{{{metal}}}</td>
			<td class="header" align="center" width="140">{{{crystal}}}</td>
			<td class="header" align="center" width="140">{{{deuterium}}}</td>
			<td class="header" align="center" width="140">{{{energy}}}</td>
			<td class="header" align="center" width="140">{{#new_messages}}<a href="index.php?page=messages">[ {{new_messages}} ]</a>{{/new_messages}}{{^new_messages}}0{{/new_messages}}</td>
		</tr>
		</tbody>
		</table>
	</td>
</tr>
</tbody>
</table>
</center>
</div>