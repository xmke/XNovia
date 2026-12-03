<center>
<br><br>
<table border="0" cellpadding="0" cellspacing="1" width="750">
<tbody>
<tr height="20" valign="left">
	<td class="c" colspan="{{mount}}">{{imperium_vision}}</td>
</tr><tr height="75">
	<th width="75"></th>
	{{#each planets}}<th style="padding: 20px;"><a href="index.php?page=overview&amp;cp={{p_id}}&amp;re=0"><img src="{{../skin_path}}planeten/small/s_{{p_image}}.jpg" border="0" height="71" width="75"></a></th>{{/each}}
</tr><tr height="20">
	<th width="75">{{name}}</th>
	{{#each planets}}<th width="75">{{p_name}}</th>{{/each}}
</tr><tr height="20">
	<th width="75">{{coordinates}}</th>
	{{#each planets}}<th width="75">[<a href="index.php?page=galaxy&amp;mode=3&amp;galaxy={{p_galaxy}}&amp;system={{p_system}}">{{p_galaxy}}:{{p_system}}:{{p_planet}}</a>]</th>{{/each}}
</tr><tr height="20">
	<th width="75">{{fields}}</th>
	{{#each planets}}<th width="75">{{p_fields}}</th>{{/each}}
</tr><tr height="20">
	<td class="c" colspan="{{mount}}" align="left">{{resources}}</td>
</tr>
{{#each resources_rows}}<tr height="20">
	<th width="75">{{label}}</th>
	{{#each cells}}<th width="75">{{#if link}}<a href="index.php?page=resources&amp;cp={{p_id}}&amp;re=0&amp;planettype={{p_type}}">{{amount}}</a> / {{/if}}{{^link}}{{amount}} / {{/link}}{{rate}}</th>{{/each}}
</tr>{{/each}}
{{#each sections}}<tr height="20">
	<td class="c" colspan="{{../mount}}" align="left">{{title}}</td>
</tr>
{{#each elements}}<tr><th width="75">{{element}}</th>{{#each cells}}<th width="75">{{#if value}}<a href="index.php?page=buildings{{../../mode}}&amp;cp={{p_id}}&amp;re=0&amp;planettype={{p_type}}">{{value}}</a>{{/if}}{{^value}}-{{/value}}</th>{{/each}}</tr>
{{/each}}{{/each}}
</tbody>
</table>
</center>
