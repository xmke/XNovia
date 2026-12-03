




<table align="top">
<tbody><tr>
	<td>
	<table width="530">
	<tbody><tr>
	<td class="c" colspan="2">{{te_dt_tx_pre}} <a href="index.php?page=infos&gid={{te_dt_id}}">'{{te_dt_name}}'</a></td>
</tr><tr>
	<th class="l">
		<a href="index.php?page=infos&gid={{te_dt_id}}">
		<img border="0" src="{{skin_path}}gebaeude/{{te_dt_id}}.gif" align="top" width="120" height="120"></a>
	</th>
	<td class="l">
		
		{{#each te_req_tree}}{{#each indent}}&nbsp;&nbsp;&nbsp;&nbsp;{{/each}}<font color="{{#if met}}#00FF00{{/if}}{{^met}}#FF0000{{/met}}">{{name}} ({{level}} {{qty}})</font><br />{{/each}}
	</td>
	
</tr>



	
	</tbody></table>
	</td>
</tr>
</tbody></table>



