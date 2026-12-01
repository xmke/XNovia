<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class RuntimeTest extends TestCase
{
    public function testRunsOnASupportedPhpRelease(): void
    {
        // PHP 8.5 is supported until the end of 2029; older branches are dropped by composer.json.
        self::assertGreaterThanOrEqual(80513, PHP_VERSION_ID);
        self::assertLessThan(80600, PHP_VERSION_ID);
    }

    public function testComposerRequiresTheSameBranch(): void
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('~8.5.13', $composer['require']['php']);
    }

    public function testDockerImagesUseTheSameBranch(): void
    {
        $dockerfile = (string) file_get_contents(dirname(__DIR__, 2) . '/Dockerfile');
        self::assertMatchesRegularExpression('/^ARG PHP_VERSION=8\.5$/m', $dockerfile);
    }
}
