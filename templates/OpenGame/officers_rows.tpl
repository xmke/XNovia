<tr>
	<th width="120"><img src="images/officiers/{{off_id}}.jpg" align="top" width="120" height="120" /></th>
	<th align="center"><span style="color:#ff8900">{{off_tx_lvl}} {{off_lvl}}</span>{{{off_desc}}}</th>
	<th align="center">{{#off_buy}}<a href="index.php?page=officers&amp;mode=2&amp;offi={{off_id}}&amp;{{csrf_query}}"><font color="#00ff00">{{{off_link}}}</font></a>{{/off_buy}}{{^off_buy}}{{{off_link}}}{{/off_buy}}</th>
</tr>