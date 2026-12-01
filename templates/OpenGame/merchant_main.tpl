<form action="index.php?page=merchant" method="post">
<input type="hidden" name="action" value="2">
<br>
<table width="600">
<tr>
	<td class="c" colspan="10"><span style="color:#FFFFFF">{{mod_ma_title}}</span></td>
</tr><tr>
	<th colspan="10">{{mod_ma_type}} <select name="choix">
		<option value="metal">{{Metal}}</option>
		<option value="cristal">{{Crystal}}</option>
		<option value="deut">{{Deuterium}}</option>
	</select>
	<br>
	{{mod_ma_rates}}<br /><br />
	<input type="submit" value="{{mod_ma_button}}" /></th>
</tr>
</table>
</form>