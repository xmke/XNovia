<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PhpPatchesTest extends TestCase
{
    public function testReleaseImagesPullTheNewestBaseImage(): void
    {
        $workflow = (string) file_get_contents(dirname(__DIR__, 2) . '/.github/workflows/docker-publish.yml');
        $builds = substr_count($workflow, 'uses: docker/build-push-action@');
        self::assertGreaterThan(0, $builds);
        self::assertSame($builds, substr_count($workflow, 'pull: true'));
    }

    public function testComposerChecksThePhpVersionAtStart(): void
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        // vendor/composer/platform_check.php stops the game on an older PHP unless this is disabled.
        self::assertNotFalse($composer['config']['platform-check'] ?? true);
        self::assertStringStartsWith('~8.5.', $composer['require']['php']);
    }

    public function testPhpVersionIsNotExposed(): void
    {
        self::assertMatchesRegularExpression('/^expose_php = Off$/m', (string) file_get_contents(dirname(__DIR__, 2) . '/docker/php.ini'));
    }
}
