<br><br>
<h2>{{rnd_title}}</h2>
<form action="index.php?page=admin/random_players" method="post">
<table width="420" border="0" cellspacing="2" cellpadding="0" style="color:#FFFFFF">
<tr>
	<td class="c" colspan="2">{{rnd_form}}</td>
</tr><tr>
	<th width="180">{{rnd_count}}</th>
	<th><input type="number" name="count" value="10" min="1" max="{{max_players}}" required></th>
</tr><tr>
	<th>{{rnd_profile}}</th>
	<th>
		<input type="range" id="rnd-profile" name="profile" min="0" max="3" step="1" value="{{default_profile}}" data-labels="{{profile_labels}}" style="width:200px">
		<br><output id="rnd-profile-label" for="rnd-profile"></output>
	</th>
</tr><tr>
	<th colspan="2" style="font-weight:normal">{{rnd_help}}</th>
</tr><tr>
	<th colspan="2"><input type="submit" value="{{rnd_submit}}"></th>
</tr>
</table>
</form>
<script nonce="{{csp_nonce}}">
(function () {
	var slider = document.getElementById('rnd-profile');
	var label = document.getElementById('rnd-profile-label');
	var labels = slider.getAttribute('data-labels').split('|');
	function update() { label.textContent = labels[slider.value]; }
	slider.addEventListener('input', update);
	update();
})();
</script>
