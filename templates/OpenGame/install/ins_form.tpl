<tr>
  <th colspan="2">
<br><label for="server_language">{{ins_form_language}}:</label>
<select id="server_language" data-change="navigate">
{{#each languages}}
  <option value="index.php?mode=ins&amp;page=1&amp;lang={{code}}"{{#if selected}} selected{{/if}}>{{name}}</option>
{{/each}}
</select><br />
{{ins_tx_language}}<br /><br />
{{ins_tx_inst1}}<br /><br />
{{{ins_tx_inst2}}}<br /><br />
{{ins_tx_inst3}}<br /><br />
<table width="270" border="0" align="center" cellpadding="0" cellspacing="0">
  <tr>
    <td>{{ins_form_server}}:</td>
    <td><input type="text" name="host" value="localhost" size="20"></td>
  </tr>
  <tr>
    <td>{{ins_form_db}}:</td>
    <td><input type="text" name="db" value="" size="20"></td>
  </tr>
  <tr>
    <td>{{ins_form_prefix}}:</td>
    <td><input type="text" name="prefix" value="game_" size="20"></td>
  </tr>
  <tr>
    <td>{{ins_form_login}}:</td>
    <td><input type="text" name="user" value="" size="20"></td>
  </tr>
  <tr>
    <td>{{ins_form_pass}}:</td>
    <td><input type="password" name="passwort" value="" size="20"></td>
  </tr>
</table>
<br>{{ins_tx_acc1}}<br>
{{ins_tx_acc2}}<br><br>
<table width="270" border="0" align="center" cellpadding="0" cellspacing="0">
  <tr>
    <td>{{ins_acc_user}}:</td>
    <td><input name="adm_user" size="20" maxlength="20" type="text" data-keypress="no-angle-brackets"></td>
  </tr>
  <tr>
    <td>{{ins_acc_pass}}:</td>
    <td><input name="adm_pass" size="20" maxlength="20" type="password" data-keypress="no-angle-brackets"></td>
  </tr>
  <tr>
    <td>{{ins_acc_email}}:</td>
    <td><input name="adm_email" size="20" maxlength="40" type="text" data-keypress="no-angle-brackets"></td>
  </tr>
  <tr>
    <td>{{ins_acc_planet}}:</td>
    <td><input name="adm_planet" size="20" maxlength="20" type="text" data-keypress="no-angle-brackets"></td>
  </tr>
</table>
<br>
</th>
</tr>
<tr>
  <th colspan="2"><input type="button" name="next" data-click="submit" value="{{ins_btn_inst}}" ></th>
</tr>