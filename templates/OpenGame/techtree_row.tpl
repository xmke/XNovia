<tr>
	<th class="l" width="40%">
	<table width="100%">
	<tr>
		<td style="background-color: transparent;" align="left"><a href="index.php?page=infos&gid={{tt_info}}">{{tt_name}}</a></td>
		<td style="background-color: transparent;" align="right">{{#if tt_detail}}<a href="index.php?page=techdetails&amp;techid={{tt_detail}}">{{treeinfo}}</a>{{/if}}</td>
	</tr>
	</table>
	</th>
	<th class="l" width="60%">
	<table width="100%">
	<tr>
		<td style="background-color: transparent;" align="left">{{#each required_list}}<font color="{{#if met}}#00ff00{{/if}}{{^met}}#ff0000{{/met}}">{{name}} ({{level_label}} {{level}})</font><br>{{/each}}</td>
	</tr>
	</table>
	</th>
</tr>