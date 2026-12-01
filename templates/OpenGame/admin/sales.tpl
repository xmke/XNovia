<br>
<form action="index.php?page=admin/sales" method="post">
<table width="600">
<tr>
	<td class="c" colspan="2">{{adm_sales_title}}</td>
</tr>
<tr>
	<th colspan="2" style="text-align:left">{{explain}}</th>
</tr>
{{#saved}}
<tr>
	<th colspan="2"><span style="color:lime">{{adm_sales_saved}}</span></th>
</tr>
{{/saved}}
{{#groups}}
<tr>
	<td class="c">{{title}}</td><td class="c">{{adm_sales_discount}}</td>
</tr>
{{#rows}}
<tr>
	<th style="text-align:left">{{#active}}<span style="color:#ffd700">{{/active}}{{name}}{{#active}}</span>{{/active}}</th>
	<th><input type="number" name="sale[{{key}}]" value="{{discount}}" min="0" max="{{max}}" step="1" size="4"> %</th>
</tr>
{{/rows}}
{{/groups}}
<tr>
	<th colspan="2">
		<input type="submit" value="{{adm_sales_save}}">
		<input type="submit" name="reset" value="{{adm_sales_reset}}">
	</th>
</tr>
</table>
</form>
