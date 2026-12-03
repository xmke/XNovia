<center>
<form action="{{goto}}" method="post">
<table width="519">
<tr>
	<td class="c" colspan="2">{{{title}}}</td>
</tr><tr>
{{#two_lines}}
	<th colspan="2">{{{message}}}</th>
</tr><tr>
	<th colspan="2" align="center"><input type="submit" value="{{button}}"></th>
{{/two_lines}}
{{^two_lines}}
	<th colspan="2">{{{message}}}<input type="submit" value="{{button}}"></th>
{{/two_lines}}
</tr>
</table>
</form>
</center>
