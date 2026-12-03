<div style="top: 10px;" id="content">
<br><br>
<center>

<form action="" method="post" id="galaxy_form">
<input id="auto" value="dr" type="hidden">
<table border="0"> 
  <tr>
    <td>
      <table>
        <tbody><tr>
         <td class="c" colspan="3">{{Galaxy}}</td>
        </tr>
        <tr>
          <td class="l"><input name="galaxyLeft" value="&lt;-" type="button"></td>
          <td class="l"><input name="galaxy" value="{{ViewGalaxy}}" size="5" maxlength="3" tabindex="1" type="text">
          </td><td class="l"><input name="galaxyRight" value="-&gt;" type="button"></td>
        </tr>
       </tbody></table>
      </td>
      <td>
       <table>
        <tbody><tr>
         <td class="c" colspan="3">{{Solar_system}}</td>
        </tr>
         <tr>
         <td class="l"><input name="systemLeft" value="&lt;-" data-click="galaxy_submit" data-args="[&quot;systemLeft&quot;]" type="button"></td>
          <td class="l"><input name="system" value="{{ViewSystem}}" size="5" maxlength="3" tabindex="2" type="text">
          </td><td class="l"><input name="systemRight" value="-&gt;" data-click="galaxy_submit" data-args="[&quot;systemRight&quot;]" type="button"></td>
         </tr>
        </tbody></table>
       </td>
      </tr>
      <tr>
        <td colspan="2" align="center"> <input value="{{Show}}" type="submit"></td>
      </tr>
     </table>
</form>
   <table width="569">
<tbody><tr>
	<td class="c" colspan="8">{{Solar_system_at}} {{ViewGalaxy}}:{{ViewSystem}}</td>
	</tr>
	<tr>
	  <td class="c">{{Pos}}</td>
	  <td class="c">{{Planet}}</td>
	  <td class="c">{{Name}}</td>
	  <td class="c">{{Moon}}</td>
	  <td class="c">{{Debris}}</td>
	  <td class="c">{{Player}}</td>
	  <td class="c">{{Alliance}}</td>
	  <td class="c">{{Actions}}</td>
	</tr>
    {{#each ViewData}}
        {{#if existant}}
        <tr>
            <th width="30">{{planet}}</th>
            <th width="30"><img src="{{../skin_path}}planeten/small/s_{{image}}.jpg" height="30" width="30" /></th>
            <th style="white-space: nowrap;" width="130">{{name}}</th>
            {{#if hasMoon}}
            <th style="white-space: nowrap;" width="30">
              <a style="cursor: pointer;" 
                 data-tooltip-content>
                  <template>                 <table width="240">
                  <tr>
                    <td class="c" colspan="2">{{../Moon}} {{moon_name}} [{{../ViewGalaxy}}:{{../ViewSystem}}:{{planet}}]</td>
                  </tr><tr>
                    <th width="80">
                      <img src="{{../skin_path}}planeten/mond.jpg" height="75" width="75" />
                    </th><th>
                      <table>
                        <tr>
                          <td class="c" colspan="2">{{../caracters}}</td>
                        </tr><tr>
                          <th>{{../diameter}}</th>
                          <th>{{moon_diameter}}</th>
                        </tr><tr>
                          <th>{{../temperature}}</th>
                          <th>{{moon_temp_min}}/{{moon_temp_max}}</th>
                        </tr><tr>
                          <td class="c" colspan="2">{{../Actions}}</td>
                        </tr><tr>
                          <th colspan="2" align="center">
                            <a href="index.php?page=fleet&galaxy={{../ViewGalaxy}}&system={{../ViewSystem}}&planet={{planet}}&planettype=3&target_mission=3">{{../mission_transport}}</a><br />
                            <a href="index.php?page=fleet&galaxy={{../ViewGalaxy}}&system={{../ViewSystem}}&planet={{planet}}&planettype=3&target_mission=4">{{../mission_station}}</a><br />
                          </th>
                        </tr>
                      </table>
                    </th>
                    </tr>
                    </table></template>
                  <img src="{{../skin_path}}planeten/small/s_mond.jpg" height="22" width="22" />
                </a>
            </th>

            {{/if}}
            {{^hasMoon}}
              <th></th>
            {{/hasMoon}}
            {{#if hasDebrisField}}
            <th style="background-image: none;" width="30">
              <a style="cursor: pointer;" 
                 data-tooltip-content>
                  <template><table width=240><tr><td class=c colspan=2>{{../Debris}} [{{../ViewGalaxy}}:{{../ViewSystem}}:{{planet}}]</td></tr><tr><th width=80><img src={{../skin_path}}planeten/debris.jpg height=75 width=75 /></th><th><table><tr><td class=c colspan=2>{{../gl_resource}}</td></tr><tr><th>{{../Metal}} </th><th>{{metal_debris}}</th></tr><tr><th>{{../Crystal}} </th><th>{{crystal_debris}}</th></tr><tr><td class=c colspan=2>{{../gl_action}}</td></tr><tr><th colspan=2 align=left><a href="#" data-click="doit" data-args="[8, {{../ViewGalaxy}}, {{../ViewSystem}}, {{planet}}, 2, 1]">{{../gl_recycle}}</a></tr></table></th></tr></table></template>
                  <img src="{{../skin_path}}planeten/debris.jpg" height="22" width="22">
              </a>
            </th>
            {{/if}}
            {{^hasDebrisField}}
              <th></th>
            {{/hasDebrisField}}
            <th width="150">{{username}}</th>
            <th width="80">{{ally_tag}}</th>
            {{#if isMySelf}}
            

            <th style="white-space: nowrap;" width="30">
              <a href="index.php?page=overview&cp={{id}}&re=0">
              <img src="images/r6.png" alt="Vue générale de {{name}}" title="Vue générale de {{name}}" />
              </a>
            </th>
            
            {{/if}}
            {{^isMySelf}}
            <th style="white-space: nowrap;" width="125">
              <a href="#"
                 data-click="doit" data-args="[6, {{../ViewGalaxy}}, {{../ViewSystem}}, {{planet}}, 1, 1]" >
                 <img src="{{../skin_path}}img/e.gif" alt="Espionner" title="Espionner" />
              </a>
              <a href="index.php?page=messages&mode=write&id={{id_owner}}">
                <img src="{{../skin_path}}img/m.gif" alt="Ecrire un message" title="Ecrire un message" />
              </a>
              <a href="index.php?page=buddy&a=2&u={{id_owner}}">
                <img src="{{../skin_path}}img/b.gif" alt="Demander a être amis" title="Demander a être amis" />
              </a>
            </th>
            {{/isMySelf}}

            
	    </tr>
        {{/if}}
        {{^existant}}
        <tr>
            <th width="30">{{planet}}</th>
            <th colspan="7"><span style="color: rgb(95, 127, 108);">Emplacement disponible</span></th>
	    </tr>
        {{/existant}}
	{{/each}}
  <tr>
    <th width="30">{{ExpeditionPosition}}</th>
    <th colspan="7">Espaces infinis</th>
</tr>
	

	<tr>
	  <td class="c" colspan="6">
    {{lbl_ColonizedPlanets}}
    </td>
	  <td class="c" colspan="2">
      <a href="#" 
        data-tooltip-content data-tooltip-options="WIDTH 150">
        <template><table><tr><td class="c" colspan="2">{{Legend}}</td></tr><tr><td width="125">{{Strong_player}}</td><td><span class="strong">f</span></td></tr><tr><td>{{Weak_player}}</td><td><span class="noob">d</span></td></tr><tr><td>{{Way_vacation}}</td><td><span class="vacation">v</span></td></tr><tr><td>{{Pendent_user}}</td><td><span class="banned">s</span></td></tr><tr><td>{{Inactive_7_days}}</td><td><span class="inactive">i</span></td></tr><tr><td>{{Inactive_28_days}}</td><td><span class="longinactive">I</span></td></tr><tr><td>Admin</td><td><span class="espionagereport">A</span></td></tr></table></template>
        {{Legend}}
      </a>
    </td>
	</tr>
	<tr style="display: none;" id="fleetstatusrow">
	  <th colspan="8"><div id="fleetstatus"></div>
		<table style="font-weight: bold;" id="fleetstatustable" width="100%">
		</table>
	  </th>
	</tr>
</table>

</center>
</div>
