<form action="options.php?mode=language" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="519">
    <tr><td class="c" colspan="2"><label for="options-language">{{options_language_label}}</label></td></tr>
    <tr>
        <th>
            <select id="options-language" name="language">
                {{#language_options}}<option value="{{code}}" lang="{{code}}"{{#selected}} selected{{/selected}}>{{label}}</option>{{/language_options}}
            </select>
        </th>
        <th><input type="submit" value="{{options_language_save}}"></th>
    </tr>
    {{#language_error}}<tr><th colspan="2" role="alert">{{options_language_error}}</th></tr>{{/language_error}}
    {{#language_saved}}<tr><th colspan="2" role="status">{{options_language_success}}</th></tr>{{/language_saved}}
</table>
</form>
{{#language_saved}}<script src="scripts/options-language.js" defer></script>{{/language_saved}}
