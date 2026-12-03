<form class="adm-form adm-card adm-narrow" action="index.php?page=admin/unbanned&mode=change" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<div class="adm-card-head"><h3>{{adm_unban_player}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="ub-name">{{Name}}</label><div class="adm-control"><input id="ub-name" class="adm-w-l" name="nam" maxlength="80" type="text" required></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" value="{{adm_unban_button}}" type="submit"></div>
</form>
