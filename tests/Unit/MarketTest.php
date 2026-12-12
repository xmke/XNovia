<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Market\Market;
use Xmke\Xnova\Http\Routes;

final class MarketTest extends TestCase
{
    public function testRatioUsesTheMerchantRates(): void
    {
        self::assertSame(1.0, Market::ratio('metal', 100000, 'crystal', 50000));
        self::assertSame(1.0, Market::ratio('deuterium', 10000, 'metal', 40000));
        self::assertSame(2.0, Market::ratio('crystal', 100000, 'metal', 100000));
    }

    public function testOffersAreValidated(): void
    {
        self::assertSame('', Market::validate('metal', 100000, 'crystal', 50000));
        self::assertSame('', Market::validate('metal', 100000, 'crystal', 100000));
        self::assertSame('', Market::validate('metal', 100000, 'crystal', 25000));
        self::assertSame('ratio', Market::validate('metal', 100000, 'crystal', 100001));
        self::assertSame('ratio', Market::validate('metal', 100000, 'crystal', 24999));
        self::assertSame('resource', Market::validate('metal', 100000, 'metal', 100000));
        self::assertSame('resource', Market::validate('gold', 100000, 'metal', 100000));
        self::assertSame('amount', Market::validate('metal', Market::minAmount() - 1, 'crystal', 1000));
        self::assertSame('amount', Market::validate('metal', Market::MAX_AMOUNT + 1, 'crystal', Market::MAX_AMOUNT));
    }

    public function testPageAndLanguages(): void
    {
        self::assertNotNull(Routes::find('market'));
        $english = self::strings('en');
        $french = self::strings('fr');
        self::assertSame(array_keys($english), array_keys($french));
        foreach ($english as $key => $text) {
            self::assertSame(substr_count($text, '%s'), substr_count($french[$key], '%s'), $key);
        }
    }

    private static function strings(string $language): array
    {
        $lang = [];
        $lang = \Xmke\Xnova\Common\Language::strings($language, ['market']);
        return $lang;
    }
}
