<tr>
	<th align="center">{{player_rank}}</th>
	<th align="center">{{#if rank_up}}<font color="green">+{{rank_up}}</font>{{/if}}{{#if rank_down}}<font color="red">{{rank_down}}</font>{{/if}}{{#if rank_same}}<font color="#87CEEB">*</font>{{/if}}</th>
	<th align="left">{{#if own}}<font color="lime">{{/if}}{{player_name}}{{#if own}}</font>{{/if}}</th>
	<th align="center"><a href="index.php?page=messages&amp;mode=write&amp;id={{player_id}}"><img src="{{skin_path}}img/m.gif" border="0" alt="{{Write_message}}" /></a></th>
	<th align="left">{{#if same_ally}}<font color="#33CCFF">{{/if}}{{player_alliance}}{{#if same_ally}}</font>{{/if}}</th>
	<th align="right">{{{player_points}}}</th>
</tr>