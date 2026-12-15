
<tr>
	<td class="l">
		<span class="xn-sale-thumb{{#if sale}} is-on{{/if}}">
		<a href="index.php?page=infos&gid={{i}}">
		<img border="0" src="{{skin_path}}gebaeude/{{i}}.gif" align="top" width="120" height="120">
		</a>
		{{#if sale}}<span class="xn-sale-ribbon">-{{sale}} %</span>{{/if}}
		</span>
	</td>
	<td class="l">
		<a href="index.php?page=infos&gid={{i}}">{{n}}</a>{{nivel}}<br>
		{{{descriptions}}}<br>
		{{{price}}}
		{{{energy}}}
		{{{time}}}
		{{{rest_price}}}
	</td>
	<td class="k">
    {{{upgrade}}}
	</td>
</tr>
