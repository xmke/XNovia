<form class="adm-form adm-card adm-narrow" action="index.php?page=admin/panel" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<input type="hidden" name="result" value="usr_level">
	<div class="adm-card-head"><h3>{{adm_mod_level}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="pn-lplayer">{{adm_player_nm}}</label><div class="adm-control"><input id="pn-lplayer" class="adm-w-l" type="text" name="player" required></div></div>
	<div class="adm-row"><label class="adm-label" for="pn-level">{{adm_frm1_acc}}</label><div class="adm-control"><select id="pn-level" name="authlvl">{{#each levels}}<option value="{{value}}">{{label}}</option>{{/each}}</select></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{adm_bt_change}}"></div>
</form>
