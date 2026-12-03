<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Mustache\Engine;

/**
 * Loads (and caches minified copies of) the Mustache templates of the theme.
 */
final class Template
{
    private static ?Engine $engine = null;

    public static function engine(): Engine
    {
        if (self::$engine !== null) {
            return self::$engine;
        }
        $options = [
            // Escaping keeps existing entities: some legacy columns (planet names) are stored pre-escaped.
            'escape' => static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false),
            // {{asset_v}}: appended to script and stylesheet addresses (see Asset).
            // {{skin_path}}: folder of the skin (DEFAULT_SKINPATH), e.g. <img src="{{skin_path}}img/m.gif">.
            // {{csp_nonce}}: nonce="" of the inline scripts and style blocks (see Security\ContentSecurityPolicy).
            'helpers' => ['asset_v' => Asset::version(), 'skin_path' => DEFAULT_SKINPATH, 'csp_nonce' => \Xmke\Xnova\Security\ContentSecurityPolicy::nonce()],
        ];
        // Compiled templates are kept as PHP files (cached by OPcache) instead of being compiled
        // again by every request. Their name is a hash of the template source and of the
        // compilation options, so a changed template gets a new file. Without a writable cache
        // folder, templates are compiled on each request as before.
        $directory = dirname(__DIR__, 2) . '/cache/mustache';
        if ((is_dir($directory) || @mkdir($directory, 0770)) && is_writable($directory)) {
            $options['cache'] = $directory;
        }
        return self::$engine = new Engine($options);
    }

    /**
     * Template source by name, e.g. "overview_body" or "admin/layout".
     */
    public static function get(string $name): string
    {
        if (!preg_match('~^[A-Za-z0-9_]+(?:/[A-Za-z0-9_]+)*$~D', $name)) {
            throw new \InvalidArgumentException('Invalid template name.');
        }
        $file = TEMPLATE_DIR . '/' . TEMPLATE_NAME . "/{$name}.tpl";
        $cacheFile = ROOT_PATH . 'cache/' . $name . '.tpl.cache';
        $useCache = !defined('NO_TEMPLATE_CACHE');
        if ($useCache && is_readable($file) && is_readable($cacheFile) && filemtime($cacheFile) >= filemtime($file)) {
            $cached = file_get_contents($cacheFile);
            if ($cached !== false) {
                return $cached;
            }
        }

        $source = is_readable($file) ? file_get_contents($file) : false;
        if ($source === false) {
            xnovia_log('XNova template could not be read: ' . $name);
            return '';
        }
        if ($useCache) {
            $source = HtmlMinifier::minify($source);
            $directory = dirname($cacheFile);
            if (is_dir($directory) && is_writable($directory) && (!is_file($cacheFile) || is_writable($cacheFile))) {
                file_put_contents($cacheFile, $source, LOCK_EX);
            }
        }
        return $source;
    }

    /**
     * Render a named template.
     */
    public static function render(string $name, array $data = []): string
    {
        return self::engine()->render(self::get($name), $data);
    }
}
