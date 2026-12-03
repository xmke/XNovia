<br>
<table width="519">
	<tr>
	  <td class="c" colspan="2">{{{Alliance_information}}}</td>
	</tr>
{{#image}}<tr><th colspan="2"><img src="{{image}}"></th></tr>{{/image}}
	<tr>
	  <th>{{{Tag}}}</th>
	  <th>{{tag}}</th>
	</tr>
	<tr>
	  <th>{{{Name}}}</th>
	  <th>{{name}}</th>
	</tr>
	<tr>
	  <th>{{{Members}}}</th>
	  <th>{{members}}</th>
	</tr>
<tr><th colspan="2" height="100">{{#description}}{{{description}}}{{/description}}{{^description}}{{ally_no_description}}{{/description}}</th></tr>
{{#web}}<tr>
	<th>{{Initial_page}}</th>
	<th><a href="{{web}}">{{web}}</a></th>
</tr>{{/web}}
{{#can_apply}}<tr>
	<th>Candidature</th>
	<th><a href="index.php?page=alliance&amp;mode=apply&amp;allyid={{id}}">{{ally_apply_link}}</a></th>
</tr>{{/can_apply}}
{{^can_apply}}Candidature{{/can_apply}}
</table>
