<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The web server rules (.htaccess, docker/nginx.conf) must refuse every internal file.
 */
final class SensitiveFilesTest extends TestCase
{
    /** @return iterable<array{string}> */
    public static function internalPaths(): iterable
    {
        foreach ([
            '/.env', '/.git/config', '/.github/workflows/docker-publish.yml', '/config/config.php', '/composer.json',
            '/composer.lock', '/vendor/autoload.php', '/src/Core/Database.php', '/includes/constants.php',
            '/templates/OpenGame/layout.tpl', '/language/en/system.json', '/cache/config.json', '/backups/x.sql.gz',
            '/tests/bootstrap.php', '/phpunit.xml.dist', '/Dockerfile', '/compose.yaml', '/compose.nginx.yaml',
            '/docker/php.ini', '/help/tech/security.md', '/README.md', '/VERSION', '/LICENCE', '/logs/error.log',
            '/index.php.bak', '/index.php~', '/dump.sql',
        ] as $path) {
            yield [$path];
        }
    }

    private static function apacheDenies(string $path): bool
    {
        $rules = (string) file_get_contents(dirname(__DIR__, 2) . '/.htaccess');
        preg_match('~RedirectMatch 404 "([^"]+)"~', $rules, $redirect);
        preg_match('~<FilesMatch "([^"]+)">\s*Require all denied~', $rules, $files);
        return preg_match('~' . str_replace('~', '\~', $redirect[1]) . '~', $path) === 1
            || preg_match('~' . str_replace('~', '\~', $files[1]) . '~', basename($path)) === 1;
    }

    private static function nginxDenies(string $path): bool
    {
        $config = (string) file_get_contents(dirname(__DIR__, 2) . '/docker/nginx.conf');
        preg_match_all('#location ~\*? +(.+?) +\{ return 404; \}#', $config, $locations);
        foreach ($locations[1] as $pattern) {
            if (preg_match('~' . str_replace('~', '\~', $pattern) . '~i', $path)) {
                return true;
            }
        }
        return false;
    }

    #[DataProvider('internalPaths')]
    public function testApacheRefusesInternalFiles(string $path): void
    {
        self::assertTrue(self::apacheDenies($path), $path);
    }

    #[DataProvider('internalPaths')]
    public function testNginxRefusesInternalFiles(string $path): void
    {
        self::assertTrue(self::nginxDenies($path), $path);
    }

    public function testPublicFilesStayReachable(): void
    {
        foreach (['/index.php', '/scripts/actions.js', '/css/layout.css', '/' . DEFAULT_SKINPATH . 'formate.css', '/favicon.ico', '/robots.txt', '/.well-known/acme-challenge/token'] as $path) {
            self::assertFalse(self::apacheDenies($path), $path);
        }
    }

    public function testSecretsStayOutOfGitAndImages(): void
    {
        $root = dirname(__DIR__, 2);
        $gitignore = (string) file_get_contents("{$root}/.gitignore");
        $dockerignore = (string) file_get_contents("{$root}/.dockerignore");
        foreach (['/config/config.php', '.env', '/backups'] as $entry) {
            self::assertStringContainsString($entry, $gitignore);
        }
        foreach (['config/config.php', '.env', 'backups', 'tests'] as $entry) {
            self::assertMatchesRegularExpression('~^' . preg_quote($entry, '~') . '$~m', $dockerignore);
        }
    }
}
