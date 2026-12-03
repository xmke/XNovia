<form class="adm-form adm-stack adm-medium" action="index.php?page=admin/settings" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<input type="hidden" name="opt_save" value="1">

<div class="adm-card">
	<div class="adm-card-head"><h3>{{{adm_opt_game_settings}}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="o-name">{{{adm_opt_game_name}}}</label><div class="adm-control"><input id="o-name" class="adm-w-l" name="game_name" value="{{game_name}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-gspeed">{{{adm_opt_game_gspeed}}}</label><div class="adm-control"><input id="o-gspeed" class="adm-w-s" name="game_speed" value="{{game_speed}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-fspeed">{{{adm_opt_game_fspeed}}}</label><div class="adm-control"><input id="o-fspeed" class="adm-w-s" name="fleet_speed" value="{{fleet_speed}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-pspeed">{{{adm_opt_game_pspeed}}}</label><div class="adm-control"><input id="o-pspeed" class="adm-w-s" name="resource_multiplier" maxlength="8" value="{{resource_multiplier}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-espeed">{{{adm_opt_game_espeed}}}</label><div class="adm-control"><input id="o-espeed" class="adm-w-s" name="energy_multiplier" maxlength="8" value="{{energy_multiplier}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-stat">{{{stat_settings_desc}}}</label><div class="adm-control">{{{stat_desc}}} <input id="o-stat" class="adm-w-s" name="stat_settings" value="{{stat_settings}}" type="text"> {{{stat_units}}}</div></div>
	<div class="adm-row"><label class="adm-label" for="o-forum">{{{adm_opt_game_forum}}}</label><div class="adm-control"><input id="o-forum" class="adm-w-l" name="forum_url" maxlength="254" value="{{forum_url}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-closed">{{{adm_opt_game_online}}}</label><div class="adm-control"><input id="o-closed" name="closed"{{{closed}}} type="checkbox"></div></div>
	<div class="adm-row is-stacked"><label class="adm-label" for="o-reason">{{{adm_opt_game_offreaso}}}</label><div class="adm-control"><textarea id="o-reason" name="close_reason" rows="4">{{close_reason}}</textarea></div></div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{{adm_opt_plan_settings}}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="o-fields">{{{adm_opt_plan_initial}}}</label><div class="adm-control"><input id="o-fields" class="adm-w-s" name="initial_fields" maxlength="80" value="{{initial_fields}}" type="text"><span class="adm-unit">cases</span></div></div>
	<div class="adm-row"><label class="adm-label" for="o-metal">{{{adm_opt_plan_base_inc}}}{{{Metal}}}</label><div class="adm-control"><input id="o-metal" class="adm-w-s" name="metal_basic_income" maxlength="2" value="{{metal_basic_income}}" type="text"><span class="adm-unit">/ h</span></div></div>
	<div class="adm-row"><label class="adm-label" for="o-crystal">{{{adm_opt_plan_base_inc}}}{{{Crystal}}}</label><div class="adm-control"><input id="o-crystal" class="adm-w-s" name="crystal_basic_income" maxlength="2" value="{{crystal_basic_income}}" type="text"><span class="adm-unit">/ h</span></div></div>
	<div class="adm-row"><label class="adm-label" for="o-deut">{{{adm_opt_plan_base_inc}}}{{{Deuterium}}}</label><div class="adm-control"><input id="o-deut" class="adm-w-s" name="deuterium_basic_income" maxlength="2" value="{{deuterium_basic_income}}" type="text"><span class="adm-unit">/ h</span></div></div>
	<div class="adm-row"><label class="adm-label" for="o-energy">{{{adm_opt_plan_base_inc}}}{{{Energy}}}</label><div class="adm-control"><input id="o-energy" class="adm-w-s" name="energy_basic_income" maxlength="2" value="{{energy_basic_income}}" type="text"><span class="adm-unit">/ h</span></div></div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{{adm_opt_control_pages}}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="o-ann">{{{enable_the_anounces}}}</label><div class="adm-control"><input type="hidden" name="enable_announces_" value="0"><input id="o-ann" name="enable_announces_" value="1" type="checkbox"{{#enable_announces_on}} checked{{/enable_announces_on}}></div></div>
	<div class="adm-row"><label class="adm-label" for="o-merch">{{{enable_the_marchand}}}</label><div class="adm-control"><input type="hidden" name="enable_marchand_" value="0"><input id="o-merch" name="enable_marchand_" value="1" type="checkbox"{{#enable_marchand_on}} checked{{/enable_marchand_on}}></div></div>
	<div class="adm-row"><label class="adm-label" for="o-notes">{{{enable_the_notes}}}</label><div class="adm-control"><input type="hidden" name="enable_notes_" value="0"><input id="o-notes" name="enable_notes_" value="1" type="checkbox"{{#enable_notes_on}} checked{{/enable_notes_on}}></div></div>
	<div class="adm-row"><label class="adm-label" for="o-link">{{{adm_opt_menu_link_enable}}}</label><div class="adm-control"><input type="hidden" name="enable_link_" value="0"><input id="o-link" name="enable_link_" value="1" type="checkbox"{{#enable_link_on}} checked{{/enable_link_on}}></div></div>
	<div class="adm-row"><label class="adm-label" for="o-ltext">{{{adm_opt_menu_link_text}}}</label><div class="adm-control"><input id="o-ltext" class="adm-w-l" name="name_link_" value="{{name_link}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-lurl">{{{adm_opt_menu_link_url}}}</label><div class="adm-control"><input id="o-lurl" class="adm-w-l" name="url_link_" value="{{url_link}}" type="text"></div></div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{{multi_bot_settings}}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="o-bot">{{{bot_active}}}</label><div class="adm-control"><input type="hidden" name="bot_enable" value="0"><input id="o-bot" name="bot_enable" value="1" type="checkbox"{{#enable_bot_on}} checked{{/enable_bot_on}}></div></div>
	<div class="adm-row"><label class="adm-label" for="o-botname">{{{bot_name_multi}}}</label><div class="adm-control"><input id="o-botname" class="adm-w-l" name="name_bot" value="{{bot_name}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-botaddr">{{{bot_adress_multi}}}</label><div class="adm-control"><input id="o-botaddr" class="adm-w-l" name="adress_bot" value="{{bot_address}}" type="text"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-botban">{{{bot_ban_duration}}}</label><div class="adm-control"><input id="o-botban" class="adm-w-s" name="duration_ban" value="{{ban_duration}}" type="text"></div></div>
</div>

<div class="adm-card">
	<div class="adm-card-head"><h3>{{{adm_opt_game_oth_info}}}</h3></div>
	<div class="adm-row"><label class="adm-label" for="o-bframe">{{{adm_opt_game_oth_bann}}}<span class="adm-hint">{{{adm_opt_warning1}}}</span></label><div class="adm-control"><input id="o-bframe" name="bannerframe"{{{bannerframe}}} type="checkbox"></div></div>
	<div class="adm-row"><label class="adm-label" for="o-banner">{{{banner}}}</label><div class="adm-control"><input id="o-banner" class="adm-w-l" name="banner_source_post" value="{{banner_source_post}}" type="text"></div></div>
	{{#banner_source_post}}<div class="adm-row is-stacked adm-center"><img src="{{banner_source_post}}" alt="{{banner_source_post}}"></div>{{/banner_source_post}}
	<div class="adm-row"><label class="adm-label" for="o-news">{{{adm_opt_game_oth_news}}}</label><div class="adm-control"><input id="o-news" name="newsframe"{{{newsframe}}} type="checkbox"></div></div>
	<div class="adm-row is-stacked"><div class="adm-control"><textarea name="NewsText" rows="4" aria-label="{{{adm_opt_game_oth_news}}}">{{{NewsTextVal}}}</textarea></div></div>
	<div class="adm-row"><label class="adm-label" for="o-ads">{{{adm_opt_game_oth_adds}}}</label><div class="adm-control"><input id="o-ads" name="googlead"{{{googlead}}} type="checkbox"></div></div>
	<div class="adm-row is-stacked"><div class="adm-control"><textarea name="GoogleAds" rows="4" aria-label="{{{adm_opt_game_oth_adds}}}">{{{GoogleAdVal}}}</textarea></div></div>
	<div class="adm-row"><label class="adm-label" for="o-debug">{{{adm_opt_game_debugmod}}}</label><div class="adm-control"><input id="o-debug" name="debug"{{{debug}}} type="checkbox"></div></div>
</div>

<div class="adm-card"><div class="adm-card-foot"><input class="adm-btn-primary" value="{{{adm_opt_btn_save}}}" type="submit"></div></div>
</form>
