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

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/*
 * Procedural entry points kept for the page scripts. They delegate to the
 * classes in src/ (Security\Csrf, View\Page, View\Template).
 */

function csrfToken(): string
{
    return Csrf::token();
}

function isPostRequest(): bool
{
    return \Xmke\Xnova\Http\Request::isPost();
}

function isValidCsrfToken(mixed $token): bool
{
    return Csrf::isValid($token);
}

function requireCsrfPost(): void
{
    Csrf::requirePost();
}

/**
 * Guard for state-changing links: the token may come from a form (POST) or
 * from a link built with csrfQuery() (GET).
 */
function requireCsrfToken(): void
{
    Csrf::requireToken();
}

/**
 * Query string fragment carrying the CSRF token, for state-changing links.
 */
function csrfQuery(): string
{
    return Csrf::query();
}

function injectCsrfTokens(string $html): string
{
    return Csrf::injectIntoForms($html);
}

/**
 * Escape a value for an HTML text node or a quoted attribute.
 */
function e(mixed $value): string
{
    // Existing entities are kept: some legacy columns are stored pre-escaped.
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

/**
 * onmouseover attribute value showing $html in an overlib tooltip: the markup is
 * encoded as a JavaScript string, then escaped for a double-quoted attribute.
 */
function overlibHandler(string $html, string $options = ', STICKY, MOUSEOFF, DELAY, 750, CENTER, OFFSETX, -40, OFFSETY, -40'): string
{
    $json = json_encode($html, JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
    return htmlspecialchars('return overlib(' . $json . $options . ');', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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

function is_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function AdminMessage($mes, $title = 'Error', $dest = '', $time = '3', $color = 'red'): never
{
    Page::adminMessage((string) $mes, (string) $title, (string) $color);
}

function message($mes, $title = 'Error', $dest = '', $time = '3', $color = 'orange'): never
{
    Page::message((string) $mes, (string) $title, (string) $color);
}

/**
 * Send a full page and end the request.
 */
function display($page, $title = '', $topnav = true, $AdminPage = false): never
{
    Page::display((string) $page, (string) $title, (bool) $topnav, (bool) $AdminPage);
}

/**
 * Usable fields of a planet, including the terraformer bonus.
 */
function CalculateMaxPlanetFields(array $planet): int
{
    global $resource;

    return (int) $planet['field_max'] + ((int) $planet[$resource[33]] * 5);
}
