<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\LanguageCache;

final class LanguageCacheTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/xnovia-language-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
        LanguageCache::useDirectory($this->directory);
    }

    protected function tearDown(): void
    {
        LanguageCache::useDirectory($this->directory);
        LanguageCache::clear();
        @unlink($this->directory . '/source.json');
        @rmdir($this->directory);
        LanguageCache::useDirectory('');
    }

    public function testBuildCompilesEveryCatalogToTheSameMessages(): void
    {
        $root = dirname(__DIR__, 2) . '/language';
        $count = count(glob("{$root}/*/*.json") ?: []) + count(glob("{$root}/*/*/*.json") ?: []);

        self::assertSame($count, Language::buildCache());
        foreach (["{$root}/fr/tech.json" => 'fr/tech', "{$root}/it/admin/interface.json" => 'it/admin/interface'] as $source => $name) {
            self::assertFileExists("{$this->directory}/{$name}.php");
            self::assertSame(json_decode((string) file_get_contents($source), true), LanguageCache::read($name, $source));
        }
    }

    public function testAMissingOrStaleFileIsNotRead(): void
    {
        $source = $this->directory . '/source.json';
        file_put_contents($source, '{}');
        self::assertNull(LanguageCache::read('fr/none', $source));

        $messages = ['key' => "l'apostrophe {count}", 'list' => [1 => 'a']];
        self::assertTrue(LanguageCache::write('fr/sample', $messages));
        self::assertSame($messages, LanguageCache::read('fr/sample', $source));

        // OPcache does not run in the tests, so timestamps are checked: a newer JSON is read instead.
        touch($source, time() + 10);
        self::assertNull(LanguageCache::read('fr/sample', $source));
    }

    public function testClearRemovesTheCompiledFilesAndFolders(): void
    {
        LanguageCache::write('fr/admin/sample', ['a' => 'b']);
        LanguageCache::write('en/sample', ['a' => 'b']);
        self::assertSame(2, LanguageCache::clear());
        self::assertSame([], glob($this->directory . '/*') ?: []);
    }

    public function testNoCacheWhenTheFolderIsDisabled(): void
    {
        LanguageCache::useDirectory('');
        self::assertFalse(LanguageCache::write('fr/sample', ['a' => 'b']));
        self::assertNull(LanguageCache::read('fr/sample', __FILE__));
        $this->expectException(\RuntimeException::class);
        Language::buildCache();
    }
}
