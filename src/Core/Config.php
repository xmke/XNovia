<?php

declare(strict_types=1);

namespace Xmke\Xnova\Core;

use RuntimeException;

/**
 * Game settings stored in the config table, loaded once per request.
 *
 * Rows with universe_id 0 are the lobby settings, shared by every universe (LOBBY_SETTINGS);
 * the other rows belong to one universe, which gets a copy of the defaults when it is created.
 */
final class Config
{
    /** Settings shared by every universe. */
    public const array LOBBY_SETTINGS = [
        'schema_version', 'game_version', 'debug', 'game_name', 'COOKIE_NAME', 'registration_captcha',
        'bot_name', 'bot_address', 'forum_url', 'default_language',
    ];

    /** @var array<int, array<string, string>> settings by universe id (0: lobby only) */
    private static array $values = [];

    /** Compose passes the variable directly. Standalone PHP reads only this key from .env. */
    public static function sqlDebugOverride(): ?bool
    {
        $value = getenv('XNOVIA_SQL_DEBUG');
        $file = ROOT_PATH . '.env';
        if ($value === false && is_file($file)) {
            preg_match('/^\h*XNOVIA_SQL_DEBUG\h*=\h*([^#\r\n]*)/m', (string) file_get_contents($file), $match);
            $value = trim($match[1] ?? '', " \t\"'");
        }

        return $value === false || $value === '' ? null : $value === '1';
    }

    /**
     * Settings of the current universe merged over the lobby settings (only the lobby
     * settings when no universe is selected). They are read from a JSON cache file
     * (cache/config-<universe>.json) instead of the database on every request; any write
     * to the config table through Database::query() deletes the files.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::forUniverse(Universe::isSet() ? Universe::id() : 0);
    }

    /** @return array<string, string> */
    public static function forUniverse(int $universe): array
    {
        if (!isset(self::$values[$universe])) {
            $file = self::cacheFile($universe);
            // One read, no stat before it: the file is missing only after a change of the settings.
            $json = @file_get_contents($file);
            $cached = $json !== false ? json_decode($json, true) : null;
            if (is_array($cached)) {
                self::$values[$universe] = $cached;
            } else {
                self::$values[$universe] = self::load($universe);
                self::writeCache($file, self::$values[$universe]);
            }
        }
        return self::$values[$universe];
    }

    /** @return array<string, string> */
    private static function load(int $universe): array
    {
        try {
            $rows = Database::fetchAll(
                'SELECT config_name, config_value FROM {{table}} WHERE universe_id IN (0, ?) ORDER BY universe_id',
                'config', [$universe]
            );
        } catch (RuntimeException) {
            // Database older than the lobby (no universe_id yet): the front controller shows
            // the "update pending" page until install/cli.php applies the migrations.
            $rows = Database::fetchAll('SELECT config_name, config_value FROM {{table}}', 'config');
        }
        $values = [];
        foreach ($rows as $row) {
            $values[$row['config_name']] = $row['config_value'];
        }
        if ($universe === 0) {
            // Universes of the lobby: every page enters one (Lobby\Universes::find()).
            try {
                $values[self::UNIVERSES] = json_encode(Database::fetchAll('SELECT id, name, opens_at, registration_open, archived_at
                     FROM {{table}} ORDER BY id', 'universes'), JSON_THROW_ON_ERROR);
            } catch (RuntimeException) {
                // Database older than the lobby: Universes::find() reads the table.
            }
        }
        if ($universe > 0) {
            // Production events and news of the universe that are running or to come: the pages
            // read them with the settings (no query); the administration empties this cache when
            // it changes them (GameEvents::running(), Announcements::running()).
            foreach ([self::EVENTS => 'game_events', self::NEWS => 'news'] as $key => $table) {
                try {
                    $values[$key] = json_encode(Database::fetchAll(
                        'SELECT ' . self::scheduleColumns($key) . ' FROM {{table}} WHERE universe_id = ? AND ends_at > ? ORDER BY starts_at, id', $table, [$universe, time()]
                    ), JSON_THROW_ON_ERROR);
                } catch (RuntimeException) {
                    $values[$key] = '[]'; // database older than the table: the update is pending
                }
            }
        }
        return $values;
    }

    /** Lobby settings key holding the universes (JSON), see load(). */
    public const string UNIVERSES = '__universes';
    /** Settings key holding the production events of the universe (JSON), see load(). */
    public const string EVENTS = '__game_events';
    /** Settings key holding the news of the universe (JSON), see load(). */
    public const string NEWS = '__news';

    private static function scheduleColumns(string $key): string
    {
        return $key === self::EVENTS
            ? 'type, factor, title, starts_at, ends_at'
            : 'id, level, title, body, starts_at, ends_at';
    }

    /**
     * Rows of a schedule kept with the settings (EVENTS, NEWS) running at $now.
     * @return list<array<string, mixed>>
     */
    public static function running(string $key, int $now): array
    {
        $settings = self::all();
        // A cache file written before these keys existed: read the table until it is rebuilt.
        $rows = isset($settings[$key]) ? json_decode((string) $settings[$key], true) : Database::fetchAll(
            'SELECT ' . self::scheduleColumns($key) . ' FROM {{table}} WHERE universe_id = {{universe}} AND ends_at > ?', $key === self::EVENTS ? 'game_events' : 'news', [$now]
        );
        return array_values(array_filter(is_array($rows) ? $rows : [], static fn (array $row): bool => (int) $row['starts_at'] <= $now && (int) $row['ends_at'] > $now));
    }

    /**
     * Forget the settings read by this process (the cache files stay): a long-running process
     * reads the settings again, from the cache file rewritten after a change.
     */
    public static function forgetMemory(): void
    {
        self::$values = [];
    }

    /**
     * Drop the cached settings (called after the config table changed).
     */
    public static function forgetCache(): void
    {
        self::$values = [];
        foreach (glob(dirname(__DIR__, 2) . '/cache/config*.json') ?: [] as $file) {
            @unlink($file);
        }
    }

    /**
     * Path of the installation settings (database access): config/config.php, or the
     * config.php of older installations at the root of the game.
     */
    public static function path(): string
    {
        $root = dirname(__DIR__, 2);
        $file = $root . '/config/config.php';
        return !is_file($file) && is_file($root . '/config.php') ? $root . '/config.php' : $file;
    }

    /** Whether the game is installed (the settings file exists and is not empty). */
    public static function exists(): bool
    {
        $file = self::path();
        // A script OPcache holds was included, hence not empty: no stat at every request.
        return (function_exists('opcache_is_script_cached') && @opcache_is_script_cached($file))
            || (is_file($file) && filesize($file) > 0);
    }

    /** @return array<string, mixed> installation settings */
    public static function installation(): array
    {
        return require self::path();
    }

    private static function cacheFile(int $universe): string
    {
        return dirname(__DIR__, 2) . "/cache/config-{$universe}.json";
    }

    private static function writeCache(string $file, array $values): void
    {
        $temporary = $file . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($temporary, json_encode($values, JSON_THROW_ON_ERROR)) !== false) {
            @rename($temporary, $file); // atomic: readers never see a partial file
        }
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        return self::all()[$name] ?? $default;
    }

    /**
     * Persist one setting: a lobby setting for every universe, any other one for the current
     * universe (or for $universe).
     */
    public static function set(string $name, string|int|float $value, ?int $universe = null): void
    {
        $universe = in_array($name, self::LOBBY_SETTINGS, true) ? 0 : ($universe ?? Universe::id());
        Database::query(
            'INSERT INTO {{table}} (universe_id, config_name, config_value) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)',
            'config', [$universe, $name, (string) $value]
        );
    }
}
