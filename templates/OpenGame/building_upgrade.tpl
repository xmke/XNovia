{{#if allowed}}
<form class="xn-link-form" action="index.php?page=buildings" method="post">
    <input type="hidden" name="csrf_token" value="{{csrf_token}}">
    <input type="hidden" name="building" value="{{i}}">
    <button class="xn-link" type="submit" name="cmd" value="insert"{{#if cost}} data-buy-cost="{{cost}}"{{/if}}{{^ready}} disabled{{/ready}}><font color="{{#if ready}}#00FF00{{/if}}{{^ready}}#FF0000{{/ready}}">{{BuildClickLabel}}</font></button>
</form>
{{/if}}
{{^allowed}}<font color="#FF0000">{{BuildClickLabel}}</font>{{/allowed}}
