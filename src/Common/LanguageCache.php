<?php

declare(strict_types=1);

namespace Xmke\Xnova\Common;

/**
 * Language catalogs compiled to PHP files (cache/language/<code>/<catalog>.php, `return [...]`),
 * kept in memory by OPcache: a request includes them instead of reading and decoding the JSON.
 *
 * Built for every catalog by install/build-language-cache.php (the Docker entrypoint runs it at
 * every start, after emptying the folder), otherwise compiled by the first request that needs a
 * catalog. When OPcache checks timestamps, a catalog older than its JSON is compiled again; when it
 * does not (Docker images), the folder must be emptied after the JSON changed (entrypoint, or
 * Administration → Clear the template cache).
 */
final class LanguageCache
{
    /** Folder of the compiled catalogs, below the game folder. */
    public const DIR = 'cache/language';

    private static ?string $directory = null;

    /**
     * Compiled messages of a catalog, e.g. "fr/admin/interface"; null when there is no usable file.
     *
     * @return array<string|int, mixed>|null
     */
    public static function read(string $name, string $source): ?array
    {
        $directory = self::directory();
        if ($directory === '') {
            return null;
        }
        $file = "{$directory}/{$name}.php";
        if (!is_file($file) || (self::checksTimestamps() && filemtime($file) < (int) @filemtime($source))) {
            return null;
        }
        $messages = include $file;
        return is_array($messages) ? $messages : null;
    }

    /**
     * Write the compiled file of a catalog (nothing when the folder is not writable).
     *
     * @param array<string|int, mixed> $messages
     */
    public static function write(string $name, array $messages): bool
    {
        $directory = self::directory();
        if ($directory === '') {
            return false;
        }
        $file = "{$directory}/{$name}.php";
        $folder = dirname($file);
        if (!is_dir($folder) && !@mkdir($folder, 0770, true) && !is_dir($folder)) {
            return false;
        }
        // Written under a temporary name then renamed: another request never includes a partial file.
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $code = "<?php\n// Compiled from language/{$name}.json by Common\\LanguageCache: do not edit.\nreturn "
            . var_export($messages, true) . ";\n";
        if (@file_put_contents($temporary, $code) !== false && @rename($temporary, $file)) {
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
            return true;
        }
        @unlink($temporary);
        return false;
    }

    /** Folder of the compiled catalogs; empty when it cannot be written (no cache then). */
    public static function directory(): string
    {
        if (self::$directory === null) {
            $directory = dirname(__DIR__, 2) . '/' . self::DIR;
            self::$directory = !defined('NO_LANGUAGE_CACHE')
                && (is_dir($directory) || @mkdir($directory, 0770)) && is_writable($directory) ? $directory : '';
        }
        return self::$directory;
    }

    /** Use another folder ('' disables the cache), e.g. in tests. */
    public static function useDirectory(string $directory): void
    {
        self::$directory = rtrim($directory, '/\\');
    }

    /** Remove the compiled catalogs; returns the number of files deleted. */
    public static function clear(): int
    {
        $directory = self::directory();
        if ($directory === '' || !is_dir($directory)) {
            return 0;
        }
        $deleted = 0;
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $path = $item->getPathname();
            if ($item->isDir()) {
                @rmdir($path);
            } elseif (@unlink($path)) {
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate($path, true);
                }
                $deleted++;
            }
        }
        return $deleted;
    }

    private static function checksTimestamps(): bool
    {
        static $checks;
        return $checks ??= !(function_exists('opcache_get_status') && ini_get('opcache.enable')
            && (PHP_SAPI !== 'cli' || ini_get('opcache.enable_cli')) && !ini_get('opcache.validate_timestamps'));
    }
}
