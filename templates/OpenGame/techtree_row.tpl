<tr>
	<th class="l" width="40%">
	<table width="100%">
	<tr>
		<td style="background-color: transparent;" align="left"><a href="index.php?page=infos&gid={{tt_info}}">{{tt_name}}</a></td>
		<td style="background-color: transparent;" align="right">{{#tt_detail}}<a href="index.php?page=techdetails&amp;techid={{tt_detail}}">{{treeinfo}}</a>{{/tt_detail}}</td>
	</tr>
	</table>
	</th>
	<th class="l" width="60%">
	<table width="100%">
	<tr>
		<td style="background-color: transparent;" align="left">{{#required_list}}<font color="{{#met}}#00ff00{{/met}}{{^met}}#ff0000{{/met}}">{{name}} ({{level_label}} {{level}})</font><br>{{/required_list}}</td>
	</tr>
	</table>
	</th>
</tr>