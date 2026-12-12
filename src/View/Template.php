<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use LightnCandy\Flags;
use LightnCandy\LightnCandy;
use Xmke\Xnova\Common\CompiledFile;

/**
 * Templates of the theme (Mustache syntax), compiled to PHP by LightnCandy.
 *
 * A template is minified and compiled once to a PHP file (cache/templates/<hash>.php, the hash
 * of the minified source and of the compilation settings), and its name is mapped to its
 * minified source and renderer by cache/templates/<name>.v<version>.php. Both are kept in
 * memory by OPcache: rendering a named template reads nothing from the disk when OPcache does
 * not check timestamps (Common\CompiledFile), and checks the date of the source file otherwise.
 * install/build-cache.php compiles every template beforehand (Docker entrypoint).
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
        if (defined('NO_TEMPLATE_CACHE')) {
            $source = is_readable($file) ? file_get_contents($file) : false;
            if ($source === false) {
                xnovia_log('XNova template could not be read: ' . $name);
                return '';
            }
            return self::$sources[$name] = $source;
        }

        // cache/templates/<name>.v<version>.php: [minified source, renderer].
        $index = self::cacheFolder() . '/' . strtr($name, '/', '.') . '.v' . self::COMPILER_VERSION . '.php';
        if (is_file($index) && (!CompiledFile::checksTimestamps() || filemtime($index) >= (int) @filemtime($file))) {
            $entry = include $index;
            if (is_array($entry) && is_string($entry[0] ?? null) && ($entry[1] ?? null) instanceof \Closure) {
                self::$renderers[$entry[0]] ??= $entry[1];
                return self::$sources[$name] = $entry[0];
            }
        }

        $source = is_readable($file) ? file_get_contents($file) : false;
        if ($source === false) {
            xnovia_log('XNova template could not be read: ' . $name);
            return '';
        }
        $source = HtmlMinifier::minify($source);
        self::$renderers[$source] ??= self::load($source);
        if (self::cacheDirectory() !== '') {
            CompiledFile::write($index, '<?php return [' . var_export($source, true) . ", include __DIR__ . '/"
                . self::hash($source) . ".php'];\n");
        }
        return self::$sources[$name] = $source;
    }

    /**
     * Compile every template of the theme to the cache folder; returns their number.
     *
     * @throws \RuntimeException when the folder is not writable
     */
    public static function buildCache(): int
    {
        if (defined('NO_TEMPLATE_CACHE') || self::cacheDirectory() === '') {
            throw new \RuntimeException(self::CACHE_DIR . ' is not writable.');
        }
        $root = TEMPLATE_DIR . '/' . TEMPLATE_NAME . '/';
        $count = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $name = strtr(substr($file->getPathname(), strlen($root), -4), DIRECTORY_SEPARATOR, '/');
            if ($file->getExtension() === 'tpl' && preg_match('~^[A-Za-z0-9_]+(?:/[A-Za-z0-9_]+)*$~D', $name)) {
                unset(self::$sources[$name]);
                @unlink(self::cacheFolder() . '/' . strtr($name, '/', '.') . '.v' . self::COMPILER_VERSION . '.php');
                self::get($name);
                $count++;
            }
        }
        return $count;
    }

    /**
     * Renderer of a source: the compiled file when there is one, otherwise compiled now
     * (and written to the cache folder when it is writable).
     */
    private static function load(string $source): \Closure
    {
        $file = self::cacheFolder() . '/' . self::hash($source) . '.php';
        if (is_file($file)) {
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
        if (self::cacheDirectory() !== '' && CompiledFile::write($file, "<?php\n" . $code)) {
            $renderer = include $file;
            if ($renderer instanceof \Closure) {
                return $renderer;
            }
        }
        return eval($code);
    }

    private static function hash(string $source): string
    {
        return md5(self::COMPILER_VERSION . "\0" . $source);
    }

    /** Folder of the compiled templates, not checked: reading a compiled file needs no other access to the disk. */
    private static function cacheFolder(): string
    {
        return rtrim(ROOT_PATH, '/\\') . '/' . self::CACHE_DIR;
    }

    /** Folder of the compiled templates when it is writable (checked once, before the first write), else ''. */
    private static function cacheDirectory(): string
    {
        if (self::$cacheDir === null) {
            $directory = self::cacheFolder();
            self::$cacheDir = (is_dir($directory) || @mkdir($directory, 0770)) && is_writable($directory) ? $directory : '';
        }
        return self::$cacheDir;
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
