<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Install\FilePermissions;

final class FilePermissionsTest extends TestCase
{
    public function testFindsReadableSettingsAndWorldWritableFolders(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Unix permissions.');
        }
        $root = sys_get_temp_dir() . '/xnovia-perm-' . bin2hex(random_bytes(4));
        mkdir("{$root}/config", 0770, true);
        mkdir("{$root}/cache", 0770);
        mkdir("{$root}/src", 0755);
        chmod($root, 0755);
        file_put_contents("{$root}/config/config.php", '<?php return [];');
        try {
            chmod("{$root}/config/config.php", 0640);
            // Run as the web user, the folders created by the test are its own: that is reported too.
            $problems = array_filter(FilePermissions::problems($root), static fn (string $p): bool => !str_contains($p, 'by the PHP user'));
            self::assertSame([], array_values($problems));

            chmod("{$root}/config/config.php", 0644);
            chmod("{$root}/src", 0777);
            $problems = implode("\n", FilePermissions::problems($root));
            self::assertStringContainsString('config/config.php is readable by other users', $problems);
            self::assertStringContainsString('src/ is writable by every user', $problems);
        } finally {
            unlink("{$root}/config/config.php");
            rmdir("{$root}/config");
            rmdir("{$root}/cache");
            rmdir("{$root}/src");
            rmdir($root);
        }
    }

    public function testImagesKeepTheCodeReadOnly(): void
    {
        $dockerfile = (string) file_get_contents(dirname(__DIR__, 2) . '/Dockerfile');
        self::assertSame(2, substr_count($dockerfile, 'chown root:www-data /var/www/html && chmod 0755 /var/www/html'));
        self::assertStringContainsString('find /app -type f -exec chmod 644 {} +', $dockerfile);
        self::assertSame(2, substr_count($dockerfile, 'chmod -R u+rwX,g+rwX,o-rwx cache config'));
    }

    public function testSettingsFileIsWrittenPrivate(): void
    {
        self::assertStringContainsString('@chmod($path, 0640);', (string) file_get_contents(dirname(__DIR__, 2) . '/src/Install/ConfigFile.php'));
    }
}
