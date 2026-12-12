<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

/**
 * Addresses of the stylesheets and scripts, with a version that changes whenever one
 * of them changes, so that browsers do not keep an outdated copy in their cache.
 */
final class Asset
{
    private static ?string $version = null;

    public static function version(): string
    {
        // Every page asks for it: the folders are listed once per deployment when they cannot change (Common\CompiledFile).
        return self::$version ??= \Xmke\Xnova\Common\CompiledFile::remember('asset-version', static function (): string {
            $root = dirname(__DIR__, 2);
            $latest = 0;
            foreach ([...glob($root . '/scripts/*.js') ?: [], ...glob($root . '/css/*.css') ?: [], ...glob($root . '/skins/*/*.css') ?: []] as $file) {
                $latest = max($latest, (int) filemtime($file));
            }
            return base_convert((string) $latest, 10, 36);
        });
    }

    /** e.g. Asset::url('scripts/fleets.js') = 'scripts/fleets.js?v=t1x2y3' */
    public static function url(string $path): string
    {
        return $path . '?v=' . self::version();
    }
}
