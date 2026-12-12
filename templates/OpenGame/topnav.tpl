<header id="header_top">
    <div class="xn-planet">
        <img src="{{skin_path}}planeten/small/s_{{image}}.jpg" height="44" width="44" alt="">
        <select data-change="navigate" aria-label="{{Planet}}">
            {{#each planetlist}}
            <option {{#if currentSelectedPlanet}}selected="selected"{{/if}} value="index.php?page={{../current_page}}&amp;cp={{id}}&amp;re=0">{{name}} [{{galaxy}}:{{system}}:{{planet}}]</option>
            {{/each}}
        </select>
    </div>
    <div id="resources" data-planet="{{planet_id}}" data-resources="{{resources_state}}">
        <div>
            <img src="{{skin_path}}images/metall.gif" height="22" width="42" alt="">
            <strong>{{Metal}}</strong>
            <span data-resource="metal">{{{metal}}}</span>
        </div>
        <div>
            <img src="{{skin_path}}images/kristall.gif" height="22" width="42" alt="">
            <strong>{{Crystal}}</strong>
            <span data-resource="crystal">{{{crystal}}}</span>
        </div>
        <div>
            <img src="{{skin_path}}images/deuterium.gif" height="22" width="42" alt="">
            <strong>{{Deuterium}}</strong>
            <span data-resource="deuterium">{{{deuterium}}}</span>
        </div>
        <div>
            <img src="{{skin_path}}images/energie.gif" height="22" width="42" alt="">
            <strong>{{Energy}}</strong>
            <span data-resource="energy">{{{energy}}}</span>
        </div>
        <div>
            <img src="{{skin_path}}images/message.gif" height="22" width="42" alt="">
            <strong>{{Message}}</strong>
            <a href="index.php?page=messages">{{#if new_messages}}[ {{new_messages}} ]{{/if}}{{^new_messages}}0{{/new_messages}}</a>
        </div>
    </div>
</header>
<script src="scripts/resources.js?v={{asset_v}}" defer></script>
