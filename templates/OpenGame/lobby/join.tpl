<link rel="stylesheet" href="css/lobby.css?v={{asset_v}}">
<div class="lobby is-narrow">
	<header class="lobby-hero is-compact">
		<nav class="lobby-nav"><a href="index.php?page=lobby">&laquo; {{lobby_back}}</a></nav>
		<div class="lobby-hero-text"><h1>{{lobby_join_title}}<small>{{universe_name}}</small></h1></div>
	</header>
	{{#if error}}<p class="lobby-error">{{error}}</p>{{/if}}
	<form class="lobby-panel" action="index.php?page=lobby&mode=join&universe={{universe_id}}" method="post" accept-charset="UTF-8">
		<div class="lobby-strip">{{lobby_join_title}} : {{universe_name}}</div>
		<div class="lobby-panel-body">
			<label class="lobby-field"><span>{{lobby_player_name}}</span><input name="name" value="{{name}}" maxlength="20" required></label>
			<label class="lobby-field"><span>{{lobby_planet_name}}</span><input name="planet" value="{{planet}}" maxlength="20" required></label>
			<label class="lobby-check"><input name="rules" type="checkbox"> {{lobby_accept_rules}}</label>
		</div>
		<div class="lobby-panel-actions"><input class="lobby-btn" type="submit" value="{{lobby_join}}"></div>
	</form>
</div>
