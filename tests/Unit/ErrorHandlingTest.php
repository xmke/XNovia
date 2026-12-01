<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ErrorHandlingTest extends TestCase
{
    public function testErrorsAreLoggedNotDisplayed(): void
    {
        self::assertSame('0', ini_get('display_errors'));
        self::assertSame('0', ini_get('display_startup_errors'));
        self::assertSame('1', ini_get('log_errors'));
        self::assertSame('1', ini_get('zend.exception_ignore_args'));
        $ini = (string) file_get_contents(dirname(__DIR__, 2) . '/docker/php.ini');
        self::assertMatchesRegularExpression('/^display_errors = Off$/m', $ini);
    }

    public function testLogLinesCannotBeForged(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'xnlog');
        $previous = ini_set('error_log', $file);
        try {
            xnovia_log("player input\r\n[01-Jan-2026] PHP Fatal error: fake\0");
        } finally {
            ini_set('error_log', (string) $previous);
        }
        $written = (string) file_get_contents($file);
        unlink($file);
        self::assertSame(1, substr_count(trim($written), "\n") + 1);
        self::assertStringContainsString('player input\x0D\x0A[01-Jan-2026]', $written);
        self::assertStringNotContainsString("\0", $written);
    }

    public function testNoDebugOutputOrDisplayedErrorsInTheCode(): void
    {
        foreach (SourceScanTest::sources() as $path => $source) {
            self::assertDoesNotMatchRegularExpression("/ini_set\(\s*'display_errors'\s*,\s*'?(1|On|true)/i", $source, $path);
            self::assertDoesNotMatchRegularExpression('/\b(var_dump|print_r|debug_print_backtrace)\s*\(/', $source, $path);
            if (!str_ends_with($path, 'VariablesController.php')) {
                self::assertDoesNotMatchRegularExpression('/\bphpinfo\s*\(/', $source, $path);
            }
        }
    }
}
