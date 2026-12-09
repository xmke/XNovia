<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Install\Executable;

final class CommandExecutionTest extends TestCase
{
    public function testNoShellIsStarted(): void
    {
        $found = [];
        foreach (SourceScanTest::sources() as $path => $source) {
            foreach (token_get_all($source) as $index => $token) {
                if (is_array($token) && $token[0] === T_STRING
                    && in_array(strtolower($token[1]), ['system', 'exec', 'shell_exec', 'passthru', 'popen', 'pcntl_exec'], true)) {
                    $found[] = "{$path}:{$token[2]} {$token[1]}";
                }
                if ($token === '`') {
                    $found[] = "{$path} backtick operator";
                }
            }
        }
        // ->exec() / ::exec() method calls (PDO) are tokens too: keep only plain function calls.
        $found = array_filter($found, static fn (string $entry): bool => !str_ends_with($entry, ' exec') || self::isFunctionCall($entry));
        self::assertSame([], array_values($found));
    }

    private static function isFunctionCall(string $entry): bool
    {
        [$location] = explode(' ', $entry);
        [$path, $line] = explode(':', $location);
        $code = explode("\n", SourceScanTest::sources()[$path])[(int) $line - 1];
        // Not a method declaration either (a PDO subclass overriding exec()).
        return (bool) preg_match('/(?<![>:\w])(?<!function )exec\s*\(/', $code);
    }

    public function testProcOpenIsOnlyUsedWithArgumentLists(): void
    {
        foreach (SourceScanTest::sources() as $path => $source) {
            if (preg_match_all('/proc_open\(\s*([^,]+),/', $source, $matches)) {
                self::assertSame('install' . DIRECTORY_SEPARATOR . 'backup.php', $path);
                // An array is passed to the program directly, without /bin/sh.
                self::assertSame(['$command'], $matches[1]);
                self::assertMatchesRegularExpression('/\$command = \[\$dump,/', $source);
            }
        }
    }

    public function testFindsProgramsInThePath(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'xnovia-exe-' . bin2hex(random_bytes(4));
        mkdir($directory);
        $program = $directory . DIRECTORY_SEPARATOR . 'tool' . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
        touch($program);
        chmod($program, 0755);
        try {
            self::assertSame($program, Executable::find('tool', 'missing' . PATH_SEPARATOR . $directory));
            self::assertNull(Executable::find('other', $directory));
        } finally {
            unlink($program);
            rmdir($directory);
        }
    }

    public function testProgramNamesCannotCarryShellSyntax(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Executable::find('mysqldump; rm -rf /');
    }
}
