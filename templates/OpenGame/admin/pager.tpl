<div class="adm-pager">
	<span class="adm-pager-range">{{range}}</span>
{{#if has_pages}}
	<nav class="adm-pager-pages" aria-label="{{adm_pg_pages}}">
		{{#if prev_url}}<a href="{{prev_url}}" rel="prev">&lsaquo; {{adm_pg_prev}}</a>{{/if}}
{{#each links}}
		{{#if gap}}<span class="adm-pager-gap">…</span>{{/if}}{{^gap}}<a href="{{url}}"{{#if current}} class="is-current" aria-current="page"{{/if}}>{{number}}</a>{{/gap}}
{{/each}}
		{{#if next_url}}<a href="{{next_url}}" rel="next">{{adm_pg_next}} &rsaquo;</a>{{/if}}
	</nav>
{{/if}}
	<span class="adm-pager-per">{{adm_pg_per_page}} {{#each per_page}}<a href="{{url}}"{{#if current}} class="is-current"{{/if}}>{{count}}</a>{{/each}}</span>
</div>
