<br>
<form action="index.php" method="get">
<input type="hidden" name="page" value="lobby/accounts">
<table width="900">
<tr><td class="c" colspan="2">{{lobby_accounts_title}} ({{total}})</td></tr>
<tr><th><input name="search" value="{{search}}" placeholder="{{lobby_search}}"></th><th><input type="submit" value="{{lobby_search}}"></th></tr>
</table>
</form>
<table width="900">
<tr>
	<th>#</th><th>{{lobby_account_name}}</th><th>{{lobby_email}}</th><th>{{lobby_created}}</th><th>{{lobby_last_login}}</th>
	<th>{{lobby_players}}</th><th>{{lobby_status}}</th><th></th>
</tr>
{{#accounts}}
<tr>
	<th>{{id}}</th>
	<th>{{username}}{{#lobby_admin}} <b>({{lobby_admin_flag}})</b>{{/lobby_admin}}</th>
	<th>{{email}}{{#verified}} &#10003;{{/verified}}</th>
	<th>{{register_time}}</th>
	<th>{{last_login}}<br>{{last_ip}}</th>
	<th>{{players}}</th>
	<th>{{#banned}}<span style="color:red">{{lobby_banned}} &rarr; {{banned_until}}</span><br>{{ban_reason}}{{/banned}}</th>
	<th>{{^self}}
		{{#banned}}<form action="index.php?page=lobby/accounts" method="post"><input type="hidden" name="id" value="{{id}}"><input type="hidden" name="action" value="unban"><input type="submit" value="{{lobby_unban}}"></form>{{/banned}}
		{{^banned}}<form action="index.php?page=lobby/accounts" method="post"><input type="hidden" name="id" value="{{id}}"><input type="hidden" name="action" value="ban"><input name="days" type="number" min="0" max="3650" value="0" title="{{lobby_ban_days}}" style="width:4em"> <input name="reason" maxlength="255" placeholder="{{lobby_ban_reason}}" style="width:8em"> <input type="submit" value="{{lobby_ban}}"></form>{{/banned}}
		<form action="index.php?page=lobby/accounts" method="post"><input type="hidden" name="id" value="{{id}}">{{#lobby_admin}}<input type="hidden" name="action" value="unadmin"><input type="submit" value="{{lobby_remove_admin}}">{{/lobby_admin}}{{^lobby_admin}}<input type="hidden" name="action" value="admin"><input type="submit" value="{{lobby_make_admin}}">{{/lobby_admin}}</form>
	{{/self}}</th>
</tr>
{{/accounts}}
</table>
<p>{{#previous}}<a href="index.php?page=lobby/accounts&search={{search}}&p={{previous}}">&laquo;</a>{{/previous}} {{page_number}} / {{pages}} {{#next}}<a href="index.php?page=lobby/accounts&search={{search}}&p={{next}}">&raquo;</a>{{/next}}</p>
<p><a href="index.php?page=lobby">{{lobby_back}}</a></p>
