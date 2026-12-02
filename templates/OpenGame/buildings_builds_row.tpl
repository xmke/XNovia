
<tr>
	<td class="l">
		<span class="xn-sale-thumb{{#sale}} is-on{{/sale}}">
		<a href="index.php?page=infos&gid={{i}}">
		<img border="0" src="skins/epicblue/gebaeude/{{i}}.gif" align="top" width="120" height="120">
		</a>
		{{#sale}}<span class="xn-sale-ribbon">-{{sale}} %</span>{{/sale}}
		</span>
	</td>
	<td class="l">
		<a href="index.php?page=infos&gid={{i}}">{{n}}</a>{{nivel}}<br>
		{{{descriptions}}}<br>
		{{{price}}}
		{{{energy}}}
		{{{time}}}
		{{{rest_price}}}
	</td>
	<td class="k">
	{{#BuildStartOK}}
		<form class="xn-link-form" action="index.php?page=buildings" method="post">
            <input type="hidden" name="csrf_token" value="{{csrf_token}}">
            <input type="hidden" name="building" value="{{i}}">
            <button class="xn-link" type="submit" name="cmd" value="insert"><font color="#00FF00">{{BuildClickLabel}}</font></button>
        </form>
	{{/BuildStartOK}}
	{{^BuildStartOK}}
		<font color="#FF0000">{{BuildClickLabel}}</font>
	{{/BuildStartOK}}
	</td>
</tr>