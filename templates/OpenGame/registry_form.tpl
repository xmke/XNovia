<center>
<br/><br/>
<h2><span style="font-size:xx-large">{{registry}}</span><br><img src="images/xnova.png" align="top" border="0"></h2>
<form action="" method="post" accept-charset="UTF-8">
<table class="xn-registration" width="438">
<tbody>
	  <tr>
	    <td colspan="2" class="c"><b>{{{form}}}</b></td>
</tr><tr>
	<th width="293">{{GameName}}</th>
    <th width="293"><input name="character" size="20" maxlength="20" type="text" data-keypress="no-angle-brackets"></th>
</tr>
<tr>
  <th>{{neededpass}}</th>
  <th><input name="passwrd" size="20" maxlength="20" type="password" data-keypress="no-angle-brackets"></th>
</tr>
<tr>
  <th>{{E-Mail}}</th>
  <th><input name="email" size="20" maxlength="40" type="text" data-keypress="no-angle-brackets"></th>
</tr>
<tr>
{{#with captcha}}<th>Securite: </th>{{/with}}
<th>{{#with captcha}}{{first}} + {{second}} = <input name="registration_captcha" size="3" maxlength="3" type="text">{{/with}}</th>
</tr>
<tr>
  <th><input name="rgt" type="checkbox">
    {{accept}}</th>
  <th><input name="submit" type="submit" value="{{signup}}"></th>
</tr>
</table>
</form>
</center>
