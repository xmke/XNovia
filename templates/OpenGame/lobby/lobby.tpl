<link rel="stylesheet" href="css/lobby.css?v={{asset_v}}">
<div class="lobby">
	<header class="lobby-hero">
		<nav class="lobby-nav">
			<a href="index.php?page=lobby/account">{{lobby_my_account}}</a>
			{{#if lobby_admin}}<a href="index.php?page=lobby/universes">{{lobby_admin_universes}}</a><a href="index.php?page=lobby/accounts">{{lobby_admin_accounts}}</a>{{/if}}
			<a class="lobby-nav-logout" href="index.php?page=logout&{{logout_query}}">{{lobby_logout}}</a>
		</nav>
		<div class="lobby-hero-text">
			<h1>{{lobby_title}}</h1>
			<p>{{lobby_welcome}}, <b>{{account_name}}</b></p>
		</div>
	</header>

	{{#if notice}}<p class="lobby-notice">{{notice}}</p>{{/if}}
	{{#if no_universe}}<p class="lobby-empty">{{lobby_no_universe}}</p>{{/if}}

	<div class="lobby-grid">
	{{#each universes}}
		<article class="lobby-card{{#if current}} is-current{{/if}}{{#if archived}} is-archived{{/if}}">
			<header class="lobby-card-head">
				<span class="lobby-planet" aria-hidden="true"></span>
				<div>
					<h2>{{name}}</h2>
					<div class="lobby-badges">
						{{#if current}}<span class="lobby-badge is-current">{{../lobby_current}}</span>{{/if}}
						{{#if archived}}<span class="lobby-badge is-archived">{{../lobby_archived}} {{archived_at}}</span>{{/if}}
						{{^archived}}{{#if registration_open}}<span class="lobby-badge is-open">{{../lobby_registration}} {{../lobby_open}}</span>{{/if}}{{^registration_open}}<span class="lobby-badge is-closed">{{../lobby_registration}} {{../lobby_closed}}</span>{{/registration_open}}{{/archived}}
					</div>
				</div>
			</header>
			{{#if opens_at}}<p class="lobby-opens">{{../lobby_opens_at}} <b>{{opens_at}}</b></p>{{/if}}
			<dl class="lobby-stats">
				<div><dt>{{../lobby_speed}}</dt><dd>x{{game_speed}}</dd></div>
				<div><dt>{{../lobby_fleet_speed}}</dt><dd>x{{fleet_speed}}</dd></div>
				<div><dt>{{../lobby_resources}}</dt><dd>x{{resources}}</dd></div>
				<div><dt>{{../lobby_energy}}</dt><dd>x{{energy}}</dd></div>
				<div><dt>{{../lobby_players}}</dt><dd>{{players}} <small>({{online}} {{../lobby_online}})</small></dd></div>
				<div class="lobby-stats-wide"><dt>{{../lobby_size}}</dt><dd>{{size}}</dd></div>
			</dl>
			{{#with player}}
			<section class="lobby-player">
				<div class="lobby-player-id">
					<span>{{../../lobby_my_player}}</span>
					<b>{{username}}</b>{{#if banned}} <em class="lobby-alert">{{../../lobby_banned}}</em>{{/if}}{{#if leaving}} <em class="lobby-warn">{{../../lobby_leaving}}</em>{{/if}}
				</div>
				<div class="lobby-player-rank">
					<span>{{../../lobby_rank}}</span>
					<b>{{#if rank}}#{{rank}} &middot; {{/if}}{{points}} {{../../lobby_points}}</b>
				</div>
				<div class="lobby-player-news">
					<span>{{../../lobby_news}}</span>
					<b>{{messages}} {{../../lobby_unread_messages}}</b>
					{{#if attacks}}<b class="lobby-alert">&#9888; {{attacks}} {{../../lobby_incoming_attacks}}</b>{{/if}}
				</div>
			</section>
			<footer class="lobby-card-actions">
				{{#if can_enter}}<form action="index.php?page=lobby&mode=enter" method="post"><input type="hidden" name="universe" value="{{../id}}"><input class="lobby-btn" type="submit" value="{{../../lobby_enter}}"></form>{{/if}}
				{{^can_enter}}<span class="lobby-muted">{{../../lobby_not_open_yet}}</span>{{/can_enter}}
			</footer>
			{{/with}}
			{{#if can_join}}<footer class="lobby-card-actions"><a class="lobby-btn" href="index.php?page=lobby&mode=join&universe={{id}}">{{../lobby_join}}</a></footer>{{/if}}
			{{#if archived}}<footer class="lobby-card-actions"><a class="lobby-btn is-ghost" href="index.php?page=lobby&mode=ranking&universe={{id}}">{{../lobby_final_ranking}}</a></footer>{{/if}}
		</article>
	{{/each}}
	</div>
</div>
