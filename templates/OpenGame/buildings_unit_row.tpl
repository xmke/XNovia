<tr>
	<th class="l">{{{thumbnail}}}</th>
	<td class="l"><a href="index.php?page=infos&amp;gid={{id}}">{{name}}</a> <span data-unit-count="{{id}}" data-base="{{count}}" data-label="{{dispo}}"{{^count}} hidden{{/count}}> ({{dispo}}: {{count_label}})</span><br />{{{description}}}<br />{{{price}}}{{{time}}}</td>
    {{#if defense}}<td class="k">{{/if}}{{^defense}}<th class="k">{{/defense}}
    {{#if buildable}}
        <input type="text" inputmode="numeric" id="fmenge:{{id}}" name="fmenge[{{id}}]" aria-label="{{name}}" size="7" value="0" tabindex="{{tab}}"{{^ready}} disabled{{/ready}}><br />
        <button class="xn-link" type="button" data-click="set-value" data-args="{{max_args}}" data-buy-cost="{{unit_cost}}" data-unit-limit="{{limit}}"{{^ready}} disabled{{/ready}}><font color="{{#if ready}}#00FF00{{/if}}{{^ready}}#FF0000{{/ready}}">max ({{max_label}})</font></button>
    {{/if}}
    {{#if full}}<span style="color:red">{{full}}</span>{{/if}}
    {{#if defense}}</td>{{/if}}{{^defense}}</th>{{/defense}}
</tr>
