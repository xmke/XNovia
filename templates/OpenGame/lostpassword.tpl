<center>
<br><br>
<h2><font size="5">{{ResetPass}}</font><br>{{servername}}</h2>
{{#notice}}<p>{{notice}}</p>{{/notice}}
<form action="?action=1" method="post">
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
             <th colspan="2"><a href="login.php">Retour a l'accueil</a></th>
           </tr>
    </tbody></table>
       

    </form>

    <form action="lostpassword.php" method="post">
        <input type="hidden" name="csrf_token" value="{{csrf_token}}">
        <input type="hidden" name="action" value="reset">
        <p><label>Code reçu par e-mail <input name="reset_code" required minlength="64" maxlength="64" autocomplete="one-time-code"></label></p>
        <p><label>Nouveau mot de passe <input type="password" name="password" required minlength="12" maxlength="1024" autocomplete="new-password"></label></p>
        <p><label>Confirmation <input type="password" name="confirm_password" required minlength="12" maxlength="1024" autocomplete="new-password"></label></p>
        <p><button type="submit">Changer le mot de passe</button></p>
    </form>

    </center>
