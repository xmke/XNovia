<div class="adm-stack adm-medium">
<div class="adm-card">
	<div class="adm-card-head"><h3>#{{id}} {{subject}}</h3><a href="index.php?page=admin/tickets">&larr; {{adm_tickets}}</a></div>
	<dl class="adm-dl">
		<dt>{{gm_sanction_player}}</dt><dd>{{{player}}}</dd>
		<dt>{{support_category}}</dt><dd>{{category}}</dd>
		{{#reported}}<dt>{{support_reported}}</dt><dd>{{{reported}}}</dd>{{/reported}}
		<dt>{{gm_sanction_state}}</dt><dd class="adm-gold">{{status}}</dd>
		<dt>{{gm_ticket_created}}</dt><dd>{{created}}</dd>
	</dl>
</div>
{{#messages}}
<div class="adm-card{{#from_staff}} adm-ticket-staff{{/from_staff}}">
	<div class="adm-card-head"><h3>{{{author}}}{{#from_staff}} <span class="adm-gold">({{support_staff}})</span>{{/from_staff}}</h3><span class="adm-muted">{{date}}</span></div>
	<div class="adm-card-body">{{{body}}}</div>
</div>
{{/messages}}
<form class="adm-form adm-card" action="index.php?page=admin/tickets&id={{id}}" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
	<div class="adm-card-head"><h3>{{support_reply}}</h3></div>
	<div class="adm-row is-stacked"><div class="adm-control"><textarea name="body" rows="6" maxlength="5000" aria-label="{{support_reply}}"></textarea><span class="adm-hint">{{gm_ticket_reply_hint}}</span></div></div>
	<div class="adm-card-foot">
		{{^closed}}<input class="adm-btn-danger" type="submit" name="close" value="{{gm_ticket_answer_close}}">{{/closed}}
		{{#closed}}<input type="submit" name="reopen" value="{{gm_ticket_reopen}}">{{/closed}}
		<input class="adm-btn-primary" type="submit" value="{{support_send}}">
	</div>
</form>
</div>
