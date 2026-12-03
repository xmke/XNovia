<form class="adm-form adm-card" action="index.php?page=admin/sanctions" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
{{#if return}}<input type="hidden" name="return" value="{{return}}">{{/if}}
	<div class="adm-card-head"><h3>{{gm_sanction_new}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="sn-player">{{gm_sanction_player}}</label><div class="adm-control"><input id="sn-player" class="adm-w-l" name="player" value="{{player}}" required></div></div>
	<div class="adm-row"><label class="adm-label" for="sn-type">{{gm_sanction_type}}</label><div class="adm-control"><select id="sn-type" name="type">{{#each types}}<option value="{{code}}">{{label}}</option>{{/each}}</select></div></div>
	<div class="adm-row"><label class="adm-label" for="sn-reason">{{gm_sanction_reason}}</label><div class="adm-control"><select id="sn-reason" name="reason_code">{{#each reasons}}<option value="{{code}}">{{label}}</option>{{/each}}</select></div></div>
	<div class="adm-row"><label class="adm-label" for="sn-text">{{gm_sanction_details}}<span class="adm-hint">{{gm_sanction_details_hint}}</span></label><div class="adm-control"><input id="sn-text" class="adm-w-l" name="reason" maxlength="255"></div></div>
	<div class="adm-row"><span class="adm-label">{{gm_duration}}<span class="adm-hint">{{gm_sanction_duration_hint}}</span></span><div class="adm-control"><input class="adm-w-s" type="number" name="days" min="0" value="1"> {{adm_bn_days}} <input class="adm-w-s" type="number" name="hours" min="0" value="0"> {{adm_bn_hour}}</div></div>
	<div class="adm-card-foot"><input class="adm-btn-danger" type="submit" value="{{gm_sanction_apply}}"></div>
</form>
