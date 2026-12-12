<form id="rnd-fill-next" class="adm-form adm-card adm-narrow" action="index.php?page=admin/random_players" method="post">
	<div class="adm-card-head"><h3>{{rnd_fill}}</h3></div>
	<div class="adm-card-body">
		<p class="adm-gold">{{progress}}</p>
		<p class="adm-muted">{{free_slots}}</p>
		<p class="adm-muted">{{rnd_fill_wait}}</p>
	</div>
	<input type="hidden" name="mode" value="fill">
	<input type="hidden" name="profile" value="{{profile}}">
	<input type="hidden" name="created" value="{{created}}">
	<input type="hidden" name="started" value="{{started}}">
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{rnd_fill_continue}}"></div>
</form>
<script nonce="{{csp_nonce}}">
// Next step at once: the page stays until the universe is full (the button continues by hand).
document.getElementById('rnd-fill-next').submit();
</script>
