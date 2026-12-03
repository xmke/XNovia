<center>
<br><br>
{{{language_form}}}
<form action="index.php?page=options&mode=change" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="519">
<tbody>
<tr>
	<td class="c" colspan="2">{{userdata}}</td>
</tr><tr>
	<th>{{username}}</th>
	<th><input name="db_character" size="20" maxlength="64" value="{{opt_usern_data}}" type="text" autocomplete="username"></th>
</tr><tr>
	<th colspan="2"><a href="index.php?page=lobby/account">{{options_account_in_lobby}}</a></th>
</tr><tr>
	<td class="c" colspan="2">{{general_settings}}</td>
</tr><tr>
	<th>{{opt_lst_ord}}</th>
	<th>
		<select name="settings_sort">
			<option value="sort_id"{{#if planetsort_id}} selected{{/if}}>{{options_sort_age}}</option>
			<option value="sort_name"{{#if planetsort_name}} selected{{/if}}>{{options_sort_name}}</option>
			<option value="sort_coord"{{#if planetsort_coords}} selected{{/if}}>{{options_sort_coordinates}}</option>
		</select>
	</th>
</tr><tr>
	<th>{{opt_lst_cla}}</th>
	<th>
		<select name="settings_order">
			<option value="DESC"{{#if planetsortorder_desc}} selected{{/if}}>{{options_sort_desc}}</option>
			<option value="ASC"{{#if planetsortorder_asc}} selected{{/if}}>{{options_sort_asc}}</option>
		</select>
	</th>
</tr><tr>
	<td class="c" colspan="2">{{galaxyvision_options}}</td>
</tr><tr>
	<th><a title="{{spy_cant_tip}}">{{spy_cant}}</a></th>
	<th><input name="spy_probe_count" maxlength="2" size="2" value="{{opt_probe_data}}" type="text"></th>
</tr><tr>
	<th>{{tooltip_time}}</th>
	<th><input name="settings_tooltiptime" maxlength="2" size="2" value="{{opt_toolt_data}}" type="text"> {{seconds}}</th>
</tr><tr>
	<th>{{mess_ammount_max}}</th>
	<th><input name="settings_fleetactions" maxlength="2" size="2" value="{{opt_fleet_data}}" type="text"></th>
</tr><tr>
	<th>{{show_ally_logo}}</th>
	<th><input name="settings_allylogo" type="checkbox"{{#if opt_allyl_data}} checked{{/if}}></th>
</tr><tr>
	<th>{{shortcut}}</th>
	<th>{{show}}</th>
</tr><tr>
	<th><img src="{{skin_path}}img/e.gif" alt="">   {{spy}}</th>
	<th><input name="settings_esp" type="checkbox"{{#if user_settings_esp}} checked{{/if}}></th>
</tr><tr>
	<th><img src="{{skin_path}}img/m.gif" alt="">   {{write_a_messege}}</th>
	<th><input name="settings_wri" type="checkbox"{{#if user_settings_wri}} checked{{/if}}></th>
</tr><tr>
	<th><img src="{{skin_path}}img/b.gif" alt="">   {{add_to_buddylist}}</th>
	<th><input name="settings_bud" type="checkbox"{{#if user_settings_bud}} checked{{/if}}></th>
</tr><tr>
	<th><img src="{{skin_path}}img/r.gif" alt="">   {{attack_with_missile}}</th>
	<th><input name="settings_mis" type="checkbox"{{#if user_settings_mis}} checked{{/if}}></th>
</tr><tr>
	<td class="c" colspan="2">{{delete_vacations}}</td>
</tr><tr>
	<th><a title="{{vacations_tip}}">{{mode_vacations}}</a></th>
	<th><input name="vacation_mode" type="checkbox"></th>
</tr><tr>
	<th><a title="{{deleteaccount_tip}}">{{deleteaccount}}</a></th>
	<th><input name="delete_account" type="checkbox"{{#if opt_delac_data}} checked{{/if}}></th>
</tr><tr>
	<th colspan="2"><input value="{{save_settings}}" type="submit"></th>
</tr>
</tbody>
</table>
</form>
</center>
