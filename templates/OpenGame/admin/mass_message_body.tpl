<br><br>
<form action="index.php?page=admin/mass_message&mode=change" method="post">
<table width="519">
<tbody>
<tr>
	<td class="c" colspan="2">{{adm_mass_title}}</td>
</tr><tr>
	<th>{{adm_mass_subject}}</th>
	<th><input name="message_subject" maxlength="100" size="20" value="" type="text"></th>
</tr><tr>
	<th>{{adm_mass_text}} (<span id="cntChars">0</span> / 5000 {{adm_mass_characters}})</th>
	<th><textarea name="message_text" cols="40" rows="10" size="100">{{adm_mass_default}}</textarea></th>
</tr><tr>
	<th colspan="2"><input value="{{sys_send}}" type="submit"></th>
</tr>
</tbody>
</table>
</form>