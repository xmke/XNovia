
<!DOCTYPE html>
<html lang="{{page_language}}">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{title}}</title>
<link rel="shortcut icon" href="favicon.ico" type="image/x-icon" />
{{#if defined_login}}
    <link rel="stylesheet" type="text/css" href="css/styles.css?v={{asset_v}}">
    <link rel="stylesheet" type="text/css" href="css/about.css?v={{asset_v}}">
{{/if}}
{{^defined_login}}
	<link rel="stylesheet" type="text/css" href="{{skin_path}}formate.css?v={{asset_v}}" />
	<link rel="stylesheet" type="text/css" href="css/layout.css?v={{asset_v}}" />
{{/defined_login}}




<meta http-equiv="content-type" content="text/html; charset={{ENCODING}}" />
<script src="scripts/countdown.js?v={{asset_v}}"></script>
<script src="scripts/tooltip.js?v={{asset_v}}" defer></script>
<script src="scripts/actions.js?v={{asset_v}}" defer></script>
<script nonce="{{csp_nonce}}">if (window.opener) { document.documentElement.classList.add('xn-popup'); }</script>
<link rel="stylesheet" href="css/responsive.css?v={{asset_v}}">
</head>
<body{{#if body_class}} class="{{body_class}}"{{/if}}>
