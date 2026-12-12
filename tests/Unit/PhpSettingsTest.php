<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PhpSettingsTest extends TestCase
{
    private const REQUIRED_DISABLED = ['exec', 'passthru', 'shell_exec', 'system', 'proc_open', 'popen', 'pcntl_exec', 'dl', 'fsockopen', 'curl_exec', 'putenv'];

    /** @return array<string, string> */
    private static function ini(): array
    {
        return parse_ini_file(dirname(__DIR__, 2) . '/docker/php.ini', false, INI_SCANNER_RAW) ?: [];
    }

    public function testDangerousFunctionsAreDisabledInTheImages(): void
    {
        $disabled = explode(',', self::ini()['disable_functions'] ?? '');
        foreach (self::REQUIRED_DISABLED as $function) {
            self::assertContains($function, $disabled);
        }
    }

    public function testTheGameNeverCallsADisabledFunction(): void
    {
        $disabled = array_flip(explode(',', self::ini()['disable_functions']));
        foreach (SourceScanTest::sources() as $path => $source) {
            if ($path === 'install' . DIRECTORY_SEPARATOR . 'backup.php') {
                continue; // started with -d disable_functions= (command line only)
            }
            $tokens = token_get_all($source);
            foreach ($tokens as $i => $token) {
                if (!is_array($token) || $token[0] !== T_STRING || !isset($disabled[strtolower($token[1])])) {
                    continue;
                }
                $j = $i - 1;
                while (is_array($tokens[$j] ?? null) && $tokens[$j][0] === T_WHITESPACE) {
                    $j--;
                }
                $previous = $tokens[$j] ?? null;
                if (is_array($previous) && in_array($previous[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NULLSAFE_OBJECT_OPERATOR, T_FUNCTION], true)) {
                    continue; // a method such as PDO::exec(), called or declared
                }
                self::fail("{$path}:{$token[2]} calls {$token[1]}()");
            }
        }
        $this->addToAssertionCount(1);
    }

    public function testOtherHardeningSettings(): void
    {
        $ini = self::ini();
        self::assertSame('Off', $ini['expose_php']);
        self::assertSame('Off', $ini['allow_url_include']);
        self::assertSame('Off', $ini['allow_url_fopen']);
        self::assertSame('-1', $ini['zend.assertions']);
    }

    public function testBackupAndHealthCheckStillWork(): void
    {
        $root = dirname(__DIR__, 2);
        self::assertStringContainsString('php -d disable_functions= install/backup.php', (string) file_get_contents("{$root}/docker/entrypoint.sh"));
        self::assertStringContainsString("CMD curl -fsS -o /dev/null --max-time 4 'http://127.0.0.1/index.php?page=login'", (string) file_get_contents("{$root}/Dockerfile"));
    }
}
