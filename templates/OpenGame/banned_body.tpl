<br>
<table width="600" style="color:#FFFFFF">
<tr>
	<td class="c" colspan="5">{{ban_title}}</td>
</tr><tr>
	<th>{{ban_name}}</th>
	<th>{{ban_reason}}</th>
	<th>{{ban_from}}</th>
	<th>{{ban_to}}</th>
	<th>{{ban_by}}</th>
</tr>
{{#each bans}}<tr><td class="b"><center><b>{{who}}</b></center></td><td class="b"><center><b>{{theme}}</b></center></td><td class="b"><center><b>{{time}}</b></center></td><td class="b"><center><b>{{longer}}</b></center></td><td class="b"><center><b>{{author}}</b></center></td></tr>{{/each}}{{^bans}}<tr><th class="b" colspan="5">{{banned_none}}</th></tr>{{/bans}}{{#if count}}<tr><th class="b" colspan="5">Il y a {{count}} joueurs bannis</th></tr>{{/if}}
</table>