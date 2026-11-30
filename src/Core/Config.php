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
    public static function all(): array
    {
        if (self::$values === null) {
            self::$values = [];
            foreach (Database::fetchAll('SELECT config_name, config_value FROM {{table}}', 'config') as $row) {
                self::$values[$row['config_name']] = $row['config_value'];
            }
        }
        return self::$values;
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
        self::all();
        self::$values[$name] = (string) $value;
    }
}
