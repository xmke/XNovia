<form class="adm-form adm-card adm-narrow" method="post" action="index.php?page=admin/change_password">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<div class="adm-card-head"><h3>{{md5_pswcyp}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="cp-user">{{user_to_change}}</label><div class="adm-control"><input id="cp-user" class="adm-w-l" type="text" name="user" required></div></div>
	<div class="adm-row"><label class="adm-label" for="cp-pass">{{md5_psw}}</label><div class="adm-control"><input id="cp-pass" class="adm-w-l" type="text" name="md5q" value="{{md5_md5}}" autocomplete="off" required></div></div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" name="ok" value="{{md5_doit}}"></div>
</form>
