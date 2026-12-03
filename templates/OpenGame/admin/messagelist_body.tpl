<script nonce="{{csp_nonce}}">
function f(target_url, win_name) {
var new_win = window.open(target_url,win_name,'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0');
new_win.focus();
}
</script>
<form class="adm-form" action="index.php?page=admin/messagelist" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<input type="hidden" name="curr" value="{{{mlst_data_page}}}">
<input type="hidden" name="pmax" value="{{{mlst_data_pagemax}}}">
<input type="hidden" name="selected_type" value="{{mlst_data_sele}}">
<div class="adm-stack">
<div class="adm-card">
	<div class="adm-card-head">
		<h3>{{{mlst_title}}}</h3>
		<span>
			{{{mlst_hdr_type}}} <select name="type" data-change="submit">{{#mlst_types}}<option value="{{value}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/mlst_types}}</select>
			&nbsp; <input type="submit" name="prev" value="{{{mlst_hdr_prev}}}">
			{{{mlst_hdr_page}}} <select name="page" data-change="submit">{{#mlst_pages}}<option value="{{value}}"{{#selected}} selected{{/selected}}>{{value}}/{{max}}</option>{{/mlst_pages}}</select>
			<input type="submit" name="next" value="{{{mlst_hdr_next}}}">
		</span>
	</div>
	<div class="adm-table-wrap">
	<table class="adm-table">
	<thead><tr>
		<th><input type="checkbox" data-adm-check-all title="{{{mlst_hdr_action}}}"></th>
		<th>{{{mlst_hdr_id}}}</th>
		<th>{{{mlst_hdr_time}}}</th>
		<th>{{{mlst_hdr_from}}}</th>
		<th>{{{mlst_hdr_to}}}</th>
		<th>{{{mlst_hdr_text}}}</th>
	</tr></thead>
	<tbody>
{{{mlst_data_rows}}}
	</tbody>
	</table>
	</div>
	<div class="adm-card-foot">
		<input class="adm-btn-danger" type="submit" name="delsel" value="{{{mlst_bt_delsel}}}">
	</div>
</div>
<div class="adm-card adm-medium">
	<div class="adm-card-head"><h3>{{{mlst_bt_deldate}}}</h3></div>
	<div class="adm-row">
		<span class="adm-label">{{{mlst_hdr_delfrom}}}</span>
		<div class="adm-control">
			<input type="number" class="adm-w-s" name="selday" min="1" max="31" placeholder="dd">
			<input type="number" class="adm-w-s" name="selmonth" min="1" max="12" placeholder="mm">
			<input type="number" class="adm-w-s" name="selyear" min="2000" placeholder="yyyy">
		</div>
	</div>
	<div class="adm-card-foot"><input class="adm-btn-danger" type="submit" name="deldat" value="{{{mlst_bt_deldate}}}"></div>
</div>
</div>
</form>
