<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Templates and PHP code must not write markup that the Content-Security-Policy blocks.
 */
final class CspSourceTest extends TestCase
{
    /** @return array<string, string> */
    private static function markupSources(): array
    {
        $root = dirname(__DIR__, 2);
        $sources = SourceScanTest::sources();
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/templates", \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() === 'tpl') {
                $sources[substr($file->getPathname(), strlen($root) + 1)] = (string) file_get_contents($file->getPathname());
            }
        }
        return $sources;
    }

    /** @return list<string> "path:line" of every line matching $pattern */
    private static function find(string $pattern): array
    {
        $found = [];
        foreach (self::markupSources() as $path => $source) {
            foreach (preg_split('/\R/', $source) as $number => $line) {
                if (preg_match($pattern, $line)) {
                    $found[] = $path . ':' . ($number + 1);
                }
            }
        }
        return $found;
    }

    public function testInlineScriptsCarryTheNonce(): void
    {
        // <script> without src= must have nonce="{{csp_nonce}}" or ContentSecurityPolicy::nonce().
        self::assertSame([], self::find('~<script(?![^>]*\b(src|nonce)=)[^>]*>~i'));
    }
}
