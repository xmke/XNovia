
<script src="scripts/cnt.js" type="text/javascript"></script>
<center>
<br>
<form action="{{PHP_SELF}}?mode=change" method="post">
<input type="hidden" name="csrf_token" value="{{csrf_token}}">
<table width="600">

	<td class="c" colspan="5">
	  <b>Usuwanie Konta</b>
	</td>
  </tr>
<tr><th colspan=5>
<font color=black><b><center>
Jeśli Chcesz Usunąć Konto Kliknij W Ten Przycisk A Później Naciśnij <font color=red>Usuń Konto!</font><br>
Po Wykonaniu Tych Czynności Zostaniesz Przeniesiony Do Ustawień.<br>Musisz Jeszcze Raz Nacisnąć <font color=red>Usuń! By Potwierdzić Kasowanie!</font>
</font></b></center>
	</th>
</tr>
<tr>
   <th><font color=black><b><center><input name="db_deaktjava"{{user_db_deaktjava}} type="checkbox" /></font></b></center></th>
   </tr>
   <tr>
      <th colspan="2"><center><input value="Usuń Konto" type="submit"></center></th>
</tr>
     </table>

</table>
</center>
  <script language="JavaScript" src="scripts/wz_tooltip.js"></script>
</body>
</html>