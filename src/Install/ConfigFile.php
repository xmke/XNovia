<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use SensitiveParameter;

/**
 * Writes the installation settings file (database access) read by Core\Config.
 */
final class ConfigFile
{
    /**
     * @param bool $replace false: only create the file (fails when it already holds settings)
     */
    public static function write(
        string $path,
        string $host,
        string $user,
        #[SensitiveParameter] string $password,
        string $database,
        string $prefix,
        bool $replace = false,
    ): bool {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            return false;
        }
        $handle = fopen($path, 'c');
        if ($handle === false) {
            return false;
        }
        try {
            if (!flock($handle, LOCK_EX) || (!$replace && fstat($handle)['size'] !== 0)) {
                return false;
            }
            $contents = '<?php return ' . var_export([
                'global' => ['database' => [
                    'engine' => 'mysql',
                    'options' => ['hostname' => $host, 'username' => $user, 'password' => $password, 'database' => $database],
                    'table_prefix' => $prefix,
                ]],
            ], true) . ';' . PHP_EOL;

            // The file holds the database password: owner and group (the PHP user) only.
            @chmod($path, 0640);
            return ftruncate($handle, 0) && fwrite($handle, $contents) === strlen($contents) && fflush($handle);
        } finally {
            fclose($handle);
        }
    }
}
