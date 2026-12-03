<br>
{{#ticket}}
<table width="600">
<tr><td class="c" colspan="2">{{subject}} <span style="font-weight:normal">({{category}} · {{status}})</span></td></tr>
{{#messages}}
<tr>
	<th width="140" style="text-align:left;vertical-align:top">{{#from_staff}}<span style="color:#ffd700">{{author}}</span>{{/from_staff}}{{^from_staff}}{{author}}{{/from_staff}}<br><span style="font-weight:normal">{{date}}</span></th>
	<th style="text-align:left;font-weight:normal">{{{body}}}</th>
</tr>
{{/messages}}
{{^closed}}
<tr><td class="c" colspan="2">{{support_reply}}</td></tr>
<tr><th colspan="2">
	<form action="index.php?page=support&id={{id}}" method="post">
		<textarea name="body" rows="6" maxlength="5000" required></textarea><br>
		<input type="submit" value="{{support_send}}">
	</form>
</th></tr>
{{/closed}}
{{#closed}}<tr><th colspan="2">{{support_closed}}</th></tr>{{/closed}}
<tr><th colspan="2"><a href="index.php?page=support">&larr; {{support_back}}</a></th></tr>
</table>
{{/ticket}}
{{^ticket}}
<table width="600">
<tr><td class="c" colspan="2">{{support_new}}</td></tr>
<tr><th colspan="2" style="font-weight:normal">{{support_intro}}</th></tr>
<form action="index.php?page=support" method="post">
<tr><th width="160">{{support_category}}</th><th style="text-align:left"><select name="category">{{#categories}}<option value="{{code}}">{{label}}</option>{{/categories}}</select></th></tr>
<tr><th>{{support_subject}}</th><th style="text-align:left"><input type="text" name="subject" maxlength="120" size="50"></th></tr>
<tr><th>{{support_reported}}<br><span style="font-weight:normal">{{support_reported_hint}}</span></th><th style="text-align:left"><input type="text" name="reported" maxlength="64" size="25"></th></tr>
<tr><th>{{support_message}}</th><th><textarea name="body" rows="8" maxlength="5000" required></textarea></th></tr>
<tr><th colspan="2"><input type="submit" value="{{support_send}}"></th></tr>
</form>
</table>
<br>
<table width="600">
<tr><td class="c" colspan="4">{{support_my_tickets}}</td></tr>
<tr><th>{{support_subject}}</th><th>{{support_category}}</th><th>{{support_state}}</th><th>{{support_updated}}</th></tr>
{{#list}}<tr><th style="text-align:left"><a href="index.php?page=support&id={{id}}">{{subject}}</a></th><th>{{category}}</th><th>{{#answered}}<span style="color:lime">{{status}}</span>{{/answered}}{{^answered}}{{status}}{{/answered}}</th><th>{{date}}</th></tr>{{/list}}
{{^list}}<tr><th colspan="4">{{support_none}}</th></tr>{{/list}}
</table>
{{/ticket}}
