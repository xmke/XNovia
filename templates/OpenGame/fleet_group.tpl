<script src="scripts/fleets.js?v={{asset_v}}"></script>
<center>
<table width="519" border="0" cellpadding="0" cellspacing="1">
<tr height="20">
	<td colspan="9" class="c">{{fg_fleet}} (max. {{slots}})</td>
</tr>
<tr height="20">
	<th>ID</th>
	<th>Mission</th>
	<th>{{fg_count}}</th>
	<th>{{fg_departure}}</th>
	<th>{{fg_arrival_target}}</th>
	<th>{{fg_target}}</th>
	<th>{{fg_arrival_return}}</th>
	<th>{{fg_return_to}}</th>
	<th>{{fg_order}}</th>
</tr>
{{#fleets}}
<tr height="20">
	<th>{{index}}</th>
	<th><a title="">{{{mission}}}</a>{{#returning}} <a title="R&uuml;ckweg">(F)</a>{{/returning}}</th>
	<th><a title="{{ships}}">{{amount}}</a></th>
	<th>[{{start}}]</th>
	<th>{{start_time}}</th>
	<th>[{{end}}]</th>
	<th>{{end_time}}</th>
	<th><font color="lime"><div id="time_0"><font>{{back_in}}</font></div></font></th>
	<th>{{#recall}}<form action="index.php?page=fleetback" method="post">
		<input name="fleetid" value="{{id}}" type="hidden">
		<input value="{{fl_sback}}" type="submit">
	</form>{{/recall}}{{^recall}}&nbsp;{{/recall}}</th>
</tr>
{{/fleets}}
{{^fleets}}
<tr><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th></tr>
{{/fleets}}
{{#no_slot}}<tr height="20"><th colspan="9"><font color="red">{{fg_max_slots}}</font></th></tr>{{/no_slot}}
</table>
</center>
<table width="519" border="0" cellpadding="0" cellspacing="1">
<tr height="20">
	<td class="c" colspan="2">{{fg_group_title}} {{group}}</td>
</tr>
<form action="index.php?page=fleet_group" method="POST">
<input type="hidden" name="fleetid" value="{{fleet_id}}" />
<input type="hidden" name="changename" value="49021" />
<tr height="20">
	<td class="c" colspan="2">{{fg_rename_group}}</td>
</tr>
<tr>
	<th colspan="2"><input name="groupname" value="{{group}}" /> <br /> <input type="submit" value="OK" /></th>
</tr>
</form>
<tr>
	<th>
		<table width="100%" border="0" cellpadding="0" cellspacing="1">
		<tr height="20">
			<td class="c">Invités participants</td>
			<td class="c">{{fg_invite}}</td>
		</tr>
		<tr>
			<th width="50%">
				<select size="5">
					<option>Thunder Storm</option>
				</select>
			</th>
			<form action="index.php?page=flotten1&amp;session=388eb542c1d0" method="POST">
			<input type="hidden" name="order_union" value="49021" />
			<input type="hidden" name="adduser" value="49021" />
			<td><input name="addtogroup" /> <br /><input type="submit" value="OK" /></td>
			</form>
		</tr>
		</table>
	</th>
</tr>
<tr>
</tr>
</table>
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
{{#ships}}
<tr height="20">
	<th><a title="Geschwindigkeit: {{speed}}">{{name}}</a></th>
	<th>{{count}}
		<input type="hidden" name="maxship{{id}}" value="{{max}}"/>
		<input type="hidden" name="consumption{{id}}" value="{{consumption}}"/>
		<input type="hidden" name="speed{{id}}" value="{{speed}}" />
		<input type="hidden" name="galaxy" value="{{galaxy}}"/>
		<input type="hidden" name="system" value="{{system}}"/>
		<input type="hidden" name="planet" value="{{planet}}"/>
		<input type="hidden" name="planet_type" value="{{planet_type}}"/>
		<input type="hidden" name="mission" value="{{target_mission}}"/>
		<input type="hidden" name="capacity{{id}}" value="{{capacity}}" />
	</th>
	{{#satellite}}<th></th><th></th>{{/satellite}}
	{{^satellite}}<th><a href="#" data-click="maxShip shortInfo" data-args="[&quot;ship{{id}}&quot;]">max</a> </th>
	<th><input name="ship{{id}}" size="10" value="0" data-focus="clear-zero" data-blur="restore-zero" alt="{{name}}{{max}}" data-change="shortInfo" data-keyup="shortInfo"/></th>{{/satellite}}
</tr>
{{/ships}}
{{^ships}}
<tr height="20">
	<th colspan="4">{{fl_noships}}</th>
</tr>
<tr height="20">
	<th colspan="4"><input type="button" value="OK" enabled/></th>
</tr>
{{/ships}}
{{#have_ships}}
<tr height="20">
	<th colspan="2"><a href="#" data-click="noShips shortInfo">{{fl_unselectall}}</a></th>
	<th colspan="2"><a href="#" data-click="maxShips shortInfo">{{fl_selectall}}</a></th>
</tr>
{{#slot_free}}<tr height="20"><th colspan="4"><input type="submit" value="OK" /></th></tr>{{/slot_free}}
<tr><th colspan="4">
	<br><center></center><br>
</th></tr>
{{/have_ships}}
</table>
</center>
</form>
