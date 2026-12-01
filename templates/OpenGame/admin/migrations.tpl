<br>
<table width="600">
<tr>
	<td class="c" colspan="3">{{adm_mig_title}}</td>
</tr>
<tr>
	<th colspan="2">{{adm_mig_code}}</th><th>{{code_version}}</th>
</tr>
<tr>
	<th colspan="2">{{adm_mig_database}}</th><th>{{database_version}}</th>
</tr>
<tr>
	<td class="c">{{adm_mig_id}}</td><td class="c">{{adm_mig_description}}</td><td class="c">{{adm_mig_status}}</td>
</tr>
{{#migrations}}
<tr>
	<th>{{id}}</th><th style="text-align:left">{{description}}</th><th>{{#pending}}<span style="color:#ff8800">{{/pending}}{{status}}{{#pending}}</span>{{/pending}}</th>
</tr>
{{/migrations}}
{{#has_pending}}
<tr>
	<th colspan="3">
		{{adm_mig_explain}}
		<form action="index.php?page=admin/migrations" method="post">
			<input type="submit" value="{{adm_mig_run}}">
		</form>
	</th>
</tr>
{{/has_pending}}
{{^has_pending}}
<tr>
	<th colspan="3">{{adm_mig_uptodate}}</th>
</tr>
{{/has_pending}}
</table>
