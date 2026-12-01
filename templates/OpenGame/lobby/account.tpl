<br>
<table width="519">
<tr><td class="c" colspan="2">{{lobby_account_title}} : {{account_name}}</td></tr>
{{#notice}}<tr><th colspan="2" style="color:lime">{{notice}}</th></tr>{{/notice}}
{{#error}}<tr><th colspan="2" style="color:red">{{error}}</th></tr>{{/error}}
</table>
<br>
<form action="index.php?page=lobby/account" method="post">
<input type="hidden" name="action" value="language">
<table width="519">
<tr><td class="c" colspan="2">{{lobby_language}}</td></tr>
<tr>
	<th><select name="language">{{#language_options}}<option value="{{code}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/language_options}}</select></th>
	<th><input type="submit" value="{{lobby_save}}"></th>
</tr>
</table>
</form>
<br>
<form action="index.php?page=lobby/account" method="post">
<input type="hidden" name="action" value="email">
<table width="519">
<tr><td class="c" colspan="2">{{lobby_email}}</td></tr>
<tr>
	<th>{{lobby_email_current}}</th>
	<th>{{email}} &mdash; {{#email_verified}}{{lobby_email_verified}}{{/email_verified}}{{^email_verified}}<a href="index.php?page=verify-email">{{lobby_email_verify}}</a>{{/email_verified}}</th>
</tr><tr>
	<th>{{lobby_email_new}}</th><th><input name="email" type="email" maxlength="64" required></th>
</tr><tr>
	<th>{{lobby_current_password}}</th><th><input name="current_password" type="password" autocomplete="current-password" required></th>
</tr><tr>
	<th colspan="2"><input type="submit" value="{{lobby_save}}"></th>
</tr>
</table>
</form>
<br>
<form action="index.php?page=lobby/account" method="post">
<input type="hidden" name="action" value="password">
<table width="519">
<tr><td class="c" colspan="2">{{lobby_password}}</td></tr>
<tr>
	<th>{{lobby_current_password}}</th><th><input name="current_password" type="password" autocomplete="current-password" required></th>
</tr><tr>
	<th>{{lobby_new_password}}</th><th><input name="new_password" type="password" minlength="8" autocomplete="new-password" required></th>
</tr><tr>
	<th>{{lobby_confirm_password}}</th><th><input name="confirm_password" type="password" minlength="8" autocomplete="new-password" required></th>
</tr><tr>
	<th colspan="2"><input type="submit" value="{{lobby_save}}"></th>
</tr>
</table>
</form>
<br>
<form action="index.php?page=lobby/account" method="post">
<input type="hidden" name="action" value="delete">
<table width="519">
<tr><td class="c" colspan="2">{{lobby_delete_account}}</td></tr>
<tr><th colspan="2">{{lobby_delete_warning}}</th></tr>
<tr>
	<th>{{lobby_current_password}}</th><th><input name="current_password" type="password" autocomplete="current-password" required></th>
</tr><tr>
	<th colspan="2"><label><input name="confirm" type="checkbox"> {{lobby_delete_confirm}}</label></th>
</tr><tr>
	<th colspan="2"><input type="submit" value="{{lobby_delete_account}}"></th>
</tr>
</table>
</form>
<p><a href="index.php?page=lobby">{{lobby_back}}</a></p>
