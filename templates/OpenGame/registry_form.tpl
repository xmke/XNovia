<center>
<br/><br/>
<h2><span style="font-size:xx-large">{{registry}}</span><br>{{{servername}}}</h2>
<form action="" method="post" accept-charset="UTF-8">
<table width="438">
<tbody>
	  <tr>
	    <td colspan="2" class="c"><b>{{{form}}}</b></td>
</tr><tr>
	<th width="293">{{GameName}}</th>
    <th width="293"><input name="character" size="20" maxlength="20" type="text" onKeypress="
     if (event.keyCode==60 || event.keyCode==62) event.returnValue = false;
     if (event.which==60 || event.which==62) return false;"></th>
</tr>
<tr>
  <th>{{neededpass}}</th>
  <th><input name="passwrd" size="20" maxlength="20" type="password" onKeypress="
     if (event.keyCode==60 || event.keyCode==62) event.returnValue = false;
     if (event.which==60 || event.which==62) return false;"></th>
</tr>
<tr>
  <th>{{E-Mail}}</th>
  <th><input name="email" size="20" maxlength="40" type="text" onKeypress="
     if (event.keyCode==60 || event.keyCode==62) event.returnValue = false;
     if (event.which==60 || event.which==62) return false;"></th>
</tr>
<tr>
  <th>{{MainPlanet}}</th>
  <th><input name="planet" size="20" maxlength="20" type="text" onKeypress="
     if (event.keyCode==60 || event.keyCode==62) event.returnValue = false;
     if (event.which==60 || event.which==62) return false;"></th>
</tr>
<tr>
{{{captcha_code}}}
<th>{{{affiche}}}</th>
</tr>
<tr>
  <th><input name="rgt" type="checkbox">
    {{accept}}</th>
  <th><input name="submit" type="submit" value="{{signup}}"></th>
</tr>
</table>
</form>
</center>
