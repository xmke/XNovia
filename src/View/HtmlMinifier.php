<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

/**
 * Minifies the cached templates: runs of whitespace become one space (what browsers render
 * anyway) and HTML comments go. Script, style, pre and textarea blocks are kept byte for
 * byte, and tags and attributes are never rewritten, so CSP nonces and inline code stay valid.
 * Runs once per template when its cache file is written, not on every request.
 */
final class HtmlMinifier
{
    public static function minify(string $html): string
    {
        $kept = [];
        $html = preg_replace_callback(
            '~<(script|style|pre|textarea)\b[^>]*>.*?</\1\s*>~is',
            static function (array $match) use (&$kept): string {
                $kept[] = $match[0];
                // \x01, not \0: trim() below would eat a \0 ending the template.
                return "\x01" . (count($kept) - 1) . "\x01";
            },
            $html
        ) ?? $html;
        // Comments, except Internet Explorer conditional ones.
        $html = preg_replace('~<!--(?!\[if).*?-->~s', '', $html) ?? $html;
        $html = trim(preg_replace('~\s+~', ' ', $html) ?? $html);
        return preg_replace_callback('~\x01(\d+)\x01~', static fn (array $match): string => $kept[(int) $match[1]], $html) ?? $html;
    }
}
