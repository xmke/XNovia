<tr>
	<th class="l">
		<span class="xn-sale-thumb{{#sale}} is-on{{/sale}}">
		<a href="index.php?page=infos&gid={{tech_id}}">
		<img border="0" src="{{skin_path}}gebaeude/{{tech_id}}.gif" align="top" width="120" height="120"></a>
		{{#sale}}<span class="xn-sale-ribbon">-{{sale}} %</span>{{/sale}}
		</span>
	</th>
	<td class="l">
		<a href="index.php?page=infos&gid={{tech_id}}">{{tech_name}}</a> {{tech_level}}<br>{{tech_descr}}<br>
		{{{tech_price}}}
		{{{search_time}}}
		{{{tech_restp}}}
	</td>
	<th class="l">
		{{#link_locked}}<font color="#FF0000">{{Rechercher}}{{#next_level}}<br>{{level}} {{next_level}}{{/next_level}}</font>{{/link_locked}}{{#link_form}}<form class="xn-link-form" action="index.php?page=buildings&amp;mode=research" method="post"><input type="hidden" name="tech" value="{{tech_id}}"><button class="xn-link" type="submit" name="cmd" value="search"><font color="#00FF00">{{Rechercher}}{{#next_level}}<br>{{level}} {{next_level}}{{/next_level}}</font></button></form>{{/link_form}}{{{link_script}}}{{#link_none}}<center>-</center>{{/link_none}}
	</th>
</tr>