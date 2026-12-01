<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

/**
 * Output escaping for the HTML built by the page scripts.
 */
final class Html
{
    /**
     * Escape a value for an HTML text node or a quoted attribute.
     */
    public static function escape(mixed $value): string
    {
        // Existing entities are kept: some legacy columns are stored pre-escaped.
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    /**
     * onmouseover attribute value showing $html in an overlib tooltip: the markup is
     * encoded as a JavaScript string, then escaped for a double-quoted attribute.
     */
    public static function tooltip(string $html, string $options = ', STICKY, MOUSEOFF, DELAY, 750, CENTER, OFFSETX, -40, OFFSETY, -40'): string
    {
        $json = json_encode($html, JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        return htmlspecialchars('return overlib(' . $json . $options . ');', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
