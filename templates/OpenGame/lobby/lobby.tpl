<br>
<table width="760">
<tr>
	<td class="c" colspan="2"><h1>{{lobby_title}}</h1></td>
</tr><tr>
	<th style="text-align:left">{{lobby_welcome}} <b>{{account_name}}</b></th>
	<th style="text-align:right">
		<a href="index.php?page=lobby/account">{{lobby_my_account}}</a>
		{{#lobby_admin}} | <a href="index.php?page=lobby/universes">{{lobby_admin_universes}}</a> | <a href="index.php?page=lobby/accounts">{{lobby_admin_accounts}}</a>{{/lobby_admin}}
		| <a href="index.php?page=logout&{{logout_query}}">{{lobby_logout}}</a>
	</th>
</tr>
</table>
{{#notice}}<p class="lobby-notice"><b>{{notice}}</b></p>{{/notice}}
{{#no_universe}}<p>{{lobby_no_universe}}</p>{{/no_universe}}
{{#universes}}
<br>
<table width="760" class="lobby-universe{{#current}} lobby-current{{/current}}">
<tr>
	<td class="c" colspan="4">{{name}}{{#current}} &mdash; {{lobby_current}}{{/current}}{{#archived}} &mdash; {{lobby_archived}} {{archived_at}}{{/archived}}</td>
</tr><tr>
	<th>{{lobby_speed}}</th><th>x {{game_speed}}</th>
	<th>{{lobby_fleet_speed}}</th><th>x {{fleet_speed}}</th>
</tr><tr>
	<th>{{lobby_resources}}</th><th>x {{resources}}</th>
	<th>{{lobby_size}}</th><th>{{size}}</th>
</tr><tr>
	<th>{{lobby_players}}</th><th>{{players}} ({{online}} {{lobby_online}})</th>
	<th>{{lobby_registration}}</th><th>{{#registration_open}}{{lobby_open}}{{/registration_open}}{{^registration_open}}{{lobby_closed}}{{/registration_open}}{{#opens_at}}<br>{{lobby_opens_at}} {{opens_at}}{{/opens_at}}</th>
</tr>
{{#player}}
<tr>
	<th>{{lobby_my_player}}</th><th><b>{{username}}</b>{{#banned}} ({{lobby_banned}}){{/banned}}{{#leaving}} ({{lobby_leaving}}){{/leaving}}</th>
	<th>{{lobby_rank}}</th><th>{{#rank}}{{rank}} &mdash; {{/rank}}{{points}} {{lobby_points}}</th>
</tr><tr>
	<th>{{lobby_news}}</th>
	<th colspan="2">{{messages}} {{lobby_unread_messages}}{{#attacks}} &mdash; <span style="color:red"><b>{{attacks}} {{lobby_incoming_attacks}}</b></span>{{/attacks}}</th>
	<th>{{#can_enter}}<form action="index.php?page=lobby&mode=enter" method="post"><input type="hidden" name="universe" value="{{id}}"><input type="submit" value="{{lobby_enter}}"></form>{{/can_enter}}{{^can_enter}}{{lobby_not_open_yet}}{{/can_enter}}</th>
</tr>
{{/player}}
{{#can_join}}
<tr><th colspan="4"><a href="index.php?page=lobby&mode=join&universe={{id}}">{{lobby_join}}</a></th></tr>
{{/can_join}}
{{#archived}}
<tr><th colspan="4"><a href="index.php?page=lobby&mode=ranking&universe={{id}}">{{lobby_final_ranking}}</a></th></tr>
{{/archived}}
</table>
{{/universes}}
