<br>
<form method="post" action="index.php?page=alliance&mode=admin&amp;edit=members" style="display:inline">
    <input type="hidden" name="csrf_token" value="{{{csrf_token}}}">
    <button type="submit" name="kick" value="{{{id}}}" data-confirm="{{You_are_sure_want_kick_to}}" onclick="return confirm(this.dataset.confirm);">
        <img src="skins/epicblue/pic/abort.gif" alt="{{{Expel_user}}}">
    </button>
</form>&nbsp;<a data-tooltip="{{Set_range}}" href="index.php?page=alliance&mode=admin&amp;edit=members&amp;rank={{{id}}}"><img src="skins/epicblue/pic/key.gif" border="0"></a>