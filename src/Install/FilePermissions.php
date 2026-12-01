<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

/**
 * Checks the permissions of an installation (Unix only): the settings file holds the database
 * password, and the PHP user should be able to write only cache/ and config/.
 */
final class FilePermissions
{
    /** Folders PHP must be able to write. */
    public const WRITABLE = ['cache', 'config'];

    /** Code folders PHP must not be able to change. */
    private const READ_ONLY = ['.', 'src', 'includes', 'install', 'templates', 'language', 'scripts', 'vendor'];

    /** @return list<string> problems found, empty when everything is fine */
    public static function problems(string $root): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }
        $problems = [];
        $config = $root . '/config/config.php';
        if (is_file($config) && (fileperms($config) & 0o007) !== 0) {
            $problems[] = 'config/config.php is readable by other users: chmod 640 config/config.php';
        }
        foreach (self::WRITABLE as $directory) {
            if (is_dir("{$root}/{$directory}") && (fileperms("{$root}/{$directory}") & 0o002) !== 0) {
                $problems[] = "{$directory}/ is writable by every user: chmod o-w {$directory}";
            }
        }
        foreach (self::READ_ONLY as $directory) {
            $path = "{$root}/{$directory}";
            if (!is_dir($path)) {
                continue;
            }
            if ((fileperms($path) & 0o002) !== 0) {
                $problems[] = ($directory === '.' ? 'the game folder' : "{$directory}/") . ' is writable by every user: chmod o-w';
            } elseif (is_writable($path) && function_exists('posix_geteuid') && posix_geteuid() !== 0 && self::isWebUser()) {
                $problems[] = ($directory === '.' ? 'the game folder' : "{$directory}/") . ' is writable by the PHP user: give it to another owner (only cache/ and config/ need write access)';
            }
        }
        return $problems;
    }

    /** True when this process runs as the web server user (www-data, apache, nginx, http). */
    private static function isWebUser(): bool
    {
        $name = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? '') : '';
        return in_array($name, ['www-data', 'apache', 'nginx', 'http', 'wwwrun'], true);
    }
}
