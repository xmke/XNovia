<script nonce="{{csp_nonce}}">
function f(target_url, win_name) {
var new_win = window.open(target_url, win_name, 'resizable=yes, scrollbars=yes, menubar=no, toolbar=no, width=550, height=280, top=0, left=0');
new_win.focus();
}
</script>
<center>
<br>
<table width="569">
<tr>
	<td class="c" colspan="5">{{title}}</td>
</tr><tr>
	<th colspan="3">{{head_type}}</th>
	<th>{{head_count}}</th>
	<th>{{head_total}}</th>
</tr>
{{#categories}}
<tr>
	<th colspan="3"><a href="index.php?page=messages&amp;mode=show&amp;messcat={{type}} "><font color="#FFFFFF">{{label}}</font></a></th>
	<th><font color="#FFFFFF">{{waiting}}</font></th>
	<th><font color="#FFFFFF">{{total}}</font></th>
</tr>
{{/categories}}
</table>
</center>
