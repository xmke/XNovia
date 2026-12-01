
<tr>
	<td class="l">
		<a href="index.php?page=infos&gid={{i}}">
		<img border="0" src="skins/epicblue/gebaeude/{{i}}.gif" align="top" width="120" height="120">
		</a>
	</td>
	<td class="l">
		<a href="index.php?page=infos&gid={{i}}">{{n}}</a>{{nivel}}<br>
		{{{descriptions}}}<br>
		{{{price}}}
		{{{time}}}
		{{{rest_price}}}
	</td>
	<td class="k">
	{{#BuildStartOK}}
		<form action="index.php?page=buildings" method="post">
            <input type="hidden" name="csrf_token" value="{{csrf_token}}">
            <input type="hidden" name="building" value="{{i}}">
            <button type="submit" name="cmd" value="insert">{{BuildClickLabel}}</button>
        </form>
	{{/BuildStartOK}}
	{{^BuildStartOK}}
		<span style="color:#FF0000">{{BuildClickLabel}}</span>
	{{/BuildStartOK}}
	</td>
</tr>