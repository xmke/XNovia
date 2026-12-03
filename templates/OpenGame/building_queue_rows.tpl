{{#each rows}}<tr>
	<td class="l" colspan="2">{{position}}.: {{name}} {{level}}{{#if destroy}} {{destroy}}{{/if}}</td>
	<td class="k">{{#if first}}<div id="blc" class="z"><span id="blc-time">{{duration}}</span><br>{{{form}}}</div><script nonce="{{../csp_nonce}}">startBuildCountdown({{seconds}});</script><strong color="lime"><br><font color="lime">{{end}}</font></strong>{{/if}}{{^first}}<font color="red">{{{form}}}</font>{{/first}}</td>
</tr>{{/each}}
