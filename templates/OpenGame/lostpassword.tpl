<center>
<br><br>
<h2><span style="font-size:x-large">{{ResetPass}}</span><br>{{servername}}</h2>
{{#notice}}<p>{{notice}}</p>{{/notice}}
<form action="index.php?page=lostpassword&action=1" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="400">
<tbody><tr>
	 <td colspan="2" class="c"><b>{{PassForm}}</b></td>
</tr><tr>
	<th colspan="2">{{TextPass1}} {{servername}} {{TextPass2}}</th>
    </tr>
      <tr>
       <th>{{pseudo}}:</th>
       <th><input name="pseudo" maxlength="30" size="20" value="" type="text">   </tr>
       <tr>
       <th>{{email}}:</th>
       <th><input name="email" maxlength="50" size="20" value="" type="text">   </th>
      </tr>
           <tr>
         <th colspan="2"><input value="{{ButtonSendPass}}" type="submit"></th>
      </tr>
           <tr>
             <th colspan="2"><a href="index.php?page=login">{{pwreset_back_home}}</a></th>
           </tr>
    </tbody></table>
       

    </form>

    <form action="index.php?page=lostpassword" method="post">
        <input type="hidden" name="csrf_token" value="{{csrf_token}}">
        <input type="hidden" name="action" value="reset">
        <p><label>{{email_code_received}} <input name="reset_code" required minlength="64" maxlength="64" autocomplete="one-time-code"></label></p>
        <p><label>{{pwreset_new_password}} <input type="password" name="password" required minlength="12" maxlength="1024" autocomplete="new-password"></label></p>
        <p><label>{{pwreset_confirm}} <input type="password" name="confirm_password" required minlength="12" maxlength="1024" autocomplete="new-password"></label></p>
        <p><button type="submit">{{pwreset_change}}</button></p>
    </form>

    </center>
