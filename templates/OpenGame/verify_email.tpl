<h2>{{email_verify_heading}}</h2>
<p>{{email}}</p>
{{#notice}}<p>{{notice}}</p>{{/notice}}
{{#verified}}<p>{{email_verify_intro}}</p>{{/verified}}
{{^verified}}
<form action="index.php?page=verify-email" method="post">
    <input type="hidden" name="csrf_token" value="{{csrf_token}}">
    <button type="submit" name="action" value="send">{{email_verify_send_code}}</button>
</form>
<form action="index.php?page=verify-email" method="post">
    <input type="hidden" name="csrf_token" value="{{csrf_token}}">
    <label>{{email_code_received}} <input name="email_code" autocomplete="one-time-code" minlength="64" maxlength="64" required></label>
    <button type="submit" name="action" value="confirm">{{email_verify_button}}</button>
</form>
{{/verified}}
<p><a href="index.php?page=lobby/account">{{email_back_to_options}}</a></p>
