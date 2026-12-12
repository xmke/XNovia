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

    public function testFallbackPreservesNestedKeysAndDoesNotUseTheServerLocale(): void
    {
        Language::useServer('fr');
        $italian = Language::strings('it', ['commanders', 'tech', 'admin/interface']);
        $english = Language::strings('en', ['commanders', 'tech', 'admin/interface']);

        self::assertSame($english['cmd_rules'], $italian['cmd_rules']);
        self::assertNotSame($english['tech'][1], $italian['tech'][1]);
        self::assertNotSame($english['adm_sales_active'], $italian['adm_sales_active']);
    }

    public function testNamedArgumentsAndApostrophesInNotifications(): void
    {
        $messages = Language::strings('fr', ['sanctions', 'commanders']);
        self::assertSame(
            "Votre compte est banni jusqu'au <b>demain</b> pour le motif suivant : <b>{motif}</b>.",
            Language::format($messages['gm_notify_ban'], ['reason' => '{motif}', 'endDate' => 'demain'], 'fr')
        );
        self::assertStringContainsString(
            "+3 % d'attaque",
            Language::format($messages['cmd_rules'], [
                'captureChance' => 20, 'maxLevel' => 12, 'maxPoints' => 10, 'fuel' => 2, 'speed' => 1, 'attack' => 3,
            ], 'fr')
        );
    }

    public function testGalaxyPlanetCountUsesIcuPluralBranches(): void
    {
        self::assertSame('', Language::format('', [], 'fr'));
        $pattern = Language::strings('fr', ['galaxy'])['gf_planet_count'];
        self::assertSame('Aucune planète peuplée.', Language::format($pattern, ['count' => 0], 'fr'));
        self::assertSame('1 planète peuplée.', Language::format($pattern, ['count' => 1], 'fr'));
        self::assertSame('4 planètes peuplées.', Language::format($pattern, ['count' => 4], 'fr'));
    }

    public function testEveryCatalogLeafIsAnIcuMessage(): void
    {
        $root = dirname(__DIR__, 2) . '/language';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }

            $locale = substr($file->getPathname(), strlen($root) + 1, 2);
            $messages = json_decode((string) file_get_contents($file->getPathname()), true, 512, JSON_THROW_ON_ERROR);
            array_walk_recursive($messages, static function (mixed $pattern, int|string $key) use ($file, $locale): void {
                $label = $file->getPathname() . ':' . $key;
                self::assertIsString($pattern, $label);
                self::assertDoesNotMatchRegularExpression('/%(?:[1-9]\d*\$)?(?:\.\d+f|[ds])/', $pattern, $label);
                if ($pattern !== '') {
                    self::assertInstanceOf(\MessageFormatter::class, \MessageFormatter::create($locale, $pattern), $label);
                }
            });
        }
    }

}
