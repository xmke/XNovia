<form class="adm-card adm-narrow is-danger" action="index.php?page=admin/reset_universe" method="post">
<input type="hidden" name="mode" value="reset">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<div class="adm-card-head"><h3>{{adm_rz_conf}}</h3></div>
	<div class="adm-card-body"><div class="adm-alert is-danger">{{adm_rz_text}}</div>
		<label for="rz-accounts"><input id="rz-accounts" name="delete_accounts" value="1" type="checkbox"> {{adm_rz_accounts}}</label>
	</div>
	<div class="adm-card-foot"><input class="adm-btn-danger" type="submit" value="{{adm_rz_doit}}" data-adm-confirm="{{adm_rz_conf}}"></div>
</form>
