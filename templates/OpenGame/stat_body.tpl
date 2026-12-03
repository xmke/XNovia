<br>
<center>
<form method="post">
<table width="519">
<tr>
	<td class="c">{{stat_title}}: {{stat_date}}</td>
</tr><tr>
	<th align="center">
	<table>
	<tr>
		<th width="8%" style="background-color: transparent;">&nbsp;</th>
		<th style="background-color: transparent;">{{stat_show}}&nbsp;</th>
		<th style="background-color: transparent;"><select name="who" data-change="submit">{{#each who_options}}<option value="{{value}}"{{#if selected}} selected{{/if}}>{{label}}</option>{{/each}}</select></th>
		<th style="background-color: transparent;">&nbsp;{{stat_by}}&nbsp;</th>
		<th style="background-color: transparent;"><select name="type" data-change="submit">{{#each type_options}}<option value="{{value}}"{{#if selected}} selected{{/if}}>{{label}}</option>{{/each}}</select></th>
		<th style="background-color: transparent;">&nbsp;{{stat_range}}&nbsp;</th>
		<th style="background-color: transparent;"><select name="range" data-change="submit">{{#each range_options}}<option value="{{value}}"{{#if selected}} selected{{/if}}>{{label}}</option>{{/each}}</select></th>
		<th width="8%" style="background-color: transparent;">&nbsp;</th>
	</tr>
	</table>
	</th>
</tr>
</table>
</form>
<table width="519">
{{{stat_header}}}
{{{stat_values}}}
</table>
</center>