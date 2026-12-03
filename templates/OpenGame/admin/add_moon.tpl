<form class="adm-form adm-card adm-narrow" action="index.php?page=admin/add_moon" method="post">
<input type="hidden" name="mode" value="addit">
	<div class="adm-card-head"><h3>{{addm_addform}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="mo-user">{{addm_playerid}}</label><div class="adm-control"><input id="mo-user" class="adm-w-s" type="number" min="1" name="user" required></div></div>
	<div class="adm-row"><label class="adm-label" for="mo-name">{{addm_moonname}}</label><div class="adm-control"><input id="mo-name" class="adm-w-m" type="text" name="name"></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{addm_moondoit}}"></div>
</form>
