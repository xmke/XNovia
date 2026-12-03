<br>
<form action="index.php?page=alliance&mode=admin&edit=members&id={{{id}}}" method="POST">
    <input type="hidden" name="csrf_token" value="{{{csrf_token}}}">
	<tr>
	  <th colspan="3">{{{Rank_for}}}</th>
	  <th><select name="newrang"><option value="0">{{Novate}}</option>{{#ranks}}<option value="{{value}}"{{#selected}} selected="selected"{{/selected}}>{{name}}</option>{{/ranks}}</select></th>
	  <th colspan="5"><input type="submit" value="{{{Save}}}"></th>
	</tr>
</form>
