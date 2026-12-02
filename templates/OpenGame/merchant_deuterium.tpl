<script nonce="{{csp_nonce}}">
function calcul() {
	var Metal   = document.forms['marchand'].elements['metal'].value;
	var Cristal = document.forms['marchand'].elements['crystal_amount'].value;

	Metal   = Metal * {{mod_ma_res_a}};
	Cristal = Cristal * {{mod_ma_res_b}};

	var Deuterium = Metal + Cristal;
	document.getElementById("deut").innerHTML=Deuterium;

	if (isNaN(document.forms['marchand'].elements['metal'].value)) {
		document.getElementById("deut").innerHTML="{{mod_ma_quantity}}";
	}
	if (isNaN(document.forms['marchand'].elements['crystal_amount'].value)) {
		document.getElementById("deut").innerHTML="{{mod_ma_quantity}}";
	}
}
</script>
<br>
<center>
<form id="marchand" action="index.php?page=merchant" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<input type="hidden" name="ress" value="deuterium">
<table width="569">
<tr>
	<td class="c" colspan="3"><b>{{mod_ma_button}}</b></td>
</tr><tr>
	<th colspan="3">{{{merchant_picture}}}</th>
</tr><tr>
	<th></th>
	<th></th>
	<th>{{mod_ma_exchange_rate}}</th>
</tr><tr>
	<th>{{Deuterium}}</th>
	<th><span id='deut'></span></th>
	<th>{{mod_ma_res}}</th>
</tr><tr>
	<th>{{Metal}}</th>
	<th><input name="metal" type="text" value="0" data-keyup="calcul"/></th>
	<th>{{mod_ma_res_a}}</th>
</tr><tr>
	<th>{{Crystal}}</th>
	<th><input name="crystal_amount" type="text" value="0" data-keyup="calcul"/></th>
	<th>{{mod_ma_res_b}}</th>
</tr><tr>
	<th colspan="3"><input type="submit" value="{{mod_ma_exchange}}" /></th>
</tr>
</table>
</form>
</center>