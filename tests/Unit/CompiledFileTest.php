<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Common\CompiledFile;

final class CompiledFileTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/xnovia-compiled-' . bin2hex(random_bytes(4));
        CompiledFile::useDirectory($this->directory);
    }

    protected function tearDown(): void
    {
        CompiledFile::clear();
        @rmdir($this->directory);
        CompiledFile::useDirectory(null);
        CompiledFile::assumeImmutable(null);
    }

    public function testValuesAreComputedAtEveryCallWhenFilesMayChange(): void
    {
        CompiledFile::assumeImmutable(false);
        $calls = 0;
        $compute = static function () use (&$calls): int {
            return ++$calls;
        };
        self::assertSame(1, CompiledFile::remember('sample', $compute));
        self::assertSame(2, CompiledFile::remember('sample', $compute));
        self::assertDirectoryDoesNotExist($this->directory);
    }

    public function testValuesAreKeptOnceOnAnImmutableDeployment(): void
    {
        CompiledFile::assumeImmutable(true);
        $calls = 0;
        $compute = static function () use (&$calls): array {
            $calls++;
            return ['fr' => "Fran\u{e7}ais", 'quote' => "l'a"];
        };
        $first = CompiledFile::remember('sample', $compute);
        self::assertSame($first, CompiledFile::remember('sample', $compute));
        self::assertSame(1, $calls);
        self::assertFileExists($this->directory . '/sample.php');
        // A falsy value is kept too.
        CompiledFile::remember('empty', static fn (): string => '');
        self::assertSame('', CompiledFile::remember('empty', static fn (): string => 'computed again'));

        self::assertSame(2, CompiledFile::clear());
        self::assertSame(2, CompiledFile::remember('sample', static fn (): int => 2));
    }
}
