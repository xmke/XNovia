<center>
<br />
<table align="top">
<tr>
	<td>
		<form action="index.php?page=buildings&mode=defense" method="post">
        <input type="hidden" name="csrf_token" value="{{csrf_token}}">
		<table width="530">
		{{#if silo_status}}<tr><th colspan="3" class="silo-status">{{silo_status}}</th></tr>{{/if}}
		{{{buildlist}}}
		<tr>
			<td class="c" colspan="3" align="center"><input type="submit" value="{{Construire}}"></td>
		</tr>
		</table>
		</form>
	</td>
	  <td valign="top"></td>
	</tr>
</table>
{{{buildinglist}}}
</center>