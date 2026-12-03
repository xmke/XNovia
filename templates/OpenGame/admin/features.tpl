<style nonce="{{csp_nonce}}">
.xn-feat{max-width:780px;margin:10px auto;text-align:left}
.xn-feat-head{border:1px solid #415680;background:#344566 url({{skin_path}}img/bg2.gif);padding:10px 12px;margin-bottom:12px}
.xn-feat-head p{margin:6px 0;line-height:1.5}
.xn-feat-saved{color:#7cfc00;font-weight:700}
.xn-feat-error{color:#ff6060;font-weight:700}
.xn-feat-group{border:1px solid #415680;margin-bottom:12px;background:rgba(52,69,102,.85)}
.xn-feat-group-head{display:flex;align-items:center;justify-content:space-between;gap:8px;background:url({{skin_path}}img/bg1.gif);border-bottom:1px solid #415680;padding:4px 8px;font-weight:700}
.xn-feat-group-head button{font-weight:400;cursor:pointer}
.xn-feat-desc{margin:6px 8px;color:#8fa0c6}
.xn-feat-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px;padding:8px}
.xn-feat-field{display:flex;align-items:center;justify-content:space-between;gap:8px;border:1px solid #415680;background:#2b3a55;padding:4px 8px}
.xn-feat-field input[type=number]{width:96px;text-align:right}
.xn-feat-field small{color:#8fa0c6;font-weight:400}
.xn-feat-actions{display:flex;justify-content:center;padding:10px;border:1px solid #415680;background:#344566}
.xn-feat-actions input{padding:3px 14px;cursor:pointer}
</style>
<form class="xn-feat" action="index.php?page=admin/features" method="post">
	<div class="xn-feat-head">
		<p>{{adm_features_explain}}</p>
		{{#if saved}}<p class="xn-feat-saved">{{adm_features_saved}}</p>{{/if}}
		{{#if error}}<p class="xn-feat-error">{{error}}</p>{{/if}}
	</div>
{{#each groups}}
	<div class="xn-feat-group">
		<div class="xn-feat-group-head">
			<span>{{title}}</span>
			<button type="submit" name="reset" value="{{key}}" formnovalidate>{{../adm_features_reset}}</button>
		</div>
		<p class="xn-feat-desc">{{description}}</p>
		<div class="xn-feat-grid">
		{{#each fields}}
			<label class="xn-feat-field">
				<span>{{label}}<br><small>{{../../adm_features_default}} {{default}}</small></span>
				{{#if switch}}<input name="{{name}}" type="checkbox"{{#if checked}} checked{{/if}}>{{/if}}
				{{^switch}}<input name="{{name}}" type="number" min="{{min}}" max="{{max}}" value="{{value}}" required>{{/switch}}
			</label>
		{{/each}}
		</div>
	</div>
{{/each}}
	<div class="xn-feat-actions"><input type="submit" value="{{adm_features_save}}"></div>
</form>
