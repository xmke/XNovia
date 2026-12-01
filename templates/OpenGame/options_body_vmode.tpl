<center>
<br><br>
{{{language_form}}}
<form action="index.php?page=options&mode=exit" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="519">
    <tr><td class="c" colspan="2">{{options_vacation_active}} {{vacation_until}}</td></tr>
    {{#vacation_can_exit}}
    <tr>
        <th><label for="exit-vacation">{{exit_vacations}}</label></th>
        <th><input id="exit-vacation" name="exit_modus" type="checkbox"></th>
    </tr>
    <tr><th colspan="2"><input type="submit" value="{{save_settings}}"></th></tr>
    {{/vacation_can_exit}}
</table>
</form>
</center>
