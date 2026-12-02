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

    /**
     * Load a language file (e.g. "overview", "admin/interface") into the global $lang:
     * the default language first, then the player's language over it.
     */
    public static function load(string $file, string $extension = '.mo'): void
    {
        global $lang, $user;

        // Only names of the language folder ("overview", "admin/interface"): no "..", no absolute path.
        if (!preg_match('~^[a-z0-9_]+(?:/[a-z0-9_]+)?$~D', $file) || !in_array($extension, ['.mo', '.cfg'], true)) {
            throw new \InvalidArgumentException('Invalid language file name.');
        }
        $directory = dirname(__DIR__, 2) . '/language/';
        $fallback = $directory . self::DEFAULT_LANGUAGE . '/' . $file . $extension;
        if (is_readable($fallback)) {
            require_once $fallback;
        }
        $localized = $directory . self::resolve($user['lang'] ?? \Xmke\Xnova\Lobby\Account::current()['lang'] ?? null) . '/' . $file . $extension;
        if ($localized !== $fallback && is_readable($localized)) {
            require_once $localized;
        }
    }

    /**
     * Strings of language files in the language $code (the default language underneath),
     * without changing the global $lang: messages written for another player than the one
     * of the request (or from the command line).
     *
     * @param list<string> $files names of .mo files, e.g. ['tech', 'stockexchange']
     * @return array<string|int, mixed>
     */
    public static function strings(mixed $code, array $files): array
    {
        $lang = [];
        $directory = dirname(__DIR__, 2) . '/language/';
        foreach (array_unique([self::DEFAULT_LANGUAGE, self::resolve($code)]) as $language) {
            foreach ($files as $file) {
                if (!preg_match('~^[a-z0-9_]+$~D', $file)) {
                    throw new \InvalidArgumentException('Invalid language file name.');
                }
                $path = "{$directory}{$language}/{$file}.mo";
                if (is_readable($path)) {
                    include $path; // the file fills the local $lang
                }
            }
        }
        return $lang;
    }

    public static function resolve(mixed $code): string
    {
        return is_string($code) && isset(self::available()[$code]) ? $code : self::DEFAULT_LANGUAGE;
    }
}
