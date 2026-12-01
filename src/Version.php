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
        if (self::$current === null) {
            $version = trim((string) @file_get_contents(dirname(__DIR__) . '/VERSION'));
            self::$current = preg_match('/^\d+\.\d+\.\d+$/D', $version) ? $version : '0.0.0';
        }
        return self::$current;
    }
}
