<header class="adm-bar">
	<a class="adm-brand" href="index.php?page=admin/overview">
		<strong>{{servername}}</strong>
		<span>{{admin}}</span>
	</a>
	<nav class="adm-nav" aria-label="{{admin}}">
		<ul>
{{#groups}}
{{#single}}
			<li><a class="adm-nav-top{{#active}} is-active{{/active}}" href="{{url}}"{{#active}} aria-current="page"{{/active}}>{{label}}</a></li>
{{/single}}
{{^single}}
			<li class="adm-nav-group">
				<button type="button" class="adm-nav-top{{#active}} is-active{{/active}}" aria-haspopup="true">{{title}}</button>
				<ul class="adm-nav-list">
{{#links}}
					<li><a class="{{#active}}is-active{{/active}}{{#danger}} is-danger{{/danger}}" href="{{url}}"{{#active}} aria-current="page"{{/active}}>{{label}}</a></li>
{{/links}}
				</ul>
			</li>
{{/single}}
{{/groups}}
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
		{{#group}}<span class="adm-crumb">{{group}} &rsaquo;</span>{{/group}}
		<h2>{{heading}}</h2>
		{{#description}}<p>{{description}}</p>{{/description}}
	</div>
{{{content}}}
	<div class="adm-footer">{{servername}} · <a href="index.php?page=changelog">v{{version}}</a> · {{{footer}}}</div>
</div>
