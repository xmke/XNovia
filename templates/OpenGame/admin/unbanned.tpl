<br><br>
<h2>{{adm_unban_title}}</h2>
<form action="index.php?page=admin/unbanned&mode=change" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="409" style="color:#FFFFFF">
<tbody>
<tr>
	<td class="c" colspan="2">{{adm_unban_player}}</td>
</tr>
<tr>
	<th width="129">{{Name}}</th>
	<th width="268"><input name="nam" maxlength="80" size="25" value="" type="text">
</th>
</tr>
<tr>
	<th colspan="2"><input value="{{adm_unban_button}}" type="submit"></th>
</tr>
<tr>
</tr>
</tbody>
</table>
</form>