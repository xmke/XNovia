<tr>
	<th class="l">{{{thumbnail}}}</th>
	<td class="l"><a href="index.php?page=infos&amp;gid={{id}}">{{name}}</a> <span data-unit-count="{{id}}" data-base="{{count}}" data-label="{{dispo}}"{{^count}} hidden{{/count}}> ({{dispo}}: {{count_label}})</span><br />{{{description}}}<br />{{{price}}}{{{time}}}</td>
	{{#defense}}<td class="k">{{/defense}}{{^defense}}<th class="k">{{/defense}}{{#buildable}}<input type="text" id="fmenge:{{id}}" name="fmenge[{{id}}]" alt="{{name}}" {{#defense}}size="5" maxlength="5" {{/defense}}value="0" tabindex="{{tab}}"><br /><a data-click="set-value" data-args="{{max_args}}" style="cursor:pointer;">max ({{max_label}})</a>{{/buildable}}{{#full}}<span style="color:red">{{full}}</span>{{/full}}{{#defense}}</td>{{/defense}}
</tr>
