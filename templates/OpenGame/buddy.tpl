<br>
<table width="519">
<tr>
	<td class="c" colspan="6">{{title}}</td>
</tr>
{{#list}}
<tr>
	<th colspan="6"><a href="index.php?page=buddy&amp;a=1">{{Requests}}</a></th>
</tr><tr>
	<th colspan="6"><a href="index.php?page=buddy&amp;a=1&amp;e=1">{{My_requests}}</a></th>
</tr><tr>
	<td class="c"></td>
	<td class="c">{{Name}}</td>
	<td class="c">{{Alliance}}</td>
	<td class="c">{{Coordinates}}</td>
	<td class="c">{{Position}}</td>
	<td class="c"></td>
</tr>
{{/list}}
{{#requests}}{{#has_rows}}
<tr>
	<td class="c"></td>
	<td class="c">{{User}}</td>
	<td class="c">{{Alliance}}</td>
	<td class="c">{{Coordinates}}</td>
	<td class="c">{{Text}}</td>
	<td class="c"></td>
</tr>
{{/has_rows}}{{/requests}}
{{#rows}}
<tr>
	<th width="20">{{index}}</th>
	<th><a href="index.php?page=messages&amp;mode=write&amp;id={{id}}">{{username}}</a></th>
	<th>{{#ally_id}}<a href="index.php?page=alliance&amp;mode=ainfo&amp;a={{ally_id}}">{{ally_name}}</a>{{/ally_id}}</th>
	<th><a href="index.php?page=galaxy&amp;mode=3&amp;galaxy={{galaxy}}&amp;system={{system}}">{{galaxy}}:{{system}}:{{planet}}</a></th>
	<th>{{#requests}}{{{text}}}{{/requests}}{{^requests}}<font color="{{online_color}}">{{online_label}}</font>{{/requests}}</th>
	<th>
		{{#own}}<a href="index.php?page=buddy&amp;s=1&amp;bid={{buddy_id}}&amp;{{csrf_query}}">{{Delete_request}}</a>{{/own}}
		{{#received}}<a href="index.php?page=buddy&amp;s=1&amp;bid={{buddy_id}}&amp;{{csrf_query}}">{{Ok}}</a><br/><a href="index.php?page=buddy&amp;a=1&amp;s=1&amp;bid={{buddy_id}}&amp;{{csrf_query}}">{{Reject}}</a>{{/received}}
		{{#friend}}<a href="index.php?page=buddy&amp;s=1&amp;bid={{buddy_id}}&amp;{{csrf_query}}">{{Delete}}</a>{{/friend}}
	</th>
</tr>
{{/rows}}
{{^has_rows}}
<tr>
	<th colspan="6">{{There_is_no_request}}</th>
</tr>
{{/has_rows}}
{{#requests}}
<tr>
	<td colspan="6" class="c"><a href="index.php?page=buddy">{{Back}}</a></td>
</tr>
{{/requests}}
</table>
