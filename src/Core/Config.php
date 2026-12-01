<?php

declare(strict_types=1);

namespace Xmke\Xnova\Core;

/**
 * Game settings stored in the config table, loaded once per request.
 */
final class Config
{
    /** @var array<string, string>|null */
    private static ?array $values = null;

    /**
     * @return array<string, string>
     */
    /**
     * Game settings. They are read from a JSON cache file (cache/config.json)
     * instead of the database on every request; any write to the config table
     * through Database::query() deletes the file.
     */
    public static function all(): array
    {
        if (self::$values === null) {
            $cached = is_file(self::cacheFile()) ? json_decode((string) @file_get_contents(self::cacheFile()), true) : null;
            if (is_array($cached)) {
                self::$values = $cached;
            } else {
                self::$values = [];
                foreach (Database::fetchAll('SELECT config_name, config_value FROM {{table}}', 'config') as $row) {
                    self::$values[$row['config_name']] = $row['config_value'];
                }
                self::writeCache(self::$values);
            }
        }
        return self::$values;
    }

    /**
     * Drop the cached settings (called after the config table changed).
     */
    public static function forgetCache(): void
    {
        self::$values = null;
        if (is_file(self::cacheFile())) {
            @unlink(self::cacheFile());
        }
    }

    private static function cacheFile(): string
    {
        return dirname(__DIR__, 2) . '/cache/config.json';
    }

    private static function writeCache(array $values): void
    {
        $temporary = self::cacheFile() . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($temporary, json_encode($values, JSON_THROW_ON_ERROR)) !== false) {
            @rename($temporary, self::cacheFile()); // atomic: readers never see a partial file
        }
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        return self::all()[$name] ?? $default;
    }

    /**
     * Persist one setting and keep the in-memory copy in sync.
     */
    public static function set(string $name, string|int|float $value): void
    {
        Database::query('UPDATE {{table}} SET config_value = ? WHERE config_name = ?', 'config', [(string) $value, $name]);
    }
}
