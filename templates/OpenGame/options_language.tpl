<form action="index.php?page=options&mode=language" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="519">
    <tr><td class="c" colspan="2"><label for="options-language">{{options_language_label}}</label></td></tr>
    <tr>
        <th>
            <select id="options-language" name="language">
                {{#each language_options}}<option value="{{code}}" lang="{{code}}"{{#if selected}} selected{{/if}}>{{label}}</option>{{/each}}
            </select>
        </th>
        <th><input type="submit" value="{{options_language_save}}"></th>
    </tr>
    {{#if language_error}}<tr><th colspan="2" role="alert">{{options_language_error}}</th></tr>{{/if}}
    {{#if language_saved}}<tr><th colspan="2" role="status">{{options_language_success}}</th></tr>{{/if}}
</table>
</form>
