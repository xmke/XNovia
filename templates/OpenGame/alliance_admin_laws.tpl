<br>
<table width="519"><tr><td class="c" colspan="11">{{{Configure_laws}}}</td></tr>
{{^has_ranks}}<th>{{There_is_not_range}}</th>{{/has_ranks}}
{{#if has_ranks}}
<br>
<form action="index.php?page=alliance&amp;mode=admin&amp;edit=rights" method="POST">
	<tr>
	  <th></th>
	  <th>{{{Range_name}}}</th>
	  <th><img src="images/r1.png"></th>
	  <th><img src="images/r2.png"></th>
	  <th><img src="images/r3.png"></th>
	  <th><img src="images/r4.png"></th>
	  <th><img src="images/r5.png"></th>
	  <th><img src="images/r6.png"></th>
	  <th><img src="images/r7.png"></th>
	  <th><img src="images/r8.png"></th>
	  <th><img src="images/r9.png"></th>
	</tr>
{{#each ranks}}
<br>
	<tr>
	  <th><a href="index.php?page=alliance&amp;mode=admin&amp;edit=rights&amp;d={{a}}&amp;{{../csrf_query}}"><img src="{{../skin_path}}pic/abort.gif" alt="{{../delete_alt}}" border="0"></a></th>
	  <th>&nbsp;{{name}}&nbsp;</th>
	  <input type="hidden" name="id[]" value="{{a}}">
	  {{#each rights}}<th>{{#if locked}}<b>-</b>{{/if}}{{^locked}}<input type="checkbox" name="u{{../a}}r{{index}}"{{#if checked}} checked="checked"{{/if}}>{{/locked}}</th>{{/each}}
	  </tr>
	<tr>
{{/each}}
<br>
<tr>
	  <th colspan="11"><input type="submit" value="{{{Save}}}"></th>
	</tr>
</form>
{{/if}}
</table>

<br>

<form action="index.php?page=alliance&mode=admin&edit=rights&add=name" method="POST">
<table width="519">
	<tr>
	  <td class="c" colspan="2">{{{Range_make}}}</td>
	</tr>
	<tr>
	  <th>{{{Range_name}}}</th>
	  <th><input type="text" name="newrangname" size="20" maxlength="30"></th>
	</tr>
	<tr>
	  <th colspan="2"><input type="submit" value="{{{Make}}}"></th>
	</tr>
</table>
</form>

<form action="index.php?page=alliance&mode=admin&edit=rights" method="POST">
<table width="519">
	<tr>
	  <td class="c" colspan="2">{{{Law_leyends}}}</td>
	</tr>
	<tr>
	  <th><img src="images/r1.png"></th>
	  <th>{{{Alliance_dissolve}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r2.png"></th>
	  <th>{{{Expel_users}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r3.png"></th>
	  <th>{{{See_the_requests}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r4.png"></th>
	  <th>{{{See_the_list_members}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r5.png"></th>
	  <th>{{{Check_the_requests}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r6.png"></th>
	  <th>{{{Alliance_admin}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r7.png"></th>
	  <th>{{{See_the_online_list_member}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r8.png"></th><th>{{{Make_a_circular_message}}}</th>
	</tr>
	<tr>
	  <th><img src="images/r9.png"></th><th>{{{Left_hand_text}}}</th>
	</tr>
	<tr>
	  <td class="c" colspan="2"><a href="index.php?page=alliance&mode=admin&edit=ally">{{{Return_to_overview}}}</a></td>
	</tr>
</table>
</form>
	