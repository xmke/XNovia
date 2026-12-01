<br>
<form action="index.php?page=lobby&mode=join&universe={{universe_id}}" method="post" accept-charset="UTF-8">
<table width="519">
<tr>
	<td class="c" colspan="2">{{lobby_join_title}} : {{universe_name}}</td>
</tr>
{{#error}}<tr><th colspan="2" style="color:red">{{error}}</th></tr>{{/error}}
<tr>
	<th>{{lobby_player_name}}</th>
	<th><input name="name" value="{{name}}" size="20" maxlength="20" required></th>
</tr><tr>
	<th>{{lobby_planet_name}}</th>
	<th><input name="planet" value="{{planet}}" size="20" maxlength="20" required></th>
</tr><tr>
	<th colspan="2"><label><input name="rules" type="checkbox"> {{lobby_accept_rules}}</label></th>
</tr><tr>
	<th colspan="2"><input type="submit" value="{{lobby_join}}"></th>
</tr>
</table>
</form>
<p><a href="index.php?page=lobby">{{lobby_back}}</a></p>
