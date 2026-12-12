<?php

declare(strict_types=1);

namespace Xmke\Xnova\Common;

/**
 * PHP files written by the game (compiled templates and catalogs, values computed from the game
 * files), included instead of reading and parsing their source: OPcache keeps them in memory.
 *
 * When OPcache does not check timestamps (opcache.validate_timestamps=0, as in the Docker images)
 * the game files cannot change while the server runs without the caches being emptied (the
 * Docker entrypoint does it at every start, the administration has a tool): such a deployment
 * is "immutable", and the request path then never touches the disk to check a cached file.
 */
final class CompiledFile
{
    /** Folder of the values kept by remember(), below the game folder. */
    public const DIR = 'cache/compiled';

    private static ?bool $immutable = null;

    private static ?string $directory = null;

    /** Whether the game files may change without the caches being emptied (OPcache checks timestamps, or is off). */
    public static function checksTimestamps(): bool
    {
        return !(self::$immutable ??= function_exists('opcache_get_status') && ini_get('opcache.enable')
            && (PHP_SAPI !== 'cli' || ini_get('opcache.enable_cli')) && !ini_get('opcache.validate_timestamps'));
    }

    /** Force the deployment mode (tests); null detects it again. */
    public static function assumeImmutable(?bool $immutable): void
    {
        self::$immutable = $immutable;
    }

    /** Folder of the values kept by remember() (tests use another one). */
    public static function useDirectory(?string $directory): void
    {
        self::$directory = $directory;
    }

    /**
     * A value computed from the game files (asset version, list of languages...): computed at
     * every request when they may change, otherwise once and kept in cache/compiled/<key>.php.
     *
     * @template T
     * @param \Closure(): T $compute
     * @return T
     */
    public static function remember(string $key, \Closure $compute): mixed
    {
        if (self::checksTimestamps()) {
            return $compute();
        }
        $file = self::folder() . "/{$key}.php";
        if (is_file($file)) {
            $kept = include $file;
            if (is_array($kept) && array_key_exists('value', $kept)) {
                return $kept['value'];
            }
        }
        $value = $compute();
        self::write($file, '<?php return ' . var_export(['value' => $value], true) . ";\n");
        return $value;
    }

    /**
     * Write a PHP file under a temporary name then rename it (another request never includes a
     * partial file) and drop the copy OPcache holds; false when the folder is not writable.
     */
    public static function write(string $file, string $code): bool
    {
        $folder = dirname($file);
        if (!is_dir($folder) && !@mkdir($folder, 0770, true) && !is_dir($folder)) {
            return false;
        }
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, $code) !== false && @rename($temporary, $file)) {
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
            return true;
        }
        @unlink($temporary);
        return false;
    }

    /** Remove the values kept by remember(); returns the number of files deleted. */
    public static function clear(): int
    {
        $deleted = 0;
        foreach (glob(self::folder() . '/*.php') ?: [] as $file) {
            if (@unlink($file)) {
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate($file, true);
                }
                $deleted++;
            }
        }
        return $deleted;
    }

    private static function folder(): string
    {
        return self::$directory ?? dirname(__DIR__, 2) . '/' . self::DIR;
    }
}
