<div id="leftmenu" class="style">
<div id="menu">
<br>
<table class="xn-menu-table">
<tr><td colspan="2" class="xn-menu-server">{{servername}}<br>(<a href="index.php?page=changelog" class="xn-menu-release">{{XNovaRelease}}</a>)</td></tr>
<tr><td colspan="2"><a href="index.php?page=lobby" class="xn-menu-lobby">{{lm_lobby}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-title">{{devlp}}</td></tr>
<tr><td colspan="2"><a href="index.php?page=overview" accesskey="g">{{Overview}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-separator"></td></tr>
<tr><td colspan="2"><a href="index.php?page=buildings" accesskey="b">{{Buildings}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=buildings&mode=research" accesskey="r">{{Research}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=buildings&mode=fleet" accesskey="f">{{Shipyard}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=buildings&mode=defense" accesskey="d">{{Defense}}</a></td></tr>
{{#enable_officers}}
<tr><td colspan="2"><a href="index.php?page=officers" accesskey="o">{{Officers}}</a></td></tr>
{{/enable_officers}}
{{#enable_commanders}}
<tr><td colspan="2"><a href="index.php?page=commanders">{{Commanders}}</a></td></tr>
{{/enable_commanders}}
{{#enable_marchand}}
<tr><td colspan="2"><a href="index.php?page=merchant">{{Merchant}}</a></td></tr>
{{/enable_marchand}}
{{#enable_market}}
<tr><td colspan="2"><a href="index.php?page=market">{{Market}}</a></td></tr>
{{/enable_market}}
{{#enable_stock}}
<tr><td colspan="2"><a href="index.php?page=stock_exchange">{{StockExchange}}</a></td></tr>
{{/enable_stock}}
<tr><td colspan="2" class="xn-menu-title">{{navig}}</td></tr>
<tr><td colspan="2"><a href="index.php?page=alliance" accesskey="a">{{Alliance}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=fleet" accesskey="t">{{Fleet}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=messages" accesskey="c">{{Messages}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-title">{{observ}}</td></tr>
<tr><td colspan="2"><a href="index.php?page=galaxy&mode=0" accesskey="s">{{Galaxy}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=galaxy2" accesskey="s">NEWGALAXY</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=empire" accesskey="i">{{Imperium}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=resources" accesskey="r">{{Resources}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=techtree" accesskey="g">{{Technology}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-separator"></td></tr>
<tr><td colspan="2"><a href="index.php?page=records" accesskey="3">{{Records}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=stat" accesskey="k">{{Statistics}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=search" accesskey="b">{{Search}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=banned" accesskey="3">{{blocked}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-title">{{commun}}</td></tr>
<tr><td colspan="2"><a href="index.php?page=buddy" data-popup="" accesskey="c">{{Buddylist}}</a></td></tr>
{{#enable_announces}}
<tr><td colspan="2"><a href="index.php?page=announcements">{{Announcements}}</a></td></tr>
{{/enable_announces}}
{{#enable_notes}}
<tr><td colspan="2"><a href="index.php?page=notes" data-popup="Report" accesskey="n">{{Notes}}</a></td></tr>
{{/enable_notes}}
<tr><td colspan="2"><a href="{{forum_url}}" accesskey="1">{{Board}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=declare_shared_ip" accesskey="1">{{multi}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=rules" accesskey="c">{{Rules}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=contact" accesskey="3">{{Contact}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=support">{{Support}}</a></td></tr>
<tr><td colspan="2"><a href="index.php?page=options" accesskey="o">{{Options}}</a></td></tr>
{{#userIsAdmin}}
<tr><td colspan="2"><a href="index.php?page=admin/overview" class="xn-menu-admin">*Admin*</a></td></tr>
{{/userIsAdmin}}
{{#link_enable}}
<tr><td colspan="2"><a href="{{link_url}}" target="_blank" rel="noopener">{{link_name}}</a></td></tr>
{{/link_enable}}
<tr><td colspan="2"><a href="index.php?page=logout&{{logout_query}}" accesskey="s" class="xn-menu-logout">{{Logout}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-title">{{infog}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_game}}</td><td>x {{lm_tx_game}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_fleet}}</td><td>x {{lm_tx_fleet}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_serv}}</td><td>x {{lm_tx_serv}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_energy}}</td><td>x {{lm_tx_energy}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_queue}}</td><td>{{lm_tx_queue}}</td></tr>
</table>
</div>
</div>
<script src="scripts/leftmenu.js?v={{asset_v}}" defer></script>
