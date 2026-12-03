<form class="adm-form adm-card adm-medium" action="index.php?page=admin/mass_message&mode=change" method="post">
	<div class="adm-card-head"><h3>{{adm_mass_title}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="mm-subject">{{adm_mass_subject}}</label><div class="adm-control"><input id="mm-subject" class="adm-w-l" name="message_subject" maxlength="100" type="text"></div></div>
	<div class="adm-row is-stacked">
		<label class="adm-label" for="mm-text">{{adm_mass_text}} <span class="adm-hint">(<span id="cntChars">0</span> / 5000 {{adm_mass_characters}})</span></label>
		<div class="adm-control"><textarea id="mm-text" data-adm-count="cntChars" name="message_text" rows="12" maxlength="5000">{{adm_mass_default}}</textarea></div>
	</div>
	<div class="adm-card-foot"><input class="adm-btn-primary" value="{{sys_send}}" type="submit"></div>
</form>
