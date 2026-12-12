<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>OGame Clone</title>
	<link rel="stylesheet" type="text/css" href="./{{skin_path}}formate.css">
<link rel="stylesheet" href="css/responsive.css?v={{asset_v}}">
</head>
<center>
<body>
<form method="POST">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
{{#each groups}}
<table border="0" cellpadding="2" cellspacing="1" width="90%">
<tr>
	<td class="c" style="width: 30%"><b>{{title}}</b></td>
	<td class="c" style="width: 10%"><b>{{unit}}</b></td>
	<td class="c" style="width: 15%"><b><span style="color: green">Metal</span></b></td>
	<td class="c" style="width: 15%"><b><span style="color: blue">Crystal</span></b></td>
	<td class="c" style="width: 15%"><b><span style="color: darkred">Deuterium</span></b></td>
	<td class="c" style="width: 10%"><b>Points</b></td>
</tr>
{{#each rows}}
<tr>
	<th style="width: 30%">{{name}}</th>
	<th style="text-align: center; width: 10%"><input type="text" name="{{field}}[]" value="{{value}}" style="width: 30px;"></th>
	<th style="width: 15%"><span style="color: green">{{metal}}</span></th>
	<th style="width: 15%"><span style="color: blue">{{crystal}}</span></th>
	<th style="width: 15%"><span style="color: darkred">{{deuterium}}</span></th>
	<th style="width: 10%">{{points}} ({{share}}%)</th>
</tr>
{{/each}}
<tr>
	<td colspan="4">&nbsp;</td>
	<td class="c">Total: </td>
	<th>{{total}} ({{total_share}}%)</th>
</tr>
</table><br />
{{/each}}
<input type="submit" name="suma" value="Calculate">
<input type="submit" name="reset" value="Reset">
<br /><br />
Points: {{points}}
</form>
</center>
</body>
</html>
