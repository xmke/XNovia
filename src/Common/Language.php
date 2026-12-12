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
        // Asked by every request: the folder is listed once per deployment when it cannot change (CompiledFile).
        return $available ??= CompiledFile::remember('languages', static function (): array {
            $available = [];
            foreach (glob(dirname(__DIR__, 2) . '/language/*', GLOB_ONLYDIR) ?: [] as $directory) {
                $code = basename($directory);
                if (!preg_match('~^[a-z]{2,3}$~D', $code) || !is_readable("{$directory}/lang_info.cfg") || !is_readable("{$directory}/options.json")) {
                    continue;
                }
                $langInfos = [];
                include "{$directory}/lang_info.cfg";
                $available[$code] = is_string($langInfos['NAME'] ?? null) ? $langInfos['NAME'] : strtoupper($code);
            }
            return $available;
        });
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

    /** Load catalogs in the given order into the legacy view data. */
    public static function loadAll(string ...$files): void
    {
        foreach ($files as $file) {
            self::load($file);
        }
    }

    public static function load(string $file): void
    {
        global $lang;
        static $loaded = [];
        self::validateCatalogName($file);
        foreach (array_unique([self::DEFAULT_LANGUAGE, self::current()]) as $locale) {
            if (!isset($loaded[$locale][$file])) {
                $lang = array_replace_recursive($lang ?? [], self::catalog($locale, $file));
                $loaded[$locale][$file] = true;
            }
        }
    }

    /**
     * Load catalogs without changing the request language or global view data.
     *
     * @param list<string> $files catalog names, e.g. ['tech', 'admin/interface']
     * @return array<string|int, mixed>
     */
    public static function strings(mixed $code, array $files): array
    {
        $messages = [];
        foreach ($files as $file) {
            self::validateCatalogName($file);
        }
        foreach (array_unique([self::DEFAULT_LANGUAGE, self::resolve($code)]) as $language) {
            foreach ($files as $file) {
                $messages = array_replace_recursive($messages, self::catalog($language, $file));
            }
        }
        return $messages;
    }

    private static function validateCatalogName(string $file): void
    {
        if (!preg_match('~^[a-z0-9_]+(?:/[a-z0-9_]+)?$~D', $file)) {
            throw new \InvalidArgumentException('Invalid language catalog name.');
        }
    }

    /** @return array<string|int, mixed> */
    private static function catalog(string $language, string $file): array
    {
        static $catalogs = [];
        $name = "{$language}/{$file}";
        if (!isset($catalogs[$name])) {
            $path = dirname(__DIR__, 2) . "/language/{$name}.json";
            $messages = LanguageCache::read($name, $path);
            if ($messages === null && is_file($path)) {
                $messages = self::decode($name, $path);
                LanguageCache::write($name, $messages);
            }
            $catalogs[$name] = $messages ?? [];
        }
        return $catalogs[$name];
    }

    /** @return array<string|int, mixed> */
    private static function decode(string $name, string $path): array
    {
        $messages = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($messages)) {
            throw new \UnexpectedValueException("Language catalog {$name} is not a JSON object.");
        }
        return $messages;
    }

    /**
     * Compile every catalog of every language to LanguageCache::DIR.
     *
     * @return int number of catalogs written
     * @throws \RuntimeException when the folder is not writable or a catalog cannot be written
     */
    public static function buildCache(): int
    {
        if (LanguageCache::directory() === '') {
            throw new \RuntimeException(LanguageCache::DIR . ' is not writable.');
        }
        $root = dirname(__DIR__, 2) . '/language';
        $written = 0;
        foreach (array_keys(self::available()) as $code) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/{$code}", \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen("{$root}/{$code}/")));
                if (!preg_match('~^[a-z0-9_]+(?:/[a-z0-9_]+)?\.json$~D', $relative)) {
                    continue;
                }
                $name = $code . '/' . substr($relative, 0, -5);
                if (!LanguageCache::write($name, self::decode($name, $file->getPathname()))) {
                    throw new \RuntimeException("Language catalog {$name} could not be compiled.");
                }
                $written++;
            }
        }
        return $written;
    }

    /**
     * Format an ICU pattern with named arguments. Callers handle escaping for their output context.
     *
     * @param array<string, string|int|float|null> $arguments
     */
    public static function format(string $pattern, array $arguments, ?string $locale = null): string
    {
        if ($pattern === '') {
            return '';
        }

        static $formatters = [];
        $locale ??= self::current();
        $formatter = $formatters[$locale][$pattern] ??= new \MessageFormatter($locale, $pattern);
        $message = $formatter->format($arguments);
        if ($message === false) {
            throw new \RuntimeException($formatter->getErrorMessage());
        }
        return $message;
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
