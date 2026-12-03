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
			{{#each universes}}
			<tr>
				<td>{{id}}</td><td><b>{{name}}</b></td><td>{{created_at}}</td><td>{{opens_at}}</td><td class="is-num">{{players}}</td>
				<td>{{#if archived}}<span class="lobby-badge is-archived">{{../lobby_archived}}</span>{{/if}}{{^archived}}{{#if not_open_yet}}<span class="lobby-badge is-pending">{{../lobby_not_open_yet}}</span>{{/if}}{{^not_open_yet}}{{#if registration_open}}<span class="lobby-badge is-open">{{../lobby_open}}</span>{{/if}}{{^registration_open}}<span class="lobby-badge is-closed">{{../lobby_closed}}</span>{{/registration_open}}{{/not_open_yet}}{{/archived}}</td>
				<td><a class="lobby-btn is-small is-ghost" href="index.php?page=lobby/universes&id={{id}}">{{../lobby_edit}}</a></td>
			</tr>
			{{/each}}
			</tbody>
		</table>
		<div class="lobby-panel-actions"><a class="lobby-btn" href="index.php?page=lobby/universes&mode=new">+ {{lobby_new_universe}}</a></div>
	</section>
	{{#with editing}}
	<div class="lobby-panels">
		<form class="lobby-panel" action="index.php?page=lobby/universes" method="post" accept-charset="UTF-8">
			<input type="hidden" name="id" value="{{id}}">
			<div class="lobby-strip">{{#if is_new}}{{../lobby_new_universe}}{{/if}}{{^is_new}}{{../lobby_edit}} : {{name}}{{/is_new}}</div>
			<div class="lobby-panel-body">
				{{#if error}}<p class="lobby-alert"><b>{{error}}</b></p>{{/if}}
				{{#if archived}}<p class="lobby-warn">{{../lobby_archived_readonly}}</p>{{/if}}
				<label class="lobby-field"><span>{{../lobby_universe_name}}</span><input name="name" value="{{name}}" maxlength="64" required></label>
				<label class="lobby-field"><span>{{../lobby_opens_at}}</span><input name="opens_at" type="datetime-local" value="{{opens_at}}"></label>
				<label class="lobby-field"><span>{{../lobby_registration_open}}</span><span><input name="registration_open" type="checkbox"{{#if registration_open}} checked{{/if}}></span></label>
				<h3 class="lobby-group-title">{{general_title}}</h3>
				{{#each fields}}
				<label class="lobby-field"><span>{{label}}</span>{{#if switch}}<span><input name="{{name}}" type="checkbox"{{#if checked}} checked{{/if}}></span>{{/if}}{{^switch}}<input name="{{name}}" type="number" min="{{min}}" max="{{max}}" value="{{value}}" required>{{/switch}}</label>
				{{/each}}
				{{#each feature_groups}}
				<details class="lobby-group">
					<summary>{{title}}</summary>
					<p class="lobby-muted">{{description}}</p>
					{{#each fields}}
					<label class="lobby-field"><span>{{label}}</span>{{#if switch}}<span><input name="{{name}}" type="checkbox"{{#if checked}} checked{{/if}}></span>{{/if}}{{^switch}}<input name="{{name}}" type="number" min="{{min}}" max="{{max}}" value="{{value}}" title="{{default}}" required>{{/switch}}</label>
					{{/each}}
				</details>
				{{/each}}
			</div>
			{{^archived}}<div class="lobby-panel-actions"><input class="lobby-btn" type="submit" value="{{../lobby_save}}"></div>{{/archived}}
		</form>
		{{^is_new}}{{^archived}}
		<form class="lobby-panel is-danger" action="index.php?page=lobby/universes" method="post">
			<input type="hidden" name="id" value="{{id}}">
			<input type="hidden" name="action" value="archive">
			<div class="lobby-strip">{{../lobby_archive}}</div>
			<div class="lobby-panel-body">
				<p class="lobby-warn">{{../lobby_archive_warning}}</p>
				<label class="lobby-check"><input name="confirm" type="checkbox"> {{../lobby_archive_confirm}}</label>
			</div>
			<div class="lobby-panel-actions"><input class="lobby-btn is-danger" type="submit" value="{{../lobby_archive}}"></div>
		</form>
		{{/archived}}{{/is_new}}
	</div>
	{{/with}}
</div>
