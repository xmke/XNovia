<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

/**
 * Text written by players (alliance pages, messages, names) made safe for display.
 */
final class UserText
{
    /**
     * Escaped value stored for names typed by players (planet, account).
     */
    public static function sanitize(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * An http(s) URL ready for an attribute, or '' when the stored value is not one.
     */
    public static function url(string $storedUrl): string
    {
        $url = trim(html_entity_decode($storedUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        return htmlspecialchars($url);
    }

    /**
     * Alliance description or internal text: escaped, with the [fc] colour and [img] tags.
     */
    public static function alliance(string $text): string
    {
        $escaped = htmlspecialchars($text);
        $escaped = preg_replace(
            '~\[fc\](#[0-9a-f]{3,8}|[a-z]{1,20})\[/fc\](.*?)\[/f\]~is',
            '<span style="color:$1">$2</span>',
            $escaped
        );
        $escaped = preg_replace_callback('~\[img\](.*?)\[/img\]~is', static function (array $match): string {
            $url = self::url($match[1]);
            return $url === '' ? $match[0] : '<img src="' . $url . '" alt="">';
        }, $escaped);
        return nl2br($escaped);
    }

    /**
     * Message body: player messages (private, alliance) are escaped, game reports keep their markup.
     *
     * @param array<string, mixed> $message messages table row
     */
    public static function message(array $message): string
    {
        $text = stripslashes((string) ($message['message_text'] ?? ''));
        if (in_array((int) $message['message_type'], [1, 2], true)) {
            $text = preg_replace('~<br\b[^>]*>~i', "\n", $text);
            $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }
        return nl2br($text);
    }
}
