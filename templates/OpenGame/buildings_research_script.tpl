<form id="brp-cancel" class="xn-link-form" action="index.php?page=buildings&mode=research" method="post">
    <input type="hidden" name="csrf_token" value="{{csrf_token}}">
    <input type="hidden" name="tech" value="{{tech_id}}">
    <button class="xn-link" type="submit" name="cmd" value="cancel">{{cancel}}</button>
    {{#tech_planet}}{{on}}<br />{{tech_planet}}{{/tech_planet}}
</form>
<div id="brp" class="z"></div>
<script nonce="{{csp_nonce}}">
xnCountdown('brp', {{tech_time}}, '{{ready}}<br><a href="index.php?page=buildings&amp;mode=research&amp;cp={{tech_home}}">{{continue}}</a>', 'brp-cancel');
</script>