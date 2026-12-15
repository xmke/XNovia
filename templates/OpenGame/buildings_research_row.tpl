<tr>
	<th class="l">
		<span class="xn-sale-thumb{{#if sale}} is-on{{/if}}">
		<a href="index.php?page=infos&gid={{tech_id}}">
		<img border="0" src="{{skin_path}}gebaeude/{{tech_id}}.gif" align="top" width="120" height="120"></a>
		{{#if sale}}<span class="xn-sale-ribbon">-{{sale}} %</span>{{/if}}
		</span>
	</th>
	<td class="l">
		<a href="index.php?page=infos&gid={{tech_id}}">{{tech_name}}</a> {{tech_level}}<br>{{tech_descr}}<br>
		{{{tech_price}}}
		{{{search_time}}}
		{{{tech_restp}}}
	</td>
	<th class="l">
		{{#if link_locked}}<font color="#FF0000">{{Rechercher}}{{#if next_level}}<br>{{level}} {{next_level}}{{/if}}</font>{{/if}}{{#if link_form}}<form class="xn-link-form" action="index.php?page=buildings&amp;mode=research" method="post"><input type="hidden" name="csrf_token" value="{{csrf_token}}"><input type="hidden" name="tech" value="{{tech_id}}"><button class="xn-link" type="submit" name="cmd" value="search" data-buy-cost="{{cost}}"{{^ready}} disabled{{/ready}}><font color="{{#if ready}}#00FF00{{/if}}{{^ready}}#FF0000{{/ready}}">{{Rechercher}}{{#if next_level}}<br>{{level}} {{next_level}}{{/if}}</font></button></form>{{/if}}{{{link_script}}}{{#if link_none}}<center>-</center>{{/if}}
	</th>
</tr>