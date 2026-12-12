<form class="adm-form adm-card adm-narrow" action="index.php?page=admin/random_players" method="post">
	<div class="adm-card-head"><h3>{{rnd_form}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="rnd-count">{{rnd_count}}</label><div class="adm-control"><input id="rnd-count" class="adm-w-s" type="number" name="count" value="10" min="1" max="{{max_players}}" required></div></div>
	<div class="adm-row">
		<span class="adm-label">{{rnd_fill}}</span>
		<div class="adm-control">
			<label><input type="checkbox" id="rnd-fill" name="mode" value="fill"{{#if can_fill}}{{else}} disabled{{/if}}> {{rnd_fill_label}}</label>
			<div class="adm-muted">{{free_slots}}</div>
		</div>
	</div>
	<div class="adm-row">
		<label class="adm-label" for="rnd-profile">{{rnd_profile}}</label>
		<div class="adm-control">
			<input type="range" id="rnd-profile" name="profile" min="0" max="3" step="1" value="{{default_profile}}" data-labels="{{profile_labels}}">
			<output id="rnd-profile-label" class="adm-gold" for="rnd-profile"></output>
		</div>
	</div>
	<div class="adm-card-body adm-muted">{{rnd_help}} {{rnd_fill_help}}</div>
	<div class="adm-card-foot"><input class="adm-btn-primary" type="submit" value="{{rnd_submit}}"></div>
</form>
<script nonce="{{csp_nonce}}">
(function () {
	var slider = document.getElementById('rnd-profile');
	var label = document.getElementById('rnd-profile-label');
	var labels = slider.getAttribute('data-labels').split('|');
	function update() { label.textContent = labels[slider.value]; }
	slider.addEventListener('input', update);
	update();
	// Filling the universe: no number of players.
	var fill = document.getElementById('rnd-fill');
	var count = document.getElementById('rnd-count');
	function toggle() { count.disabled = fill.checked; }
	fill.addEventListener('change', toggle);
	toggle();
})();
</script>
