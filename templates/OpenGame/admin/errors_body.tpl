<br><br>
<h2>{{adm_er_ttle}}</h2>
<table width="520">
<tr>
<td class="c" colspan="4">{{adm_er_list}}
    <form method="post" action="index.php?page=admin/errors">
        <input type="hidden" name="csrf_token" value="{{csrf_token}}">
        <button type="submit" name="deleteall" value="yes">{{adm_er_clear}}</button>
    </form>
</td>
</tr>
<tr>
<th width="25">{{adm_er_idmsg}}</th>
<th width="170">{{adm_er_type}}</th>
<th width="230">{{adm_er_time}}</th>
<th width="95">{{adm_er_delete}}</th>
</tr>
{{{errors_list}}}
</table>
