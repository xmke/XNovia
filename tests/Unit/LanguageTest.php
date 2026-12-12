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

    public function testNoCatalogMessageIsFilledWithPrintfPlaceholders(): void
    {
        foreach (self::sources() as $path => $source) {
            self::assertDoesNotMatchRegularExpression('/str_replace\(\s*[\'"]%[ds][\'"]|\bv?sprintf\(\s*(?:\(string\)\s*)?\(?\s*\$(?:lang|strings|messages)\[/', $source, $path);
        }
    }

    /** MessageFormatter leaves a missing argument as "{name}" in the text: every one must be given. */
    public function testFormatCallsGiveEveryArgumentOfTheirMessage(): void
    {
        $expected = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/language', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() === 'json') {
                $messages = json_decode((string) file_get_contents($file->getPathname()), true, 512, JSON_THROW_ON_ERROR);
                array_walk_recursive($messages, static function (mixed $pattern, int|string $key) use (&$expected): void {
                    preg_match_all('/\{\s*([A-Za-z_]\w*)\s*[,}]/', (string) $pattern, $names);
                    $expected[$key] = array_unique([...$expected[$key] ?? [], ...$names[1]]);
                });
            }
        }
        $checked = 0;
        foreach (self::sources() as $path => $source) {
            // Language::format($lang['key'], [...]) with a literal key: the call up to its closing parenthesis.
            preg_match_all('/Language::format(\((?:[^()]++|(?1))*\))/', $source, $calls);
            foreach ($calls[1] as $call) {
                if (!preg_match('/^\(\s*(?:\(string\)\s*)?\(?\s*\$\w+\[\'(\w+)\'\]\s*(?:\?\?|,|\))/', $call, $key) || !isset($expected[$key[1]]) || str_contains($call, '...')) {
                    continue;
                }
                preg_match_all('/[\'"](\w+)[\'"]\s*=>/', $call, $given);
                self::assertSame([], array_values(array_diff($expected[$key[1]], $given[1])), "{$path}: {$key[1]}");
                $checked++;
            }
        }
        self::assertGreaterThan(50, $checked);
    }

    /** @return array<string, string> PHP sources of the game and of the installer. */
    private static function sources(): array
    {
        $root = dirname(__DIR__, 2);
        $sources = [];
        foreach (['src', 'install'] as $directory) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/{$directory}", \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->getExtension() === 'php') {
                    $sources[$file->getPathname()] = (string) file_get_contents($file->getPathname());
                }
            }
        }
        return $sources;
    }
}
