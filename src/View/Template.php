<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use LightnCandy\Flags;
use LightnCandy\LightnCandy;

/**
 * Templates of the theme (Mustache syntax), compiled to PHP by LightnCandy.
 *
 * A template is minified once (cache/<name>.tpl.cache), compiled once to a PHP file
 * (cache/templates/<hash>.php, kept in memory by OPcache) and its renderer is reused by
 * every later render of the same request. The file name is a hash of the minified source
 * and of the compilation settings, so a changed template gets a new file.
 */
final class Template
{
    /**
     * Handlebars syntax, only what the templates use: {{#if}} {{#unless}} {{#each}} {{#with}},
     * {{else}}, {{../name}} and {{this}}. Names are read from the current context only (no
     * Mustache lookup in the parent contexts, which slows every variable down): a value of an
     * enclosing context is written {{../name}}, {{../../name}}...
     */
    private const FLAGS = Flags::FLAG_ERROR_EXCEPTION | Flags::FLAG_PARENT | Flags::FLAG_ELSE | Flags::FLAG_THIS;

    /** Change it when the compiled code changes for the same source (flags, runtime). */
    private const COMPILER_VERSION = '3';

    /** Folder of the compiled templates, below ROOT_PATH. */
    public const CACHE_DIR = 'cache/templates';

    /** @var array<string, string> minified source by template name */
    private static array $sources = [];

    /** @var array<string, \Closure> renderer by template source */
    private static array $renderers = [];

    /** @var array<string, string>|null values every template can use */
    private static ?array $globals = null;

    private static ?string $cacheDir = null;

    /**
     * Render a named template, e.g. "overview_body" or "admin/layout".
     */
    public static function render(string $name, array $data = []): string
    {
        return self::renderString(self::$sources[$name] ?? self::get($name), $data);
    }

    /**
     * Render a template given by its source.
     */
    public static function renderString(string $source, array $data = []): string
    {
        $renderer = self::$renderers[$source] ??= self::load($source);
        return $renderer($data + (self::$globals ??= self::globals()));
    }

    /**
     * Compile a template source, without rendering it (throws on a syntax error).
     */
    public static function compile(string $source): \Closure
    {
        return self::$renderers[$source] ??= self::load($source);
    }

    /**
     * Template source by name, e.g. "overview_body" or "admin/layout".
     */
    public static function get(string $name): string
    {
        if (isset(self::$sources[$name])) {
            return self::$sources[$name];
        }
        if (!preg_match('~^[A-Za-z0-9_]+(?:/[A-Za-z0-9_]+)*$~D', $name)) {
            throw new \InvalidArgumentException('Invalid template name.');
        }
        $file = TEMPLATE_DIR . '/' . TEMPLATE_NAME . "/{$name}.tpl";
        $cacheFile = ROOT_PATH . 'cache/' . $name . '.tpl.cache';
        $useCache = !defined('NO_TEMPLATE_CACHE');
        if ($useCache && is_readable($file) && is_readable($cacheFile) && filemtime($cacheFile) >= filemtime($file)) {
            $cached = file_get_contents($cacheFile);
            if ($cached !== false) {
                return self::$sources[$name] = $cached;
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
        return self::$sources[$name] = $source;
    }

    /**
     * Renderer of a source: the compiled file when there is one, otherwise compiled now
     * (and written to the cache folder when it is writable).
     */
    private static function load(string $source): \Closure
    {
        $directory = self::$cacheDir ??= self::cacheDirectory();
        $file = $directory === '' ? '' : $directory . '/' . md5(self::COMPILER_VERSION . "\0" . $source) . '.php';
        if ($file !== '' && is_file($file)) {
            $renderer = include $file;
            if ($renderer instanceof \Closure) {
                return $renderer;
            }
        }

        $code = LightnCandy::compile($source, ['flags' => self::FLAGS, 'runtime' => TemplateRuntime::class]);
        if (!is_string($code)) {
            throw new \RuntimeException('Template could not be compiled.');
        }
        // {{var}} is compiled to an inline htmlspecialchars() call: existing entities are kept, as
        // some legacy columns (planet names) are stored pre-escaped. The text of the template is
        // exported with its quotes escaped, so this unescaped sequence only matches those calls.
        $code = str_replace(", ENT_QUOTES, 'UTF-8')", ", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)", $code);
        if ($file !== '') {
            // Written under a temporary name then renamed: another request never includes a partial file.
            $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($temporary, "<?php\n" . $code) !== false && @rename($temporary, $file)) {
                $renderer = include $file;
                if ($renderer instanceof \Closure) {
                    return $renderer;
                }
            }
            @unlink($temporary);
        }
        return eval($code);
    }

    private static function cacheDirectory(): string
    {
        $directory = rtrim(ROOT_PATH, '/\\') . '/' . self::CACHE_DIR;
        return (is_dir($directory) || @mkdir($directory, 0770)) && is_writable($directory) ? $directory : '';
    }

    /**
     * Values every template can use (a value of the rendered data with the same name wins):
     * {{asset_v}}: appended to script and stylesheet addresses (see Asset).
     * {{skin_path}}: folder of the skin (DEFAULT_SKINPATH), e.g. <img src="{{skin_path}}img/m.gif">.
     * {{csp_nonce}}: nonce="" of the inline scripts and style blocks (see Security\ContentSecurityPolicy).
     *
     * @return array<string, string>
     */
    private static function globals(): array
    {
        return [
            'asset_v' => Asset::version(),
            'skin_path' => DEFAULT_SKINPATH,
            'csp_nonce' => \Xmke\Xnova\Security\ContentSecurityPolicy::nonce(),
        ];
    }
}
