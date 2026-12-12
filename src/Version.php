<?php

declare(strict_types=1);

namespace Xmke\Xnova;

/**
 * Version of the game code, read from the VERSION file at the root of the project
 * (the release workflow increments it).
 */
final class Version
{
    private static ?string $current = null;

    public static function current(): string
    {
        return self::$current ??= Common\CompiledFile::remember('version', static function (): string {
            $version = trim((string) @file_get_contents(dirname(__DIR__) . '/VERSION'));
            return preg_match('/^\d+\.\d+\.\d+$/D', $version) ? $version : '0.0.0';
        });
    }
}
