<tr>
	<th align="center">{{player_rank}}</th>
	<th align="center">{{#rank_up}}<font color="green">+{{rank_up}}</font>{{/rank_up}}{{#rank_down}}<font color="red">{{rank_down}}</font>{{/rank_down}}{{#rank_same}}<font color="#87CEEB">*</font>{{/rank_same}}</th>
	<th align="left">{{#own}}<font color="lime">{{/own}}{{player_name}}{{#own}}</font>{{/own}}</th>
	<th align="center"><a href="index.php?page=messages&amp;mode=write&amp;id={{player_id}}"><img src="{{skin_path}}img/m.gif" border="0" alt="{{Write_message}}" /></a></th>
	<th align="left">{{#same_ally}}<font color="#33CCFF">{{/same_ally}}{{player_alliance}}{{#same_ally}}</font>{{/same_ally}}</th>
	<th align="right">{{{player_points}}}</th>
</tr>