<center>
<br><br>
<table border="0" cellpadding="0" cellspacing="1" width="750">
<tbody>
<tr height="20" valign="left">
	<td class="c" colspan="{{mount}}">{{imperium_vision}}</td>
</tr><tr height="75">
	<th width="75"></th>
	{{#planets}}<th style="padding: 20px;"><a href="index.php?page=overview&amp;cp={{p_id}}&amp;re=0"><img src="{{skin_path}}planeten/small/s_{{p_image}}.jpg" border="0" height="71" width="75"></a></th>{{/planets}}
</tr><tr height="20">
	<th width="75">{{name}}</th>
	{{#planets}}<th width="75">{{p_name}}</th>{{/planets}}
</tr><tr height="20">
	<th width="75">{{coordinates}}</th>
	{{#planets}}<th width="75">[<a href="index.php?page=galaxy&amp;mode=3&amp;galaxy={{p_galaxy}}&amp;system={{p_system}}">{{p_galaxy}}:{{p_system}}:{{p_planet}}</a>]</th>{{/planets}}
</tr><tr height="20">
	<th width="75">{{fields}}</th>
	{{#planets}}<th width="75">{{p_fields}}</th>{{/planets}}
</tr><tr height="20">
	<td class="c" colspan="{{mount}}" align="left">{{resources}}</td>
</tr>
{{#resources_rows}}<tr height="20">
	<th width="75">{{label}}</th>
	{{#cells}}<th width="75">{{#link}}<a href="index.php?page=resources&amp;cp={{p_id}}&amp;re=0&amp;planettype={{p_type}}">{{amount}}</a> / {{/link}}{{^link}}{{amount}} / {{/link}}{{rate}}</th>{{/cells}}
</tr>{{/resources_rows}}
{{#sections}}<tr height="20">
	<td class="c" colspan="{{mount}}" align="left">{{title}}</td>
</tr>
{{#elements}}<tr><th width="75">{{element}}</th>{{#cells}}<th width="75">{{#value}}<a href="index.php?page=buildings{{mode}}&amp;cp={{p_id}}&amp;re=0&amp;planettype={{p_type}}">{{value}}</a>{{/value}}{{^value}}-{{/value}}</th>{{/cells}}</tr>
{{/elements}}{{/sections}}
</tbody>
</table>
</center>
