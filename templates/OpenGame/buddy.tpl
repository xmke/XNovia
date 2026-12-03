<br>
<table width="519">
<tr>
	<td class="c" colspan="6">{{title}}</td>
</tr>
{{#if list}}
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
{{/if}}
{{#if requests}}{{#if has_rows}}
<tr>
	<td class="c"></td>
	<td class="c">{{User}}</td>
	<td class="c">{{Alliance}}</td>
	<td class="c">{{Coordinates}}</td>
	<td class="c">{{Text}}</td>
	<td class="c"></td>
</tr>
{{/if}}{{/if}}
{{#each rows}}
<tr>
	<th width="20">{{index}}</th>
	<th><a href="index.php?page=messages&amp;mode=write&amp;id={{id}}">{{username}}</a></th>
	<th>{{#if ally_id}}<a href="index.php?page=alliance&amp;mode=ainfo&amp;a={{ally_id}}">{{ally_name}}</a>{{/if}}</th>
	<th><a href="index.php?page=galaxy&amp;mode=3&amp;galaxy={{galaxy}}&amp;system={{system}}">{{galaxy}}:{{system}}:{{planet}}</a></th>
	<th>{{#if ../requests}}{{{text}}}{{else}}<font color="{{online_color}}">{{online_label}}</font>{{/if}}</th>
	<th>
		{{#if ../own}}<a href="index.php?page=buddy&amp;s=1&amp;bid={{buddy_id}}&amp;{{../csrf_query}}">{{../Delete_request}}</a>{{/if}}
		{{#if ../received}}<a href="index.php?page=buddy&amp;s=1&amp;bid={{buddy_id}}&amp;{{../csrf_query}}">{{../Ok}}</a><br/><a href="index.php?page=buddy&amp;a=1&amp;s=1&amp;bid={{buddy_id}}&amp;{{../csrf_query}}">{{../Reject}}</a>{{/if}}
		{{#if ../friend}}<a href="index.php?page=buddy&amp;s=1&amp;bid={{buddy_id}}&amp;{{../csrf_query}}">{{../Delete}}</a>{{/if}}
	</th>
</tr>
{{/each}}
{{^has_rows}}
<tr>
	<th colspan="6">{{There_is_no_request}}</th>
</tr>
{{/has_rows}}
{{#if requests}}
<tr>
	<td colspan="6" class="c"><a href="index.php?page=buddy">{{Back}}</a></td>
</tr>
{{/if}}
</table>
