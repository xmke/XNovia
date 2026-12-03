<link rel="stylesheet" href="css/lobby.css?v={{asset_v}}">
<div class="lobby is-narrow">
	<header class="lobby-hero is-compact">
		<nav class="lobby-nav"><a href="index.php?page=lobby">&laquo; {{lobby_back}}</a></nav>
		<div class="lobby-hero-text"><h1>{{lobby_ranking_title}}<small>{{universe_name}} &mdash; {{lobby_archived}} {{archived_at}}</small></h1></div>
	</header>
	<section class="lobby-panel">
		<div class="lobby-strip">{{lobby_ranking_title}} : {{universe_name}}</div>
		<table class="lobby-table is-podium">
			<thead><tr><th class="is-rank">#</th><th>{{lobby_player_name}}</th><th>{{lobby_alliance}}</th><th class="is-num">{{lobby_points}}</th></tr></thead>
			<tbody>
			{{#each rows}}<tr><td class="is-rank">{{position}}</td><td>{{username}}</td><td>{{alliance}}</td><td class="is-num">{{points}}</td></tr>{{/each}}
			</tbody>
		</table>
	</section>
</div>
