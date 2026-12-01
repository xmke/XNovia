<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

/**
 * Finds a program in the PATH without starting a shell.
 */
final class Executable
{
    public static function find(string $name, ?string $path = null): ?string
    {
        if (!preg_match('/^[A-Za-z0-9._-]+$/D', $name)) {
            throw new \InvalidArgumentException('Invalid program name.');
        }
        $suffixes = PHP_OS_FAMILY === 'Windows' ? ['.exe', '.bat', '.cmd', ''] : [''];
        foreach (explode(PATH_SEPARATOR, $path ?? (string) getenv('PATH')) as $directory) {
            if ($directory === '') {
                continue;
            }
            foreach ($suffixes as $suffix) {
                $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name . $suffix;
                // Windows has no execute permission: the extension decides.
                if (is_file($candidate) && (PHP_OS_FAMILY === 'Windows' || is_executable($candidate))) {
                    return $candidate;
                }
            }
        }
        return null;
    }
}
