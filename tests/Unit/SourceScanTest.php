<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Patterns that must never come back into the application code.
 */
final class SourceScanTest extends TestCase
{
    /** @return array<string, string> path => source of every PHP file of the application */
    public static function sources(): array
    {
        static $sources;
        if ($sources !== null) {
            return $sources;
        }
        $root = dirname(__DIR__, 2);
        $sources = [];
        foreach (['src', 'includes', 'install', 'language'] as $directory) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/{$directory}", \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (in_array($file->getExtension(), ['php', 'cfg'], true)) {
                    $sources[substr($file->getPathname(), strlen($root) + 1)] = (string) file_get_contents($file->getPathname());
                }
            }
        }
        $sources['index.php'] = (string) file_get_contents("{$root}/index.php");
        return $sources;
    }

    private static function assertNoMatch(string $pattern, string $message): void
    {
        $found = [];
        foreach (self::sources() as $path => $source) {
            foreach (preg_split('/\R/', $source) as $number => $line) {
                if (preg_match($pattern, $line)) {
                    $found[] = $path . ':' . ($number + 1);
                }
            }
        }
        self::assertSame([], $found, $message);
    }

    public function testSelectsNameTheirColumns(): void
    {
        $found = [];
        foreach (self::sources() as $path => $source) {
            if (preg_match('~\bSELECT\s+(?:DISTINCT\s+)?\*|(?:\bSELECT\s+|,\s*)\w+\.\*~i', $source)) {
                $found[] = $path;
            }
        }
        self::assertSame([], $found, 'Select only the columns consumed by the application.');
    }

    public function testNoLegacyMysqlExtension(): void
    {
        self::assertNoMatch('/\b(mysql_[a-z_]+|mysqli_[a-z_]+)\s*\(|new\s+mysqli\b/i', 'Use Core\Database (PDO prepared statements).');
    }

    public function testRequestDataIsNeverWrittenIntoSql(): void
    {
        self::assertNoMatch(
            // A superglobal inside the SQL literal (interpolated) or concatenated right after it.
            '/(SELECT|INSERT|UPDATE|DELETE|WHERE|ORDER BY|LIMIT)\b[^"\']*(["\']\s*\.\s*)?\{?\$_(GET|POST|REQUEST|COOKIE|SERVER)\b/',
            'Bind request values as parameters.'
        );
    }

    public function testNoExtract(): void
    {
        // extract() overwrites local variables silently and throws a TypeError on a missing row (null).
        self::assertNoMatch('/(?<![\w>$:])extract\s*\(/i', 'Read the array keys explicitly.');
    }

    public function testStandaloneScriptsLoadTheAutoloaderDirectly(): void
    {
        self::assertFileDoesNotExist(dirname(__DIR__, 2) . '/db/mysql.php');
        self::assertNoMatch('~db/mysql\.php~', 'Require vendor/autoload.php.');
    }
}
