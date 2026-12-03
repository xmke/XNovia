<header class="adm-bar">
	<a class="adm-brand" href="index.php?page=admin/overview">
		<strong>{{servername}}</strong>
		<span>{{admin}}</span>
	</a>
	<nav class="adm-nav" aria-label="{{admin}}">
		<ul>
{{#each groups}}
{{#with single}}
			<li><a class="adm-nav-top{{#if active}} is-active{{/if}}" href="{{url}}"{{#if active}} aria-current="page"{{/if}}>{{label}}</a></li>
{{/with}}
{{^single}}
			<li class="adm-nav-group">
				<button type="button" class="adm-nav-top{{#if active}} is-active{{/if}}" aria-haspopup="true">{{title}}</button>
				<ul class="adm-nav-list">
{{#each links}}
					<li><a class="{{#if active}}is-active{{/if}}{{#if danger}} is-danger{{/if}}" href="{{url}}"{{#if active}} aria-current="page"{{/if}}>{{label}}</a></li>
{{/each}}
				</ul>
			</li>
{{/single}}
{{/each}}
		</ul>
	</nav>
	<form class="adm-bar-search" action="index.php" method="get" role="search">
		<input type="hidden" name="page" value="admin/search">
		<input type="search" name="q" placeholder="{{adm_bar_search}}" aria-label="{{adm_bar_search}}">
	</form>
	<div class="adm-bar-user">
		<span class="adm-bar-name">{{username}}<small>{{role}}</small></span>
		<a href="index.php?page=lobby" title="{{lm_lobby}}">{{lm_lobby}}</a>
		<a class="adm-bar-back" href="index.php?page=overview">{{adm_back_game}}</a>
	</div>
</header>
<div class="adm-content">
	<div class="adm-page-head">
		{{#if group}}<span class="adm-crumb">{{group}} &rsaquo;</span>{{/if}}
		<h2>{{heading}}</h2>
		{{#if description}}<p>{{description}}</p>{{/if}}
	</div>
{{{content}}}
	<div class="adm-footer">{{servername}} · <a href="index.php?page=changelog">v{{version}}</a> · {{{footer}}}</div>
</div>
