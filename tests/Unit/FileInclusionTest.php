<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\GameData;

final class FileInclusionTest extends TestCase
{
    public function testLoadsLanguageFiles(): void
    {
        global $lang, $user;
        $lang = [];
        $user = ['lang' => 'fr'];
        Language::load('admin/interface');
        self::assertNotEmpty($lang);
    }

    /** @return iterable<array{string}> */
    public static function forgedNames(): iterable
    {
        yield ['../../config/config'];
        yield ['/etc/passwd'];
        yield ['php://filter/resource=index'];
        yield ['https://example.com/x'];
        yield ["overview\0"];
        yield ['admin/../../index'];
    }

    #[DataProvider('forgedNames')]
    public function testRefusesPathsOutsideTheLanguageFolder(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Language::load($name);
    }

    public function testRefusesOtherExtensions(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Language::load('overview', '.php');
    }

    public function testPlayerLanguageIsWhitelisted(): void
    {
        self::assertSame('fr', Language::resolve('fr'));
        // An unknown code falls back to the server language, which a local database may set.
        self::assertArrayHasKey(Language::server(), Language::available());
        self::assertSame(Language::server(), Language::resolve('../../config'));
    }

    public function testGameDataTablesAreWhitelisted(): void
    {
        self::assertNotEmpty(GameData::prices());
        $load = new \ReflectionMethod(GameData::class, 'load');
        $this->expectException(\InvalidArgumentException::class);
        $load->invoke(null, '../../config/config');
    }

    public function testIncludesNeverUseRequestData(): void
    {
        foreach (SourceScanTest::sources() as $path => $source) {
            self::assertDoesNotMatchRegularExpression(
                '/\b(include|require)(_once)?\b[^;]*\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES)/',
                $source,
                $path
            );
        }
    }

    public function testUrlsCannotBeIncluded(): void
    {
        self::assertSame('0', ini_get('allow_url_include') ?: '0');
        self::assertMatchesRegularExpression('/^allow_url_include = Off$/m', (string) file_get_contents(dirname(__DIR__, 2) . '/docker/php.ini'));
    }
}
