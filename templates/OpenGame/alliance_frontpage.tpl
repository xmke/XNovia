<br>
<table width="519">
	<tr>
	  <td class="c" colspan="2">{{{your_alliance}}}</td>
	</tr>
	{{#if image}}<tr><th colspan="2"><img src="{{image}}"></th></tr>{{/if}}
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
	  <th>{{members}}{{#if can_see_members}} (<a href="index.php?page=alliance&amp;mode=memberslist">{{Members_list}}</a>){{/if}}</th>
	</tr>
	<tr>
	  <th>{{{Range}}}</th>
	  <th>{{range}}{{#if can_admin}} (<a href="index.php?page=alliance&amp;mode=admin&amp;edit=ally">{{Alliance_admin}}</a>){{/if}}</th>
	</tr>
	{{#if requests}}<tr><th>{{Requests}}</th><th><a href="index.php?page=alliance&amp;mode=admin&amp;edit=requests">{{requests}} {{XRequests}}</a></th></tr>{{/if}}
	{{#if can_mail}}<tr><th>{{Circular_message}}</th><th><a href="index.php?page=alliance&amp;mode=circular">{{Send_circular_mail}}</a></th></tr>{{/if}}
	<tr>
	  <th colspan="2" height="100">{{{description}}}</th>
	</tr>
	<tr>
	  <th>{{{Main_Page}}}</th>
	  <th><a href="{{web}}">{{web}}</a></th>
	</tr>
	<tr>
	  <td class="c" colspan="2">{{{Inner_section}}}</td>
	</tr>
	<tr>
	  <th colspan="2" height="100">{{{text}}}</th>
	</tr>
</table>
	{{{leave_form}}}
