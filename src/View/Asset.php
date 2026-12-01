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
        if (self::$version === null) {
            $root = dirname(__DIR__, 2);
            $latest = 0;
            foreach ([...glob($root . '/scripts/*.js') ?: [], ...glob($root . '/css/*.css') ?: [], ...glob($root . '/skins/*/*.css') ?: []] as $file) {
                $latest = max($latest, (int) filemtime($file));
            }
            self::$version = base_convert((string) $latest, 10, 36);
        }
        return self::$version;
    }

    /** e.g. Asset::url('scripts/fleets.js') = 'scripts/fleets.js?v=t1x2y3' */
    public static function url(string $path): string
    {
        return $path . '?v=' . self::version();
    }
}
