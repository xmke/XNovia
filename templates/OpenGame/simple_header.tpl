
<!DOCTYPE html>
<html lang="{{page_language}}">
<head>
<title>{{title}}</title>
<link rel="shortcut icon" href="favicon.ico" type="image/x-icon" />
{{#defined_login}}
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/about.css">
{{/defined_login}}
{{^defined_login}}
	<link rel="stylesheet" type="text/css" href="skins/epicblue/formate.css" />
	<link rel="stylesheet" type="text/css" href="css/layout.css" />
{{/defined_login}}




<meta http-equiv="content-type" content="text/html; charset={{ENCODING}}" />
<script type="text/javascript" src="scripts/overlib.js"></script>
<script>if (window.opener) { document.documentElement.classList.add('xn-popup'); }</script>
</head>
<body{{#body_class}} class="{{body_class}}"{{/body_class}}>
