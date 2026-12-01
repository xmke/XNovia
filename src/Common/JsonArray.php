<?php

declare(strict_types=1);

namespace Xmke\Xnova\Common;

/**
 * Arrays exchanged with the browser (form fields, cookies) or kept in cache files.
 * JSON instead of serialize(): decoding never creates objects or runs code.
 */
final class JsonArray
{
    private const MAX_LENGTH = 65536;
    private const MAX_DEPTH = 8;

    public static function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public static function decode(mixed $value): array
    {
        if (!is_string($value) || $value === '' || strlen($value) > self::MAX_LENGTH) {
            return [];
        }
        try {
            $decoded = json_decode($value, true, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }
        return is_array($decoded) ? $decoded : [];
    }
}
