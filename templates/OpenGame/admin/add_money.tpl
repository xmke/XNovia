<form class="adm-form adm-card adm-narrow" action="index.php?page=admin/add_money" method="post">
<input type="hidden" name="mode" value="addit">
	<div class="adm-card-head"><h3>{{adm_am_form}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="am-id">{{adm_am_plid}}</label><div class="adm-control"><input id="am-id" class="adm-w-s" name="id" type="number" min="1" value="" required></div></div>
	<div class="adm-row"><label class="adm-label" for="am-metal">{{Metal}}</label><div class="adm-control"><input id="am-metal" class="adm-w-m" name="metal" type="number" min="0" value="0"></div></div>
	<div class="adm-row"><label class="adm-label" for="am-crystal">{{Crystal}}</label><div class="adm-control"><input id="am-crystal" class="adm-w-m" name="crystal_amount" type="number" min="0" value="0"></div></div>
	<div class="adm-row"><label class="adm-label" for="am-deut">{{Deuterium}}</label><div class="adm-control"><input id="am-deut" class="adm-w-m" name="deut" type="number" min="0" value="0"></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{adm_am_add}}"></div>
</form>
