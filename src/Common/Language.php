<?php

declare(strict_types=1);

namespace Xmke\Xnova\Common;

class Language
{
    public const FRENCH = 'fr';
    public const ENGLISH = 'en';
    public const ITALIAN = 'it';

    public const LANGUAGES = [
        self::ENGLISH,
        self::FRENCH,
        self::ITALIAN
    ];

    public const DEFAULT_LANGUAGE = self::ENGLISH;

    public static function available(): array
    {
        static $available;
        $labels = [self::ENGLISH => 'English', self::FRENCH => 'Français', self::ITALIAN => 'Italiano'];
        $directory = dirname(__DIR__, 2) . '/language';
        return $available ??= array_filter($labels, static fn(string $code): bool =>
            is_readable("{$directory}/{$code}/lang_info.cfg") && is_readable("{$directory}/{$code}/options.mo"),
            ARRAY_FILTER_USE_KEY
        );
    }

    public static function resolve(mixed $code): string
    {
        return is_string($code) && isset(self::available()[$code]) ? $code : self::DEFAULT_LANGUAGE;
    }
}
