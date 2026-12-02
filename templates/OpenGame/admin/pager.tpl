<div class="adm-pager">
	<span class="adm-pager-range">{{range}}</span>
{{#has_pages}}
	<nav class="adm-pager-pages" aria-label="{{adm_pg_pages}}">
		{{#prev_url}}<a href="{{prev_url}}" rel="prev">&lsaquo; {{adm_pg_prev}}</a>{{/prev_url}}
{{#links}}
		{{#gap}}<span class="adm-pager-gap">…</span>{{/gap}}{{^gap}}<a href="{{url}}"{{#current}} class="is-current" aria-current="page"{{/current}}>{{number}}</a>{{/gap}}
{{/links}}
		{{#next_url}}<a href="{{next_url}}" rel="next">{{adm_pg_next}} &rsaquo;</a>{{/next_url}}
	</nav>
{{/has_pages}}
	<span class="adm-pager-per">{{adm_pg_per_page}} {{#per_page}}<a href="{{url}}"{{#current}} class="is-current"{{/current}}>{{count}}</a>{{/per_page}}</span>
</div>
