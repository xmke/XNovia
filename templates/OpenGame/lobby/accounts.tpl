<link rel="stylesheet" href="css/lobby.css?v={{asset_v}}">
<div class="lobby">
	<header class="lobby-hero is-compact">
		<nav class="lobby-nav"><a href="index.php?page=lobby">&laquo; {{lobby_back}}</a></nav>
		<div class="lobby-hero-text"><h1>{{lobby_accounts_title}}<small>{{total}}</small></h1></div>
	</header>
	<section class="lobby-panel">
		<div class="lobby-strip">{{lobby_accounts_title}} ({{total}})</div>
		<form class="lobby-search" action="index.php" method="get">
			<input type="hidden" name="page" value="lobby/accounts">
			<input name="search" value="{{search}}" placeholder="{{lobby_search}}">
			<input class="lobby-btn" type="submit" value="{{lobby_search}}">
		</form>
		<table class="lobby-table">
			<thead><tr>
				<th>#</th><th>{{lobby_account_name}}</th><th>{{lobby_email}}</th><th>{{lobby_created}}</th><th>{{lobby_last_login}}</th>
				<th class="is-num">{{lobby_players}}</th><th>{{lobby_status}}</th><th></th>
			</tr></thead>
			<tbody>
			{{#each accounts}}
			<tr>
				<td>{{id}}</td>
				<td><b>{{username}}</b>{{#if lobby_admin}} <span class="lobby-badge is-current">{{../lobby_admin_flag}}</span>{{/if}}</td>
				<td>{{email}}{{#if verified}} <span class="lobby-badge is-open">&#10003;</span>{{/if}}</td>
				<td>{{register_time}}</td>
				<td>{{last_login}}<br><span class="lobby-muted">{{last_ip}}</span></td>
				<td class="is-num">{{players}}</td>
				<td>{{#if banned}}<span class="lobby-alert">{{../lobby_banned}} &rarr; {{../banned_until}}</span><br><span class="lobby-muted">{{../ban_reason}}</span>{{/if}}</td>
				<td>{{^self}}
					{{#if banned}}<form action="index.php?page=lobby/accounts" method="post"><input type="hidden" name="id" value="{{id}}"><input type="hidden" name="action" value="unban"><input class="lobby-btn is-small" type="submit" value="{{../lobby_unban}}"></form>{{/if}}
					{{^banned}}<form action="index.php?page=lobby/accounts" method="post"><input type="hidden" name="id" value="{{id}}"><input type="hidden" name="action" value="ban"><input name="days" type="number" min="0" max="3650" value="0" title="{{../lobby_ban_days}}" style="width:4.5em"><input name="reason" maxlength="255" placeholder="{{../lobby_ban_reason}}" style="width:8em"><input class="lobby-btn is-small is-danger" type="submit" value="{{../lobby_ban}}"></form>{{/banned}}
					<form action="index.php?page=lobby/accounts" method="post"><input type="hidden" name="id" value="{{id}}">{{#if lobby_admin}}<input type="hidden" name="action" value="unadmin"><input class="lobby-btn is-small is-ghost" type="submit" value="{{../lobby_remove_admin}}">{{/if}}{{^lobby_admin}}<input type="hidden" name="action" value="admin"><input class="lobby-btn is-small is-ghost" type="submit" value="{{../lobby_make_admin}}">{{/lobby_admin}}</form>
				{{/self}}</td>
			</tr>
			{{/each}}
			</tbody>
		</table>
		<div class="lobby-pager">{{#if previous}}<a href="index.php?page=lobby/accounts&search={{search}}&p={{previous}}">&laquo;</a>{{/if}} {{page_number}} / {{pages}} {{#if next}}<a href="index.php?page=lobby/accounts&search={{search}}&p={{next}}">&raquo;</a>{{/if}}</div>
	</section>
</div>
