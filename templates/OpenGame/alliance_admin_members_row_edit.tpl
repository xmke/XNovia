<br>
<form action="index.php?page=alliance&mode=admin&edit=members&id={{{id}}}" method="POST">
    <input type="hidden" name="csrf_token" value="{{{csrf_token}}}">
	<tr>
	  <th colspan="3">{{{Rank_for}}}</th>
	  <th><select name="newrang"><option value="0">{{Novate}}</option>{{#each ranks}}<option value="{{value}}"{{#if selected}} selected="selected"{{/if}}>{{name}}</option>{{/each}}</select></th>
	  <th colspan="5"><input type="submit" value="{{{Save}}}"></th>
	</tr>
</form>
