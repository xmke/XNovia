<br>
<form action="index.php?page=alliance&mode=circular&sendmail=1" method="post">
  <table width="519">
	<tr>
	  <td class="c" colspan="2">{{{Send_circular_mail}}}</td>
	</tr>
	<tr>
	  <th>{{{Destiny}}}</th>
	  <th>
		<select name="r">
		  <option value="0">{{All_players}}</option>{{#each ranks}}<option value="{{value}}">{{name}}</option>{{/each}}
		</select>
	  </th>
	</tr>

	<tr>
	  <th>{{{Text_mail}}} (<span id="cntChars">0</span> / 5000 {{{characters}}})</th>
	  <th>
	    <textarea name="text" cols="60" rows="10" data-keyup="cntchar" data-args="[5000]"></textarea>
	  </th>
	</tr>
	<tr>
	  <td class="c"><a href="index.php?page=alliance">{{{Back}}}</a></td>
	  <td class="c">
		<input type="reset" value="{{{Clear}}}">
		<input type="submit" value="{{{Send}}}">
	  </td>
	</tr>
  </table>
</form>
