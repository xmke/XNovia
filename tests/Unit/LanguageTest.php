<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Common\Language;

final class LanguageTest extends TestCase
{
    protected function tearDown(): void
    {
        Language::useServer(Language::DEFAULT_LANGUAGE);
    }

    public function testAvailableLanguagesAreTheFoldersOfTheLanguageDirectory(): void
    {
        $folders = array_map(static fn (string $file): string => basename(dirname($file)), glob(dirname(__DIR__, 2) . '/language/*/options.json') ?: []);
        sort($folders);
        $codes = array_keys(Language::available());
        sort($codes);
        self::assertSame($folders, $codes);
        self::assertSame('Français', Language::available()['fr']);
    }

    public function testTheServerLanguageIsTheDefaultOfVisitorsAndNewPlayers(): void
    {
        Language::useServer('fr');
        self::assertSame('fr', Language::server());
        self::assertSame('fr', Language::resolve(null));
        self::assertSame('it', Language::resolve('it'));
        self::assertSame('fr', Language::resolve('../en'));
    }

    public function testAnUnknownServerLanguageFallsBackToTheDefaultLanguage(): void
    {
        Language::useServer('xx');
        self::assertSame(Language::DEFAULT_LANGUAGE, Language::server());
    }
}
