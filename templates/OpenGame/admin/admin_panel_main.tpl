<nav class="adm-tabs" aria-label="{{adm_panel_ttl}}">
	<a class="adm-tab{{#tab_usr_search}} is-active{{/tab_usr_search}}" href="index.php?page=admin/panel&action=usr_search">{{adm_search_pl}}</a>
	<a class="adm-tab{{#tab_ip_search}} is-active{{/tab_ip_search}}" href="index.php?page=admin/panel&action=ip_search">{{adm_search_ip}}</a>
	<a class="adm-tab{{#tab_usr_data}} is-active{{/tab_usr_data}}" href="index.php?page=admin/panel&action=usr_data">{{adm_stat_play}}</a>
	<a class="adm-tab{{#tab_usr_level}} is-active{{/tab_usr_level}}" href="index.php?page=admin/panel&action=usr_level">{{adm_mod_level}}</a>
</nav>
<div class="adm-stack">
{{{adm_sub_form1}}}
{{{adm_sub_form2}}}{{#colonies}}<div class="adm-card adm-medium"><div class="adm-card-head"><h3>{{adm_colony}}</h3></div><table class="adm-table"><tbody>{{#list}}<tr><td>{{id}}</td><td>{{kind}}</td><td>[{{galaxy}}:{{system}}:{{planet}}]</td><td class="adm-left">{{name}}</td></tr>{{/list}}</tbody></table></div>{{/colonies}}
{{#technologies}}<div class="adm-card adm-medium"><div class="adm-card-head"><h3>{{adm_technos}}</h3></div><table class="adm-table"><tbody>{{#list}}<tr><td class="adm-left">{{name}}</td><td class="adm-num">{{level}}</td></tr>{{/list}}</tbody></table></div>{{/technologies}}
</div>
