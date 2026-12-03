<form class="adm-form adm-card adm-narrow" action="index.php?page=admin/banned" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<input type="hidden" name="mode" value="banit">
	<div class="adm-card-head"><h3>{{adm_bn_plto}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="bn-name">{{adm_bn_name}}</label><div class="adm-control"><input id="bn-name" class="adm-w-l" name="name" type="text" required></div></div>
	<div class="adm-row"><label class="adm-label" for="bn-why">{{adm_bn_reas}}</label><div class="adm-control"><input id="bn-why" class="adm-w-l" name="why" type="text" maxlength="50"></div></div>
	<div class="adm-card-head"><h3>{{adm_bn_time}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="bn-days">{{adm_bn_days}}</label><div class="adm-control"><input id="bn-days" class="adm-w-s" name="days" type="number" min="0" value="0"></div></div>
	<div class="adm-row"><label class="adm-label" for="bn-hour">{{adm_bn_hour}}</label><div class="adm-control"><input id="bn-hour" class="adm-w-s" name="hour" type="number" min="0" value="0"></div></div>
	<div class="adm-row"><label class="adm-label" for="bn-mins">{{adm_bn_mins}}</label><div class="adm-control"><input id="bn-mins" class="adm-w-s" name="mins" type="number" min="0" value="0"></div></div>
	<div class="adm-row"><label class="adm-label" for="bn-secs">{{adm_bn_secs}}</label><div class="adm-control"><input id="bn-secs" class="adm-w-s" name="secs" type="number" min="0" value="0"></div></div>
	<div class="adm-card-foot"><input class="adm-btn-danger" type="submit" value="{{adm_bn_bnbt}}"></div>
</form>
