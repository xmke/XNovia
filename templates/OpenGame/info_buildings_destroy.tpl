<br>
<table width="519">
<tbody>
<tr>
	<td class="c" align="center">
        <form class="xn-link-form" action="index.php?page=buildings" method="post">
            <input type="hidden" name="csrf_token" value="{{csrf_token}}">
            <input type="hidden" name="building" value="{{destroy_id}}">
            <button class="xn-link" type="submit" name="cmd" value="destroy">{{nfo_destroy}}: {{name}} {{nfo_level}} {{levelvalue}} ?</button>
        </form>
	</td>
</tr><tr>
	<th>{{nfo_needed}} : {{nfo_metal}}:<b>{{metal}}</b> {{nfo_crysta}}:<b>{{crystal}}</b> {{nfo_deuter}}:<b>{{deuterium}}</b></th>
</tr><tr>
	<th><br>{{nfo_dest_durati}}: {{destroytime}}<br></th>
</tr>
</tbody>
</table>