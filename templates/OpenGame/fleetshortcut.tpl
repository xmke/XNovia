{{#with form}}
<form method="POST"><table border="0" cellpadding="0" cellspacing="1" width="519">
<tr height="20">
	<td colspan="2" class="c">{{#if edit}}Editer: {{name}} [{{galaxy}}:{{system}}:{{planet}}]{{/if}}{{^edit}}{{../shortcut_header}}{{/edit}}</td>
</tr><tr height="20"><th>
	{{#if edit}}<input type="hidden" name="a" value="{{index}}">{{/if}}
	<input type="text" name="n" value="{{name}}" size="32" maxlength="32"{{^edit}} title="Name"{{/edit}}>
	<input type="text" name="g" value="{{galaxy}}" size="3" maxlength="1"{{^edit}} title="Galaxie"{{/edit}}>
	<input type="text" name="s" value="{{system}}" size="3" maxlength="3"{{^edit}} title="Sonnensystem"{{/edit}}>
	<input type="text" name="p" value="{{planet}}" size="3" maxlength="3"{{^edit}} title="Planet"{{/edit}}>
	<select name="t">
		<option value="1"{{#if type_planet}} selected{{/if}}>{{../fl_planet}}</option>
		<option value="2"{{#if type_debris}} selected{{/if}}>{{../fl_ruins}}</option>
		<option value="3"{{#if type_moon}} selected{{/if}}>Lune</option>
	</select>
</th></tr><tr>
	<th>{{#if edit}}<input type="reset" value="{{../sys_reset}}"> <input type="submit" value="{{../sys_save}}"> <input type="submit" name="delete" value="{{../sys_delete}}">{{/if}}{{^edit}}<input type="reset" value="Zur&uuml;cksetzen"> <input type="submit" value="Enregistrer">{{/edit}}</th>
</tr>
<tr><td colspan="2" class="c"><a href="index.php?page=fleetshortcut">{{#if edit}}{{../sys_back}}{{/if}}{{^edit}}{{../shortcut_delete}}{{/edit}}</a></td></tr>
</table></form>
{{/with}}
{{#with list}}
<table border="0" cellpadding="0" cellspacing="1" width="519">
<tr height="20">
	<td colspan="2" class="c">{{../shortcut_title}} (<a href="index.php?page=fleetshortcut&amp;mode=add">{{../shortcut_add}}</a>)</td>
</tr>
{{#if has_shortcuts}}
{{#each rows}}<tr height="20">{{#each cells}}<th><a href="index.php?page=fleetshortcut&amp;a={{index}}">{{name}} {{galaxy}}:{{system}}:{{planet}}{{suffix}}</a></th>{{/each}}{{#if pad}}<th></th>{{/if}}</tr>{{/each}}
{{/if}}
{{^has_shortcuts}}
<tr><th colspan="2">{{../shortcut_none}}</th></tr>
{{/has_shortcuts}}
<tr><td colspan="2" class="c"><a href="index.php?page=fleet">{{../sys_back}}</a></td></tr>
</table>
{{/with}}
