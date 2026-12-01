<br><br>
<h2>{{adm_rz_ttle}}</h2>
<form action="index.php?page=admin/reset_universe" method="post">
<input type="hidden" name="mode" value="reset">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="500">
<tbody>
<tr>
<td class="c" colspan="6">{{adm_rz_conf}}</td>
</tr><tr>
<th colspan="2">{{adm_rz_text}}</th>
</tr><tr>
<th colspan="2"><input type="Submit" value="{{adm_rz_doit}}" /></th>
</tr>
</tbody>
</table>
</form>