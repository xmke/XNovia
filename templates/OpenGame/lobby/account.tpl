<link rel="stylesheet" href="css/lobby.css?v={{asset_v}}">
<div class="lobby">
	<header class="lobby-hero is-compact">
		<nav class="lobby-nav"><a href="index.php?page=lobby">&laquo; {{lobby_back}}</a></nav>
		<div class="lobby-hero-text"><h1>{{lobby_account_title}}<small>{{account_name}}</small></h1></div>
	</header>
	{{#notice}}<p class="lobby-ok">{{notice}}</p>{{/notice}}
	{{#error}}<p class="lobby-error">{{error}}</p>{{/error}}
	<div class="lobby-panels">
		<form class="lobby-panel" action="index.php?page=lobby/account" method="post">
			<input type="hidden" name="action" value="language">
			<div class="lobby-strip">{{lobby_language}}</div>
			<div class="lobby-panel-body">
				<label class="lobby-field"><span>{{lobby_language}}</span><select name="language">{{#language_options}}<option value="{{code}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/language_options}}</select></label>
			</div>
			<div class="lobby-panel-actions"><input class="lobby-btn" type="submit" value="{{lobby_save}}"></div>
		</form>

		<form class="lobby-panel" action="index.php?page=lobby/account" method="post">
			<input type="hidden" name="action" value="email">
			<div class="lobby-strip">{{lobby_email}}</div>
			<div class="lobby-panel-body">
				<div class="lobby-field"><span>{{lobby_email_current}}</span><span>{{email}} &mdash; {{#email_verified}}<b class="lobby-badge is-open">{{lobby_email_verified}}</b>{{/email_verified}}{{^email_verified}}<a href="index.php?page=verify-email">{{lobby_email_verify}}</a>{{/email_verified}}</span></div>
				<label class="lobby-field"><span>{{lobby_email_new}}</span><input name="email" type="email" maxlength="64" required></label>
				<label class="lobby-field"><span>{{lobby_current_password}}</span><input name="current_password" type="password" autocomplete="current-password" required></label>
			</div>
			<div class="lobby-panel-actions"><input class="lobby-btn" type="submit" value="{{lobby_save}}"></div>
		</form>

		<form class="lobby-panel" action="index.php?page=lobby/account" method="post">
			<input type="hidden" name="action" value="password">
			<div class="lobby-strip">{{lobby_password}}</div>
			<div class="lobby-panel-body">
				<label class="lobby-field"><span>{{lobby_current_password}}</span><input name="current_password" type="password" autocomplete="current-password" required></label>
				<label class="lobby-field"><span>{{lobby_new_password}}</span><input name="new_password" type="password" minlength="8" autocomplete="new-password" required></label>
				<label class="lobby-field"><span>{{lobby_confirm_password}}</span><input name="confirm_password" type="password" minlength="8" autocomplete="new-password" required></label>
			</div>
			<div class="lobby-panel-actions"><input class="lobby-btn" type="submit" value="{{lobby_save}}"></div>
		</form>

		<form class="lobby-panel is-danger" action="index.php?page=lobby/account" method="post">
			<input type="hidden" name="action" value="delete">
			<div class="lobby-strip">{{lobby_delete_account}}</div>
			<div class="lobby-panel-body">
				<p class="lobby-warn">{{lobby_delete_warning}}</p>
				<label class="lobby-field"><span>{{lobby_current_password}}</span><input name="current_password" type="password" autocomplete="current-password" required></label>
				<label class="lobby-check"><input name="confirm" type="checkbox"> {{lobby_delete_confirm}}</label>
			</div>
			<div class="lobby-panel-actions"><input class="lobby-btn is-danger" type="submit" value="{{lobby_delete_account}}"></div>
		</form>
	</div>
</div>
