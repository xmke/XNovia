<div id="main">
<div id="login">
<div id="login_input">
<form name="formular" action="index.php?page=login" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="400" border="0" cellpadding="0" cellspacing="0">
<tbody>
<tr style="vertical-align: top;">
	<td style="padding-right: 4px;">
		<label for="username">{{User_name}}</label> <input id="username" name="username" value="" type="text">
		<label for="password">{{Password}}</label> <input id="password" name="password" value="" type="password">
	</td>
</tr><tr>
	<td style="padding-right: 4px;">
		<label for="rememberme">{{Remember_me}}</label> <input id="rememberme" name="rememberme" type="checkbox"> <input name="submit" value="{{Login}}" type="submit">
	</td>
</tr><tr>
	<td style="padding-right: 4px;">
		<a href="index.php?page=lostpassword">{{PasswordLost}}</a>
	</td>
</tr>
</tbody>
</table>
</form>
</div>
</div>
<div id="mainmenu" style="margin-top: 20px;">
<a href="index.php?page=reg">{{log_reg}}</a>
<a href="{{forum_url}}">Forum</a>
<a href="index.php?page=contact">Contact</a>
</div>
<div id="rightmenu" class="rightmenu">
<div id="title">{{log_welcome}} {{servername}}</div>
<div id="content">
<center>
<div id="text1">
<div style="text-align: left;"><strong>{{servername}}</strong> {{{log_desc}}} {{servername}}.
</div>
</div>
<div id="register" class="bigbutton" data-click="navigate" data-href="index.php?page=reg"><span style="color:#cc0000">{{log_toreg}}</span></div>
<div id="text2">
<div id="text3">
<center><b><span style="color:#00cc00">{{log_online}}: </span>
<span style="color:#c6c7c6">{{online_users}}</span> - <span style="color:#00cc00">{{log_lastreg}}: </span>
<span style="color:#c6c7c6">{{last_user}}</span> - <span style="color:#00cc00">{{log_numbreg}}:</span> <span style="color:#c6c7c6">{{users_amount}}</span>
</b></center>
</div>
</div>
</center>
</div>
</div>
</div>