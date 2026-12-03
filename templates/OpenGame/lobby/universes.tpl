<link rel="stylesheet" href="css/lobby.css?v={{asset_v}}">
<div class="lobby">
	<header class="lobby-hero is-compact">
		<nav class="lobby-nav"><a href="index.php?page=lobby">&laquo; {{lobby_back}}</a></nav>
		<div class="lobby-hero-text"><h1>{{lobby_universes_title}}</h1></div>
	</header>
	<section class="lobby-panel">
		<div class="lobby-strip">{{lobby_universes_title}}</div>
		<table class="lobby-table">
			<thead><tr>
				<th>#</th><th>{{lobby_universe_name}}</th><th>{{lobby_created}}</th><th>{{lobby_opens_at}}</th>
				<th class="is-num">{{lobby_players}}</th><th>{{lobby_registration}}</th><th></th>
			</tr></thead>
			<tbody>
			{{#universes}}
			<tr>
				<td>{{id}}</td><td><b>{{name}}</b></td><td>{{created_at}}</td><td>{{opens_at}}</td><td class="is-num">{{players}}</td>
				<td>{{#archived}}<span class="lobby-badge is-archived">{{lobby_archived}}</span>{{/archived}}{{^archived}}{{#not_open_yet}}<span class="lobby-badge is-pending">{{lobby_not_open_yet}}</span>{{/not_open_yet}}{{^not_open_yet}}{{#registration_open}}<span class="lobby-badge is-open">{{lobby_open}}</span>{{/registration_open}}{{^registration_open}}<span class="lobby-badge is-closed">{{lobby_closed}}</span>{{/registration_open}}{{/not_open_yet}}{{/archived}}</td>
				<td><a class="lobby-btn is-small is-ghost" href="index.php?page=lobby/universes&id={{id}}">{{lobby_edit}}</a></td>
			</tr>
			{{/universes}}
			</tbody>
		</table>
		<div class="lobby-panel-actions"><a class="lobby-btn" href="index.php?page=lobby/universes&mode=new">+ {{lobby_new_universe}}</a></div>
	</section>
	{{#editing}}
	<div class="lobby-panels">
		<form class="lobby-panel" action="index.php?page=lobby/universes" method="post" accept-charset="UTF-8">
			<input type="hidden" name="id" value="{{id}}">
			<div class="lobby-strip">{{#is_new}}{{lobby_new_universe}}{{/is_new}}{{^is_new}}{{lobby_edit}} : {{name}}{{/is_new}}</div>
			<div class="lobby-panel-body">
				{{#error}}<p class="lobby-alert"><b>{{error}}</b></p>{{/error}}
				{{#archived}}<p class="lobby-warn">{{lobby_archived_readonly}}</p>{{/archived}}
				<label class="lobby-field"><span>{{lobby_universe_name}}</span><input name="name" value="{{name}}" maxlength="64" required></label>
				<label class="lobby-field"><span>{{lobby_opens_at}}</span><input name="opens_at" type="datetime-local" value="{{opens_at}}"></label>
				<label class="lobby-field"><span>{{lobby_registration_open}}</span><span><input name="registration_open" type="checkbox"{{#registration_open}} checked{{/registration_open}}></span></label>
				<h3 class="lobby-group-title">{{general_title}}</h3>
				{{#fields}}
				<label class="lobby-field"><span>{{label}}</span>{{#switch}}<span><input name="{{name}}" type="checkbox"{{#checked}} checked{{/checked}}></span>{{/switch}}{{^switch}}<input name="{{name}}" type="number" min="{{min}}" max="{{max}}" value="{{value}}" required>{{/switch}}</label>
				{{/fields}}
				{{#feature_groups}}
				<details class="lobby-group">
					<summary>{{title}}</summary>
					<p class="lobby-muted">{{description}}</p>
					{{#fields}}
					<label class="lobby-field"><span>{{label}}</span>{{#switch}}<span><input name="{{name}}" type="checkbox"{{#checked}} checked{{/checked}}></span>{{/switch}}{{^switch}}<input name="{{name}}" type="number" min="{{min}}" max="{{max}}" value="{{value}}" title="{{default}}" required>{{/switch}}</label>
					{{/fields}}
				</details>
				{{/feature_groups}}
			</div>
			{{^archived}}<div class="lobby-panel-actions"><input class="lobby-btn" type="submit" value="{{lobby_save}}"></div>{{/archived}}
		</form>
		{{^is_new}}{{^archived}}
		<form class="lobby-panel is-danger" action="index.php?page=lobby/universes" method="post">
			<input type="hidden" name="id" value="{{id}}">
			<input type="hidden" name="action" value="archive">
			<div class="lobby-strip">{{lobby_archive}}</div>
			<div class="lobby-panel-body">
				<p class="lobby-warn">{{lobby_archive_warning}}</p>
				<label class="lobby-check"><input name="confirm" type="checkbox"> {{lobby_archive_confirm}}</label>
			</div>
			<div class="lobby-panel-actions"><input class="lobby-btn is-danger" type="submit" value="{{lobby_archive}}"></div>
		</form>
		{{/archived}}{{/is_new}}
	</div>
	{{/editing}}
</div>
