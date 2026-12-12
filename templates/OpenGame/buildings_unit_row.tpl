<tr class="xn-item">
	<th class="l">{{{thumbnail}}}</th>
	<td class="l"><a href="index.php?page=infos&amp;gid={{id}}">{{name}}</a> <span data-unit-count="{{id}}" data-base="{{count}}" data-label="{{dispo}}"{{^count}} hidden{{/count}}> ({{dispo}}: {{count_label}})</span><br />{{{description}}}<br />{{{price}}}{{{time}}}</td>
	{{#if defense}}<td class="k">{{/if}}{{^defense}}<th class="k">{{/defense}}{{#if buildable}}<input type="text" inputmode="numeric" id="fmenge:{{id}}" name="fmenge[{{id}}]" alt="{{name}}" {{#if defense}}size="5" maxlength="5" {{/if}}value="0" tabindex="{{tab}}"><br /><a data-click="set-value" data-args="{{max_args}}" style="cursor:pointer;">max ({{max_label}})</a>{{/if}}{{#if full}}<span style="color:red">{{full}}</span>{{/if}}{{#if defense}}</td>{{/if}}
</tr>
