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
		<th style="background-color: transparent;"><select name="who" data-change="submit">{{#who_options}}<option value="{{value}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/who_options}}</select></th>
		<th style="background-color: transparent;">&nbsp;{{stat_by}}&nbsp;</th>
		<th style="background-color: transparent;"><select name="type" data-change="submit">{{#type_options}}<option value="{{value}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/type_options}}</select></th>
		<th style="background-color: transparent;">&nbsp;{{stat_range}}&nbsp;</th>
		<th style="background-color: transparent;"><select name="range" data-change="submit">{{#range_options}}<option value="{{value}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/range_options}}</select></th>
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