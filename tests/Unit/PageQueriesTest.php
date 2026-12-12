<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Queries saved on every page since the workers make the game progress: the universe, the
 * production events and the news come from the settings cache, the resource bar is a light route.
 */
final class PageQueriesTest extends TestCase
{
    private static function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    public function testScheduleAndUniversesComeFromTheSettingsCache(): void
    {
        self::assertStringContainsString('Config::running(\Xmke\Xnova\Core\Config::EVENTS', self::source('src/Admin/GameEvents.php'));
        self::assertStringContainsString('Config::running(\Xmke\Xnova\Core\Config::NEWS', self::source('src/Admin/Announcements.php'));
        self::assertStringContainsString('Config::forUniverse(0)[Config::UNIVERSES]', self::source('src/Lobby/Universes.php'));
        // The administration empties the cache when it changes them.
        self::assertSame(4, substr_count(self::source('src/Controller/Admin/UniverseController.php'), 'the pages read the schedule from the settings cache'));
        self::assertSame(3, substr_count(self::source('src/Lobby/Universes.php'), 'Config::forgetCache(); // the universes are kept with the lobby settings'));
    }

    public function testTheResourceBarIsALightRoute(): void
    {
        self::assertStringContainsString("'resources_json' => new Route(Pages\ServiceController::class, light: true", self::source('src/Http/Routes.php'));
        self::assertStringContainsString('AND id = ? AND id_owner = ? AND destroyed = 0', self::source('src/Controller/ServiceController.php'));
    }
}
