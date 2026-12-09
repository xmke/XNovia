<tr data-install="form">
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
<tr data-install="form">
  <th colspan="2"><input type="submit" name="next" value="{{ins_btn_inst}}" ></th>
</tr>
<tr data-install="progress" hidden>
  <th colspan="2">
<br>{{ins_log_title}}<br><br>
<div id="install-log" role="log" aria-live="polite" data-unexpected="{{ins_log_unexpected}}"
  style="height: 320px; overflow: auto; margin: 0 8px; padding: 6px; text-align: left; white-space: pre; font: 12px/1.4 Consolas, 'Courier New', monospace; background: #000; color: #ccc; border: 1px solid #555;"></div>
<p id="install-message" style="margin: 10px 8px;"></p>
</th>
</tr>
<tr data-install="done" hidden>
  <th colspan="2">
{{ins_tx_done2}}<br>
{{{ins_tx_done3}}}<br><br>
<input type="button" data-click="navigate" data-href="../" value="{{ins_btn_login}}">
</th>
</tr>
<tr data-install="failed" hidden>
  <th colspan="2"><input type="button" id="install-retry" value="{{ins_btn_retry}}"></th>
</tr>