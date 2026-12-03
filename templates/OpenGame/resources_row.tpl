<tr>
	<th height="22">{{type}} ({{level}} {{level_type}})</th>
	<th><span style="color:#ffffff">{{{metal_type}}}</span></th>
	<th><span style="color:#ffffff">{{{crystal_type}}}</span></th>
	<th><span style="color:#ffffff">{{{deuterium_type}}}</span></th>
	<th><span style="color:#ffffff">{{{energy_type}}}</span></th>
	<th>
		<select name="{{name}}" size="1">
		{{#each options}}<option value="{{value}}"{{#if selected}} selected="selected"{{/if}}>{{value}}%</option>{{/each}}
		</select>
	</th>
</tr>