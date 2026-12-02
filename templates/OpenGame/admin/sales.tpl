<style nonce="{{csp_nonce}}">
.xn-sales{max-width:780px;margin:10px auto;text-align:left}
.xn-sales-head{border:1px solid #415680;background:#344566 url(skins/epicblue/img/bg2.gif);padding:10px 12px;margin-bottom:12px}
.xn-sales-head h2{margin:0 0 6px;font-size:14px;color:#e6ebfb;background:url(skins/epicblue/img/bg1.gif);border:1px solid #415680;padding:4px 8px}
.xn-sales-head p{margin:6px 0;line-height:1.5}
.xn-sales-summary{display:inline-block;padding:2px 10px;border:1px solid #415680;background:#2b3a55;font-weight:700}
.xn-sales-summary.is-on{color:#ffd700;border-color:#b8960c}
.xn-sales-saved{color:#7cfc00;font-weight:700;margin-left:10px}
.xn-sales-group{border:1px solid #415680;margin-bottom:12px;background:rgba(52,69,102,.85)}
.xn-sales-group-head{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:url(skins/epicblue/img/bg1.gif);border-bottom:1px solid #415680;padding:4px 8px;font-weight:700}
.xn-sales-group-head .xn-sales-count{color:#ffd700;font-weight:400;margin-left:6px}
.xn-sales-bulk{font-weight:400}
.xn-sales-bulk input[type=number]{width:44px;text-align:center}
.xn-sales-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px;padding:8px}
.xn-sales-card{position:relative;border:1px solid #415680;background:#344566 url(skins/epicblue/img/bg2.gif);padding:6px;text-align:center;overflow:hidden;transition:border-color .15s,box-shadow .15s}
.xn-sales-card:hover{border-color:#6f86b8}
.xn-sales-card.is-on{border-color:#ffd700;box-shadow:0 0 6px rgba(255,215,0,.45)}
.xn-sales-card img{display:block;width:90px;height:90px;margin:0 auto 4px;border:1px solid #415680}
.xn-sales-card.is-on img{border-color:#b8960c}
.xn-sales-status{display:inline-block;padding:2px 10px;border:1px solid #415680;background:#2b3a55;font-weight:700;color:#8fa0c6}
.xn-sales-status.is-on{color:#ffd700;border-color:#b8960c}
.xn-sales-error{color:#ff6060;font-weight:700}
.xn-sales-settings{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 8px}
.xn-sales-setting{display:flex;flex-direction:column;gap:4px;border:1px solid #415680;background:#2b3a55;padding:6px 8px;font-weight:700}
.xn-sales-setting small{font-weight:400;color:#8fa0c6}
.xn-sales-setting input[type=number]{width:46px;text-align:center}
.xn-sales-all.is-on{border-color:#ffd700;box-shadow:0 0 6px rgba(255,215,0,.45);color:#ffd700}
.xn-sales-name{display:block;min-height:26px;line-height:13px;font-weight:700;margin-bottom:4px}
.xn-sales-field input{width:46px;text-align:center}
.xn-sales-state{display:block;margin-top:3px;color:#8fa0c6}
.xn-sales-card.is-on .xn-sales-state{color:#ffd700;font-weight:700}
.xn-sales-ribbon{position:absolute;top:9px;right:-26px;width:96px;transform:rotate(45deg);background:#c9a100;color:#1d2638;font-weight:700;font-size:10px;padding:1px 0;box-shadow:0 1px 3px rgba(0,0,0,.5)}
.xn-sales-ribbon[hidden]{display:none}
.xn-sales-actions{display:flex;justify-content:center;gap:10px;padding:10px;border:1px solid #415680;background:#344566}
.xn-sales-actions input{padding:3px 14px;cursor:pointer}
</style>
<form class="xn-sales" action="index.php?page=admin/sales" method="post">
	<div class="xn-sales-head">
		<h2>{{adm_sales_title}}</h2>
		<p>{{explain}}</p>
		<span class="xn-sales-status{{#running}} is-on{{/running}}">{{status}}</span>
		{{#saved}}<span class="xn-sales-saved">{{adm_sales_saved}}</span>{{/saved}}
		{{#error}}<p class="xn-sales-error">{{error}}</p>{{/error}}
		<div class="xn-sales-settings">
			<label class="xn-sales-setting">
				<span>{{adm_sales_end_label}}</span>
				<input type="datetime-local" name="ends_at" value="{{ends_at}}" min="{{min_date}}">
			</label>
			<label class="xn-sales-setting xn-sales-all{{#all_active}} is-on{{/all_active}}" data-sales-all>
				<span>{{adm_sales_all}}</span>
				<span>-<input type="number" name="sale[all]" value="{{all_discount}}" min="0" max="{{max}}" step="1" data-sales-all-input> %</span>
				<small>{{adm_sales_all_explain}}</small>
			</label>
		</div>
		<span class="xn-sales-summary{{#active_count}} is-on{{/active_count}}" data-sales-summary data-template="{{active_template}}">{{active_label}}</span>
	</div>
{{#groups}}
	<div class="xn-sales-group" data-sales-group>
		<div class="xn-sales-group-head">
			<span>{{title}}<span class="xn-sales-count" data-sales-count>{{#active}}({{active}}){{/active}}</span></span>
			<span class="xn-sales-bulk">
				{{adm_sales_whole_type}} :
				<input type="number" min="0" max="{{max}}" step="1" value="0" data-sales-bulk-value> %
				<input type="button" value="{{adm_sales_apply}}" data-sales-bulk>
			</span>
		</div>
		<div class="xn-sales-grid">
{{#rows}}
			<label class="xn-sales-card{{#active}} is-on{{/active}}" data-sales-card>
				<span class="xn-sales-ribbon" data-sales-ribbon{{^active}} hidden{{/active}}>-{{discount}} %</span>
				<img src="{{image}}" alt="" width="90" height="90" loading="lazy">
				<span class="xn-sales-name">{{name}}</span>
				<span class="xn-sales-field">-<input type="number" name="sale[{{key}}]" value="{{discount}}" min="0" max="{{max}}" step="1" data-sales-input> %</span>
				<span class="xn-sales-state" data-sales-state data-off="{{adm_sales_off}}">{{#active}}-{{discount}} %{{/active}}{{^active}}{{adm_sales_off}}{{/active}}</span>
			</label>
{{/rows}}
		</div>
	</div>
{{/groups}}
	<div class="xn-sales-actions">
		<input type="submit" value="{{adm_sales_save}}">
		<input type="submit" name="reset" value="{{adm_sales_reset}}">
	</div>
</form>
<script nonce="{{csp_nonce}}">
(function () {
	var max = {{max}};
	function clamp(value) {
		var n = parseInt(value, 10);
		return isNaN(n) ? 0 : Math.max(0, Math.min(max, n));
	}
	var allInput = document.querySelector('[data-sales-all-input]');
	function refreshCard(card) {
		var own = clamp(card.querySelector('[data-sales-input]').value);
		// An item gets the higher of its own discount and the one on everything.
		var discount = Math.max(own, clamp(allInput.value));
		var ribbon = card.querySelector('[data-sales-ribbon]');
		var state = card.querySelector('[data-sales-state]');
		card.classList.toggle('is-on', discount > 0);
		ribbon.hidden = discount === 0;
		ribbon.textContent = '-' + discount + ' %';
		state.textContent = discount > 0 ? '-' + discount + ' %' : state.getAttribute('data-off');
	}
	function refreshCounts() {
		var total = 0;
		document.querySelectorAll('[data-sales-group]').forEach(function (group) {
			var count = group.querySelectorAll('[data-sales-card].is-on').length;
			group.querySelector('[data-sales-count]').textContent = count > 0 ? '(' + count + ')' : '';
			total += count;
		});
		var summary = document.querySelector('[data-sales-summary]');
		summary.textContent = summary.getAttribute('data-template').replace('%d', total);
		summary.classList.toggle('is-on', total > 0);
	}
	document.querySelectorAll('[data-sales-card]').forEach(function (card) {
		card.querySelector('[data-sales-input]').addEventListener('input', function () {
			refreshCard(card);
			refreshCounts();
		});
	});
	allInput.addEventListener('input', function () {
		document.querySelector('[data-sales-all]').classList.toggle('is-on', clamp(allInput.value) > 0);
		document.querySelectorAll('[data-sales-card]').forEach(refreshCard);
		refreshCounts();
	});
	document.querySelectorAll('[data-sales-card]').forEach(refreshCard);
	refreshCounts();
	document.querySelectorAll('[data-sales-bulk]').forEach(function (button) {
		button.addEventListener('click', function () {
			var group = button.closest('[data-sales-group]');
			var value = clamp(group.querySelector('[data-sales-bulk-value]').value);
			group.querySelectorAll('[data-sales-card]').forEach(function (card) {
				card.querySelector('[data-sales-input]').value = value;
				refreshCard(card);
			});
			refreshCounts();
		});
	});
})();
</script>
