<br>
<form method="post" action="alliance.php?mode=admin&amp;edit=members" style="display:inline">
    <input type="hidden" name="csrf_token" value="{{{csrf_token}}}">
    <button type="submit" name="kick" value="{{{id}}}" onclick="return confirm('Etes vous sur de vouloir virer ce joueur ?');">
        <img src="skins/epicblue/pic/abort.gif" alt="{{{Expel_user}}}">
    </button>
</form>&nbsp;<a onmouseover="this.T_WIDTH=98;return escape('Attribuer un rang');" href="alliance.php?mode=admin&edit=members&rank={{{id}}}"><img src="skins/epicblue/pic/key.gif" border=0></a>
<script src="scripts/wz_tooltip.js" type="text/javascript"></script>