<script nonce="{{csp_nonce}}">
function f(target_url, win_name) {
var new_win = window.open(target_url,win_name,'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0');
new_win.focus();
}
</script>
<center>
<table>
<tr>
<td></td>
<td>
<table width="519">
<form action="index.php?page=messages&amp;mode=delete" method="post"><table>
<tr>
<td></td>
<td>
<input name="messages" value="1" type="hidden">
<table width="519">
<tr>
	<th colspan="4">
		<select data-change="copy-selection" data-args="[&quot;deletemessages&quot;]" id="deletemessages2" name="deletemessages2">
			<option value="deletemarked">{{mess_deletemarked}}</option>
			<option value="deleteunmarked">{{mess_deleteunmarked}}</option>
			<option value="deleteall">{{mess_deleteall}}</option>
		</select><input value="{{mess_its_ok}}" type="submit">
	</th>
</tr><tr>
	<th style="color: rgb(242, 204, 74);" colspan="4"><input name="category" value="{{category}}" type="hidden"><input data-change="copy-checked" data-args="[&quot;fullreports&quot;]" id="fullreports2" name="fullreports2" type="checkbox">{{mess_partialreport}}</th>
</tr><tr>
	<th>{{mess_action}}</th>
	<th>{{mess_date}}</th>
	<th>{{mess_from}}</th>
	<th>{{mess_subject}}</th>
</tr>
{{#each messages}}
<tr>
	<input name="showmes{{id}}" type="hidden" value="1">
	<th><input name="delmes{{id}}" type="checkbox"></th>
	<th>{{date}}</th>
	<th>{{from}}</th>
	<th>{{subject}} {{#if answer}}<a href="index.php?page=messages&amp;mode=write&amp;id={{sender}}&amp;subject={{answer}}"><img src="{{../skin_path}}img/m.gif" alt="{{../mess_answer}}" border="0"></a>{{/if}}</th>
</tr><tr>
	<td{{#if background}} style="background-color: {{background}}; background-image: none;"{{/if}} class="b"> </td>
	<td{{#if background}} style="background-color: {{background}}; background-image: none;"{{/if}} colspan="3" class="b">{{{text}}}</td>
</tr>
{{/each}}
<tr>
	<th style="color: rgb(242, 204, 74);" colspan="4"><input data-change="copy-checked" data-args="[&quot;fullreports2&quot;]" id="fullreports" name="fullreports" type="checkbox">{{mess_partialreport}}</th>
</tr><tr>
	<th colspan="4">
		<select data-change="copy-selection" data-args="[&quot;deletemessages2&quot;]" id="deletemessages" name="deletemessages">
			<option value="deletemarked">{{mess_deletemarked}}</option>
			<option value="deleteunmarked">{{mess_deleteunmarked}}</option>
			<option value="deleteall">{{mess_deleteall}}</option>
		</select><input value="{{mess_its_ok}}" type="submit">
	</th>
</tr><tr>
	<td colspan="4"></td>
</tr>
</table>
</td>
</tr>
</table>
</form>
</td>
</table>
</center>
