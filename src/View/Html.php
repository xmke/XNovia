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
    /**
     * Lines of a text for a template: text, and br before every line but the first (nl2br).
     *
     * @return list<array{text: string, br: bool}>
     */
    public static function lines(string $text): array
    {
        if ($text === '') {
            return [];
        }
        return array_map(static fn (string $line, int $index): array => ['text' => $line, 'br' => $index > 0], $lines = preg_split('/\r\n|\r|\n/', $text), array_keys($lines));
    }

    public static function escape(mixed $value): string
    {
        // Existing entities are kept: some legacy columns are stored pre-escaped.
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    /**
     * Attributes showing $html in a tooltip on mouse over (scripts/actions.js), e.g.
     * '<a href="#"' . Html::tooltip($html) . '>'. $options are overLIB words ("STICKY DELAY 750").
     */
    public static function tooltip(string $html, string $options = 'STICKY MOUSEOFF DELAY 750 CENTER OFFSETX -40 OFFSETY -40'): string
    {
        return ' data-tooltip-html="' . self::escape($html) . '" data-tooltip-options="' . self::escape($options) . '"';
    }
}
