<script src="scripts/fleets.js?v={{asset_v}}"></script>
<br><center class="xn-scroll">
<table width="519" border="0" cellpadding="0" cellspacing="1">
<tr height="20">
	<td colspan="9" class="c">
		<table border="0" width="100%">
		<tbody><tr>
			<td style="background-color: transparent;">{{fl_title}} {{flying}} {{fl_sur}} {{slots}}</td>
			<td style="background-color: transparent;" align="right">{{expeditions}}/{{expeditions_max}} {{fl_expttl}}</td>
		</tr></tbody></table>
	</td>
</tr><tr height="20">
	<th>{{fl_id}}</th>
	<th>{{fl_mission}}</th>
	<th>{{fl_count}}</th>
	<th>{{fl_from}}</th>
	<th>{{fl_start_t}}</th>
	<th>{{fl_dest}}</th>
	<th>{{{fl_dest_t}}}</th>
	<th>{{fl_back_in}}</th>
	<th>{{fl_order}}</th>
</tr>
{{#each fleets}}
<tr height="20">
	<th>{{index}}</th>
	<th><a>{{mission}}</a>{{#if insured}}<br><a title="{{../ins_insured_title}}">{{../ins_insured}}</a>{{/if}}{{#if returning}}<br><a title="{{../fl_back_to_ttl}}">{{../fl_back_to}}</a>{{/if}}{{^returning}}<br><a title="{{../fl_get_to_ttl}}">{{../fl_get_to}}</a>{{/returning}}</th>
	<th><a title="{{ships}}">{{amount}}</a></th>
	<th>[{{start}}]</th>
	<th>{{start_time}}</th>
	<th>[{{end}}]</th>
	<th>{{end_time}}</th>
	<th><font color="lime"><div id="time_0"><font>{{back_in}}</font></th>
	<th>{{#with orders}}<form action="index.php?page=fleetback" method="post">
		<input name="fleetid" value="{{id}}" type="hidden">
		<input value=" {{../../fl_back_to_ttl}} " type="submit" name="send">
		</form>{{#if attack}}<form action="index.php?page=fleet_group" method="post">
		<input name="fleetid" value="{{id}}" type="hidden">
		<input value=" {{../../fl_associate}} " type="submit">
		</form>{{/if}}{{/with}}{{^orders}}&nbsp;-&nbsp;{{/orders}}</th>
</tr>
{{/each}}
{{^fleets}}
<tr>
	<th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th>
</tr>
{{/fleets}}
{{#if no_slot}}<tr height="20"><th colspan="9"><font color="red">{{fl_noslotfree}}</font></th></tr>{{/if}}
</table></center>
<center>
<form action="index.php?page=fleet_destination" method="post">
<table width="519" border="0" cellpadding="0" cellspacing="1">
<tr height="20">
	<td colspan="4" class="c">{{fl_new_miss}}</td>
</tr>
<tr height="20">
	<th>{{fl_fleet_typ}}</th>
	<th>{{fl_fleet_disp}}</th>
	<th>-</th>
	<th>-</th>
</tr>
{{#each ships}}
<tr height="20">
	<th><a title="{{../fl_fleetspeed}}{{speed}}">{{name}}</a></th>
	<th>{{count}}</th>
	{{#if satellite}}<th></th><th></th>{{/if}}
	{{^satellite}}<th><a href="#" data-click="maxShip shortInfo" data-args="[&quot;ship{{id}}&quot;]">{{../fl_selmax}}</a> </th>
	<th><input name="ship{{id}}" size="10" inputmode="numeric" value="0" data-focus="clear-zero" data-blur="restore-zero" alt="{{name}}{{max}}" data-change="shortInfo" data-keyup="shortInfo" /></th>{{/satellite}}
</tr>
{{/each}}
<tr height="20">
{{^have_ships}}
	<th colspan="4">{{fl_noships}}</th>
</tr>
<tr height="20"><th colspan="4"><input type="submit" value=" {{fl_continue}} " /></th>
{{/have_ships}}
{{#if have_ships}}
	<th colspan="2"><a href="#" data-click="noShips shortInfo">{{fl_unselectall}}</a></th>
	<th colspan="2"><a href="#" data-click="maxShips shortInfo">{{fl_selectall}}</a></th>
</tr>
{{#if slot_free}}<tr height="20"><th colspan="4"><input type="submit" value=" {{fl_continue}} " /></th>{{/if}}
{{/if}}
</tr>
</table>
{{#each ships}}
<input type="hidden" name="maxship{{id}}" value="{{max}}" />
<input type="hidden" name="consumption{{id}}" value="{{consumption}}" />
<input type="hidden" name="speed{{id}}" value="{{speed}}" />
<input type="hidden" name="capacity{{id}}" value="{{capacity}}" />
{{/each}}
<input type="hidden" name="galaxy" value="{{galaxy}}" />
<input type="hidden" name="system" value="{{system}}" />
<input type="hidden" name="planet" value="{{planet}}" />
<input type="hidden" name="planet_type" value="{{planet_type}}" />
<input type="hidden" name="mission" value="{{mission}}" />
<input type="hidden" name="target_mission" value="{{mission}}" />
</form>
</center>
