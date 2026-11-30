<?php
/**
 * This file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function isPostRequest(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function isValidCsrfToken(mixed $token): bool
{
    return is_string($token) && hash_equals(csrfToken(), $token);
}

function requireCsrfPost(): void
{
    if (!isPostRequest()) {
        http_response_code(405);
        header('Allow: POST');
        exit;
    }

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit;
    }
}

/**
 * Guard for state-changing links: the token may come from a form (POST) or
 * from a link built with csrfQuery() (GET).
 */
function requireCsrfToken(): void
{
    if (!isValidCsrfToken($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? null)) {
        http_response_code(403);
        exit;
    }
}

/**
 * Query string fragment carrying the CSRF token, for state-changing links.
 */
function csrfQuery(): string
{
    return 'csrf_token=' . rawurlencode(csrfToken());
}

/**
 * Add the CSRF token to every POST form of a rendered page that lacks it, so
 * that the global POST check in common.php is satisfied by all game forms.
 */
function injectCsrfTokens(string $html): string
{
    $field = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
    return preg_replace_callback(
        '~<form\b[^>]*\bmethod\s*=\s*["\']?post\b[^>]*>~i',
        static fn (array $match): string => $match[0] . $field,
        preg_replace('~<input\b[^>]*\bname\s*=\s*["\']?csrf_token\b[^>]*>~i', '', $html)
    );
}

/**
 * Escape a value for an HTML text node or a quoted attribute.
 */
function e(mixed $value): string
{
    // Existing entities are kept: some legacy columns are stored pre-escaped.
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

function escapeAllianceUrl(string $storedUrl): string
{
    $url = trim(html_entity_decode($storedUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true) || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    return htmlspecialchars($url);
}

function renderAllianceText(string $text): string
{
    $escaped = htmlspecialchars($text);
    $escaped = preg_replace(
        '~\[fc\](#[0-9a-f]{3,8}|[a-z]{1,20})\[/fc\](.*?)\[/f\]~is',
        '<span style="color:$1">$2</span>',
        $escaped
    );
    $escaped = preg_replace_callback('~\[img\](.*?)\[/img\]~is', static function (array $match): string {
        $url = escapeAllianceUrl($match[1]);
        return $url === '' ? $match[0] : '<img src="' . $url . '" alt="">';
    }, $escaped);
    return nl2br($escaped);
}

function renderMessageBody(array $message): string
{
    $text = stripslashes($message['message_text'] ?? '');
    if (in_array((int) $message['message_type'], [1, 2], true)) {
        $text = preg_replace('~<br\b[^>]*>~i', "\n", $text);
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }
    return nl2br($text);
}

function check_urlaubmodus ($user) {
	if ($user['urlaubs_modus'] == 1) {
		message("Vous êtes en mode vacances!", $title = $user['username'], $dest = "", $time = "3");
	}
}

function check_urlaubmodus_time () {
	global $user, $game_config;
	if ($game_config['urlaubs_modus_erz'] == 1) {
		$begrenzung             = 86400; //24x60x60= 24h
		$urlaub_modus_time      = $user['urlaubs_modus_time'];
		$urlaub_modus_time_soll = $urlaub_modus_time + $begrenzung;
		$time_jetzt             = time();
		if ($user['urlaubs_modus'] == 1 && $urlaub_modus_time_soll > $time_jetzt) {
			$soll_datum = date("d.m.Y", $urlaub_modus_time_soll);
			$soll_uhrzeit = date("H:i:s", $urlaub_modus_time_soll);
			message("Vous êtes en mode vacances!<br>Le mode vacance dure jusque $soll_datum $soll_uhrzeit<br>	Ce n'est qu'après cette période que vous pouvez changer vos options.", "Mode vacance");
		}
	}
}

// ----------------------------------------------------------------------------------------------------------------
//
// Validate an email address.
//
function is_email($email) {
	return(preg_match("/^[-_.[:alnum:]]+@((([[:alnum:]]|[[:alnum:]][[:alnum:]-]*[[:alnum:]])\.)+(ad|ae|aero|af|ag|ai|al|am|an|ao|aq|ar|arpa|as|at|au|aw|az|ba|bb|bd|be|bf|bg|bh|bi|biz|bj|bm|bn|bo|br|bs|bt|bv|bw|by|bz|ca|cc|cd|cf|cg|ch|ci|ck|cl|cm|cn|co|com|coop|cr|cs|cu|cv|cx|cy|cz|de|dj|dk|dm|do|dz|ec|edu|ee|eg|eh|er|es|et|eu|fi|fj|fk|fm|fo|fr|ga|gb|gd|ge|gf|gh|gi|gl|gm|gn|gov|gp|gq|gr|gs|gt|gu|gw|gy|hk|hm|hn|hr|ht|hu|id|ie|il|in|info|int|io|iq|ir|is|it|jm|jo|jp|ke|kg|kh|ki|km|kn|kp|kr|kw|ky|kz|la|lb|lc|li|lk|lr|ls|lt|lu|lv|ly|ma|mc|md|mg|mh|mil|mk|ml|mm|mn|mo|mp|mq|mr|ms|mt|mu|museum|mv|mw|mx|my|mz|na|name|nc|ne|net|nf|ng|ni|nl|no|np|nr|nt|nu|nz|om|org|pa|pe|pf|pg|ph|pk|pl|pm|pn|pr|pro|ps|pt|pw|py|qa|re|ro|ru|rw|sa|sb|sc|sd|se|sg|sh|si|sj|sk|sl|sm|sn|so|sr|st|su|sv|sy|sz|tc|td|tf|tg|th|tj|tk|tm|tn|to|tp|tr|tt|tv|tw|tz|ua|ug|uk|um|us|uy|uz|va|vc|ve|vg|vi|vn|vu|wf|ws|ye|yt|yu|za|zm|zw)$|(([0-9][0-9]?|[0-1][0-9][0-9]|[2][0-4][0-9]|[2][5][0-5])\.){3}([0-9][0-9]?|[0-1][0-9][0-9]|[2][0-4][0-9]|[2][5][0-5]))$/i", $email));
}

// ----------------------------------------------------------------------------------------------------------------
//
// Show an admin message with an optional redirect.
//
function AdminMessage ($mes, $title = 'Error', $dest = '', $time = '3', $color= 'red') {
	global $MustacheEngine;
	
	$parse['color'] = $color;
	$parse['title'] = $title;
	$parse['mes']   = $mes;

	$page = $MustacheEngine->render(gettemplate('admin/message_body'), $parse);

	display ($page, $title, false, true);
}

// ----------------------------------------------------------------------------------------------------------------
//
// Show a message with an optional redirect.
//
function message($mes, $title = 'Error', $dest = "", $time = "3", $color = 'orange') {
	global $MustacheEngine;

    $parse['color'] = $color;
    $parse['title'] = $title;
    $parse['mes']   = $mes;

    $page = $MustacheEngine->render(gettemplate('message_body'), $parse);

    display ($page, $title, false, true);
}

// ----------------------------------------------------------------------------------------------------------------
//
// Render a page in the selected layout.
//
// $page      -> la page
// $title     -> le titre de la page
// $topnav    -> Whether to show resources.
// $metatags  -> S'il y a quelques actions particulieres a faire ...
// $AdminPage -> Whether this is an admin page.
function display ($page, $title = '', $topnav = true, $AdminPage = false) {
	global $link, $user, $planetrow, $MustacheEngine, $StartPageGeneration, $SqlQueries;
	if(!defined('FRAMES_PAGE')){
		
		$DisplayPage  = "";
		if(!defined('IN_INSTALL')){
			if (!$AdminPage) {
				$DisplayPage  = StdUserHeader ($title);
			} else {
				$DisplayPage  = AdminUserHeader ($title);
			}
		}else{
			$DisplayPage  = InstallHeader ($title);
		}
		
	
		if ($topnav) {
			$DisplayPage .= ShowTopNavigationBar( $user, $planetrow );
		}
		$DisplayPage .= "<center>\n". $page ."\n</center>\n";
		
		$DisplayPage .= $MustacheEngine->render(gettemplate('overall_footer'), array());
		echo injectCsrfTokens($DisplayPage);
		if(!defined('IN_INSTALL')){
			$EndPageGeneration = getmicrotime();

			echo "\r\n<br />Page générée en ".round($EndPageGeneration-$StartPageGeneration, 3) ." secondes avec ".$SqlQueries." requêtes.<br />\r\n";
		}


	}else{
		echo injectCsrfTokens($page);
	}
	

	die();
}

// ----------------------------------------------------------------------------------------------------------------
//
// Entete de page
//
function StdUserHeader ($title = '') {
	global $user, $langInfos, $MustacheEngine;

	$parse             = $langInfos;
	$parse['title']    = $title;
    $parse['page_language'] = \Xmke\Xnova\Common\Language::resolve($user['lang'] ?? null);
	//@todo remove

	$parse['defined_login'] = defined('LOGIN') && LOGIN == true ? true : false;
	
	$parse['-body-']  = ""; //  class=\"style\" topmargin=\"0\" leftmargin=\"0\" marginwidth=\"0\" marginheight=\"0\">";
	return $MustacheEngine->render(gettemplate('simple_header'), $parse);
}

// ----------------------------------------------------------------------------------------------------------------
//
// Entete de page administration
//
function AdminUserHeader ($title = '', $metatags = '') {
	global $user, $langInfos, $MustacheEngine;

	$parse           = $langInfos;
	$parse['title']  = $title;
    $parse['page_language'] = \Xmke\Xnova\Common\Language::resolve($user['lang'] ?? null);
	$parse['-meta-'] = ($metatags) ? $metatags : "";
	$parse['-body-'] = "<body>"; //  class=\"style\" topmargin=\"0\" leftmargin=\"0\" marginwidth=\"0\" marginheight=\"0\">";
	return $MustacheEngine->render(gettemplate('admin/simple_header'), $parse);
}

// ----------------------------------------------------------------------------------------------------------------
//
// Entete de page d'installation du jeu
//
function InstallHeader ($title = '', $metatags = '') {
	global $langInfos, $MustacheEngine;

	$parse           = $langInfos;
	$parse['title']  = $title;
	$parse['-meta-'] = ($metatags) ? $metatags : "";
	$parse['-body-'] = "<body>"; //  class=\"style\" topmargin=\"0\" leftmargin=\"0\" marginwidth=\"0\" marginheight=\"0\">";
	return $MustacheEngine->render(gettemplate('install/simple_header'), $parse);
}



// ----------------------------------------------------------------------------------------------------------------
//
// Calculate available planet fields.
//
function CalculateMaxPlanetFields (&$planet) {
	global $resource;

	return $planet["field_max"] + ($planet[ $resource[33] ] * 5);
}
