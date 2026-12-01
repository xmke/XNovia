<div id="leftmenu" class="style">
<div id="menu">
<br>
<table class="xn-menu-table">
<tr><td colspan="2" class="xn-menu-server">{{servername}}<br>(<a href="changelog.php" class="xn-menu-release">{{XNovaRelease}}</a>)</td></tr>
<tr><td colspan="2" class="xn-menu-title">{{devlp}}</td></tr>
<tr><td colspan="2"><a href="overview.php" accesskey="g">{{Overview}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-separator"></td></tr>
<tr><td colspan="2"><a href="buildings.php" accesskey="b">{{Buildings}}</a></td></tr>
<tr><td colspan="2"><a href="buildings.php?mode=research" accesskey="r">{{Research}}</a></td></tr>
<tr><td colspan="2"><a href="buildings.php?mode=fleet" accesskey="f">{{Shipyard}}</a></td></tr>
<tr><td colspan="2"><a href="buildings.php?mode=defense" accesskey="d">{{Defense}}</a></td></tr>
<tr><td colspan="2"><a href="officers.php" accesskey="o">{{Officers}}</a></td></tr>
{{#enable_marchand}}
<tr><td colspan="2"><a href="merchant.php">{{Merchant}}</a></td></tr>
{{/enable_marchand}}
<tr><td colspan="2" class="xn-menu-title">{{navig}}</td></tr>
<tr><td colspan="2"><a href="alliance.php" accesskey="a">{{Alliance}}</a></td></tr>
<tr><td colspan="2"><a href="fleet.php" accesskey="t">{{Fleet}}</a></td></tr>
<tr><td colspan="2"><a href="messages.php" accesskey="c">{{Messages}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-title">{{observ}}</td></tr>
<tr><td colspan="2"><a href="galaxy.php?mode=0" accesskey="s">{{Galaxy}}</a></td></tr>
<tr><td colspan="2"><a href="galaxy2.php" accesskey="s">NEWGALAXY</a></td></tr>
<tr><td colspan="2"><a href="empire.php" accesskey="i">{{Imperium}}</a></td></tr>
<tr><td colspan="2"><a href="resources.php" accesskey="r">{{Resources}}</a></td></tr>
<tr><td colspan="2"><a href="techtree.php" accesskey="g">{{Technology}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-separator"></td></tr>
<tr><td colspan="2"><a href="records.php" accesskey="3">{{Records}}</a></td></tr>
<tr><td colspan="2"><a href="stat.php" accesskey="k">{{Statistics}}</a></td></tr>
<tr><td colspan="2"><a href="search.php" accesskey="b">{{Search}}</a></td></tr>
<tr><td colspan="2"><a href="banned.php" accesskey="3">{{blocked}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-title">{{commun}}</td></tr>
<tr><td colspan="2"><a href="buddy.php" data-popup="" accesskey="c">{{Buddylist}}</a></td></tr>
{{#enable_announces}}
<tr><td colspan="2"><a href="announcements.php">{{Announcements}}</a></td></tr>
{{/enable_announces}}
{{#enable_notes}}
<tr><td colspan="2"><a href="notes.php" data-popup="Report" accesskey="n">{{Notes}}</a></td></tr>
{{/enable_notes}}
<tr><td colspan="2"><a href="{{forum_url}}" accesskey="1">{{Board}}</a></td></tr>
<tr><td colspan="2"><a href="declare_shared_ip.php" accesskey="1">{{multi}}</a></td></tr>
<tr><td colspan="2"><a href="rules.php" accesskey="c">{{Rules}}</a></td></tr>
<tr><td colspan="2"><a href="contact.php" accesskey="3">{{Contact}}</a></td></tr>
<tr><td colspan="2"><a href="options.php" accesskey="o">{{Options}}</a></td></tr>
{{#userIsAdmin}}
<tr><td colspan="2"><a href="admin/overview.php" class="xn-menu-admin">*Admin*</a></td></tr>
{{/userIsAdmin}}
{{#link_enable}}
<tr><td colspan="2"><a href="{{link_url}}" target="_blank" rel="noopener">{{link_name}}</a></td></tr>
{{/link_enable}}
<tr><td colspan="2"><a href="logout.php?{{logout_query}}" accesskey="s" class="xn-menu-logout">{{Logout}}</a></td></tr>
<tr><td colspan="2" class="xn-menu-title">{{infog}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_game}}</td><td>x {{lm_tx_game}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_fleet}}</td><td>x {{lm_tx_fleet}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_serv}}</td><td>x {{lm_tx_serv}}</td></tr>
<tr class="xn-menu-info"><td>{{lm_ifo_queue}}</td><td>{{lm_tx_queue}}</td></tr>
</table>
</div>
</div>
<script src="scripts/leftmenu.js" defer></script>
