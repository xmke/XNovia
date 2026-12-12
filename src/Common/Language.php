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

    /** Lobby setting (Core\Config) holding the server language, chosen at the installation. */
    public const SERVER_SETTING = 'default_language';

    private static ?string $server = null;

    /**
     * Languages of the language folder: code => name ($langInfos['NAME'] of its lang_info.cfg).
     *
     * @return array<string, string>
     */
    public static function available(): array
    {
        static $available;
        if ($available !== null) {
            return $available;
        }
        $available = [];
        foreach (glob(dirname(__DIR__, 2) . '/language/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $code = basename($directory);
            if (!preg_match('~^[a-z]{2,3}$~D', $code) || !is_readable("{$directory}/lang_info.cfg") || !is_readable("{$directory}/options.mo")) {
                continue;
            }
            $langInfos = [];
            include "{$directory}/lang_info.cfg";
            $available[$code] = is_string($langInfos['NAME'] ?? null) ? $langInfos['NAME'] : strtoupper($code);
        }
        return $available;
    }

    /**
     * Language of the server: that of the visitors and of the new players. Chosen at the
     * installation (lobby setting SERVER_SETTING); the default language before.
     */
    public static function server(): string
    {
        if (self::$server === null) {
            $code = null;
            try {
                if (\Xmke\Xnova\Core\Config::exists()) {
                    $code = \Xmke\Xnova\Core\Config::forUniverse(0)[self::SERVER_SETTING] ?? null;
                }
            } catch (\Throwable) {
                // No database yet (installation, update pending): the default language.
            }
            self::$server = is_string($code) && isset(self::available()[$code]) ? $code : self::DEFAULT_LANGUAGE;
        }
        return self::$server;
    }

    /** Set the server language for this request (the installer, before the setting exists). */
    public static function useServer(string $code): void
    {
        self::$server = isset(self::available()[$code]) ? $code : self::DEFAULT_LANGUAGE;
    }

    /**
     * Load a language file (e.g. "overview", "admin/interface") into the global $lang:
     * the default language first, then the player's language over it.
     */
    /** Loads several language files (.mo) in this order. */
    public static function loadAll(string ...$files): void
    {
        foreach ($files as $file) {
            self::load($file);
        }
    }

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
        $localized = $directory . self::current() . '/' . $file . $extension;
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

    /** Language of the request: the player's (universe), else the lobby account's, else the server's. */
    public static function current(): string
    {
        global $user;
        return self::resolve($user['lang'] ?? \Xmke\Xnova\Lobby\Account::current()['lang'] ?? null);
    }

    public static function resolve(mixed $code): string
    {
        return is_string($code) && isset(self::available()[$code]) ? $code : self::server();
    }
}
