{{#if notice}}{{{notice}}}<br><br><a href="index.php?page=announcements">{{{ann_back}}}</a>{{/if}}
{{#with form}}
<br><form action="index.php?page=announcements&amp;action=add" method="post"><table width="600">
<tr><td class="c" colspan="2"><b>{{{../ann_add}}}</b></td></tr>
{{#each kinds}}<tr><td class="c" colspan="2"><b>{{{label}}}</b></td></tr>
{{#each materials}}<tr><th>{{{name}}}</th><th><input type="number" min="0" value="0" name="{{field}}"></th></tr>{{/each}}{{/each}}
<tr><th colspan="2"><input type="submit" value="{{../ann_send}}"></th></tr></table></form>
{{/with}}
{{#with list}}
<br><table width="600">
<tr><td class="c" colspan="10">{{{../ann_title}}}</td></tr>
<tr><th colspan="3">{{{../ann_delivery}}}</th><th colspan="3">{{{../ann_offered}}}</th><th colspan="3">{{{../ann_wanted}}}</th><th>{{{../ann_action}}}</th></tr>
<tr><th>{{{../ann_seller}}}</th><th>{{{../ann_galaxy}}}</th><th>{{{../ann_system}}}</th><th>{{{../Metal}}}</th><th>{{{../Crystal}}}</th><th>{{{../Deuterium}}}</th><th>{{{../Metal}}}</th><th>{{{../Crystal}}}</th><th>{{{../Deuterium}}}</th><th></th></tr>
{{#each ads}}<tr><th>{{user}}</th><th>{{galaxy}}</th><th>{{system}}</th>{{#each amounts}}<th>{{.}}</th>{{/each}}<th>{{#if own}}<form action="index.php?page=announcements&amp;action=delete" method="post"><input type="hidden" name="id" value="{{id}}"><input type="submit" value="{{../../ann_delete}}"></form>{{/if}}</th></tr>{{/each}}
<tr><th colspan="10"><a href="index.php?page=announcements&amp;action=add">{{{../ann_add}}}</a></th></tr></table>
{{/with}}
