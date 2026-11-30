<h2>Vérification de l’adresse e-mail</h2>
<p>{{email}}</p>
{{#notice}}<p>{{notice}}</p>{{/notice}}
{{#verified}}<p>Cette adresse peut être utilisée pour récupérer votre compte.</p>{{/verified}}
{{^verified}}
<form action="verify-email.php" method="post">
    <input type="hidden" name="csrf_token" value="{{csrf_token}}">
    <button type="submit" name="action" value="send">Envoyer un code de vérification</button>
</form>
<form action="verify-email.php" method="post">
    <input type="hidden" name="csrf_token" value="{{csrf_token}}">
    <label>Code reçu par e-mail <input name="email_code" autocomplete="one-time-code" minlength="64" maxlength="64" required></label>
    <button type="submit" name="action" value="confirm">Vérifier l’adresse</button>
</form>
{{/verified}}
<p><a href="options.php">Retour aux options</a></p>
