<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{adm_er_list}} <span class="adm-muted">({{errors_count}} {{adm_er_nbs}})</span></h3>
		<form method="post" action="index.php?page=admin/errors">
			<input type="hidden" name="csrf_token" value="{{csrf_token}}">
			<button type="submit" class="adm-btn-danger" name="deleteall" value="yes" data-adm-confirm="{{adm_er_clear}} ?">{{adm_er_clear}}</button>
		</form>
	</div>
	<table class="adm-table">
	<thead><tr>
		<th>{{adm_er_idmsg}}</th>
		<th>{{adm_er_type}}</th>
		<th>{{adm_er_time}}</th>
		<th>{{adm_er_delete}}</th>
	</tr></thead>
	<tbody>
{{{errors_list}}}
{{^errors_count}}<tr><td colspan="4" class="adm-table-empty">-</td></tr>{{/errors_count}}
	</tbody>
	</table>
</div>
