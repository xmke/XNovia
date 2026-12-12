<!DOCTYPE html>
<html lang="en">
<head><meta name="viewport" content="width=device-width, initial-scale=1"><meta charset="UTF-8"><title>Error</title></head>
<body>
<p>An internal error occurred. Please try again later.</p>
<p><small>Reference: {{reference}}</small></p>
{{#if details}}<ul>{{#each details}}<li><code>{{this}}</code></li>{{/each}}</ul>{{/if}}
</body>
</html>
