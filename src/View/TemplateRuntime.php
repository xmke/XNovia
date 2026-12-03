<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use LightnCandy\Runtime;
use LightnCandy\SafeString;

/**
 * Runtime of the compiled templates (see Template). Truth follows PHP: {{#if}}, {{#unless}}
 * and {{^name}} treat 0, "0", "", null, false and [] as false (Handlebars only treats "",
 * 0, null, false and [] so, keeping "0", the common value of the database columns, true).
 */
final class TemplateRuntime extends Runtime
{
    /**
     * {{var}} when it is not compiled inline (see Template::load()): existing entities are kept,
     * as some legacy columns (planet names) are stored pre-escaped.
     */
    public static function enc($cx, $var)
    {
        if ($var instanceof SafeString) {
            return (string) $var;
        }
        return htmlspecialchars(static::raw($cx, $var), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    /**
     * {{#if var}} and {{#unless var}}.
     */
    public static function ifvar($cx, $v, $zero)
    {
        return is_object($v) || (bool) $v;
    }

    /**
     * {{^var}}.
     */
    public static function isec($cx, $v)
    {
        return !is_object($v) && !$v;
    }
}
