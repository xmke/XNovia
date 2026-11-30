<?php

namespace Xmke\Xnova\Common;

final class SerializedArray
{
    public static function decode(mixed $value): array
    {
        if (!is_string($value) || $value === '') {
            return [];
        }

        set_error_handler(static function (int $level, string $message): never {
            throw new \ErrorException($message, 0, $level);
        }, E_WARNING | E_NOTICE);
        try {
            $decoded = unserialize($value, ['allowed_classes' => false]);
            return is_array($decoded) ? $decoded : [];
        } catch (\ErrorException) {
            return [];
        } finally {
            restore_error_handler();
        }
    }
}
