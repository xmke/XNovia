<br>
<table width="760">
<tr><td class="c" colspan="7">{{lobby_universes_title}}</td></tr>
<tr>
	<th>#</th><th>{{lobby_universe_name}}</th><th>{{lobby_created}}</th><th>{{lobby_opens_at}}</th>
	<th>{{lobby_players}}</th><th>{{lobby_registration}}</th><th></th>
</tr>
{{#universes}}
<tr>
	<th>{{id}}</th><th>{{name}}</th><th>{{created_at}}</th><th>{{opens_at}}</th><th>{{players}}</th>
	<th>{{#archived}}{{lobby_archived}}{{/archived}}{{^archived}}{{#registration_open}}{{lobby_open}}{{/registration_open}}{{^registration_open}}{{lobby_closed}}{{/registration_open}}{{/archived}}</th>
	<th><a href="index.php?page=lobby/universes&id={{id}}">{{lobby_edit}}</a></th>
</tr>
{{/universes}}
<tr><th colspan="7"><a href="index.php?page=lobby/universes&mode=new">{{lobby_new_universe}}</a></th></tr>
</table>
{{#editing}}
<br>
<form action="index.php?page=lobby/universes" method="post" accept-charset="UTF-8">
<input type="hidden" name="id" value="{{id}}">
<table width="519">
<tr><td class="c" colspan="2">{{#is_new}}{{lobby_new_universe}}{{/is_new}}{{^is_new}}{{lobby_edit}} : {{name}}{{/is_new}}</td></tr>
{{#error}}<tr><th colspan="2" style="color:red">{{error}}</th></tr>{{/error}}
{{#archived}}<tr><th colspan="2">{{lobby_archived_readonly}}</th></tr>{{/archived}}
<tr><th>{{lobby_universe_name}}</th><th><input name="name" value="{{name}}" maxlength="64" required></th></tr>
<tr><th>{{lobby_opens_at}}</th><th><input name="opens_at" type="datetime-local" value="{{opens_at}}"></th></tr>
<tr><th>{{lobby_registration_open}}</th><th><input name="registration_open" type="checkbox"{{#registration_open}} checked{{/registration_open}}></th></tr>
{{#fields}}
<tr>
	<th>{{label}}</th>
	<th>{{#switch}}<input name="{{name}}" type="checkbox"{{#checked}} checked{{/checked}}>{{/switch}}{{^switch}}<input name="{{name}}" type="number" min="{{min}}" max="{{max}}" value="{{value}}" required>{{/switch}}</th>
</tr>
{{/fields}}
{{^archived}}<tr><th colspan="2"><input type="submit" value="{{lobby_save}}"></th></tr>{{/archived}}
</table>
</form>
{{^is_new}}{{^archived}}
<br>
<form action="index.php?page=lobby/universes" method="post">
<input type="hidden" name="id" value="{{id}}">
<input type="hidden" name="action" value="archive">
<table width="519">
<tr><td class="c" colspan="2">{{lobby_archive}}</td></tr>
<tr><th colspan="2">{{lobby_archive_warning}}</th></tr>
<tr><th><label><input name="confirm" type="checkbox"> {{lobby_archive_confirm}}</label></th><th><input type="submit" value="{{lobby_archive}}"></th></tr>
</table>
</form>
{{/archived}}{{/is_new}}
{{/editing}}
<p><a href="index.php?page=lobby">{{lobby_back}}</a></p>
