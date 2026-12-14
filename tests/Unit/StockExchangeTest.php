<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\StockExchange;
use Xmke\Xnova\Http\Routes;
use Xmke\Xnova\Lobby\UniverseSettings;

final class StockExchangeTest extends TestCase
{
    private array $savedConfig = [];

    protected function setUp(): void
    {
        $this->savedConfig = is_array($GLOBALS['game_config'] ?? null) ? $GLOBALS['game_config'] : [];
    }

    protected function tearDown(): void
    {
        $GLOBALS['game_config'] = $this->savedConfig;
        \Xmke\Xnova\Tests\Support\ScriptedPdo::reset();
    }

    public function testAClosePaysEachPlanetAndItsAccountInOneStatement(): void
    {
        $connection = \Xmke\Xnova\Tests\Support\ScriptedPdo::install([
            '/FROM game_stock_accounts AS s\s+JOIN/' => [
                ['planet_id' => 5, 'owner_id' => 1, 'metal' => 20000, 'crystal' => 0, 'deuterium' => 10000, 'name' => 'A', 'galaxy' => 1, 'system' => 1, 'planet' => 1],
                ['planet_id' => 6, 'owner_id' => 2, 'metal' => 0, 'crystal' => 30000, 'deuterium' => 0, 'name' => 'B', 'galaxy' => 1, 'system' => 1, 'planet' => 2],
            ],
        ]);
        $statements = [];
        (new \ReflectionMethod(StockExchange::class, 'payOut'))->invokeArgs(null, [100, &$statements]);

        $payments = $connection->matching('/^UPDATE .*game_planets\b/');
        self::assertCount(2, $payments);
        self::assertSame([], $connection->matching('/^UPDATE game_stock_accounts SET last_metal/'));
        foreach ($payments as $sql) {
            self::assertStringContainsString('p.metal = ' . \Xmke\Xnova\Game\Planet\LiveResources::amount('metal', 'p.') . ' + ?', $sql);
            self::assertStringContainsString('s.last_metal = s.last_metal + ?', $sql);
        }
        $first = array_values(array_filter($connection->statements, static fn (array $s): bool => $s['sql'] === $payments[0]))[0];
        self::assertSame([200, 0, 100, 200, 0, 100, 5], array_values($first['parameters']));
        self::assertSame(300, $statements[2][6]['crystal']);
    }

    public function testAccountLimitFollowsThePlanetLimit(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        self::assertSame(MAX_PLAYER_PLANETS, StockExchange::MAX_ACCOUNTS);
        self::assertSame('1', UniverseSettings::clean('stock_max_accounts', '1'));
        self::assertSame((string) MAX_PLAYER_PLANETS, UniverseSettings::clean('stock_max_accounts', (string) MAX_PLAYER_PLANETS));
        self::assertNull(UniverseSettings::clean('stock_max_accounts', '0'));
        self::assertNull(UniverseSettings::clean('stock_max_accounts', (string) (MAX_PLAYER_PLANETS + 1)));
        self::assertSame('0', UniverseSettings::DEFAULTS['stock_enabled']);
    }

    public function testSettingsAreReadSafely(): void
    {
        $GLOBALS['game_config'] = [];
        self::assertFalse(StockExchange::isEnabled());
        self::assertSame(1, StockExchange::maxAccounts());
        self::assertSame(0, StockExchange::rate());
        self::assertSame(0, StockExchange::nextCloseAt());

        $GLOBALS['game_config'] = ['stock_enabled' => '1', 'stock_max_accounts' => '50', 'stock_rate' => '237', 'stock_closed_at' => '1000'];
        self::assertTrue(StockExchange::isEnabled());
        self::assertSame(StockExchange::MAX_ACCOUNTS, StockExchange::maxAccounts());
        self::assertSame(237, StockExchange::rate());
        self::assertSame(1000 + StockExchange::PERIOD, StockExchange::nextCloseAt());

        $GLOBALS['game_config']['stock_rate'] = '500';
        self::assertSame(0, StockExchange::rate());
    }

    public function testRatesStayBetweenOneAndFourHundredNinetyNineBasisPoints(): void
    {
        for ($draw = 0; $draw < 500; $draw++) {
            $rate = StockExchange::drawRate();
            self::assertGreaterThanOrEqual(1, $rate);
            self::assertLessThanOrEqual(499, $rate);
        }
        self::assertSame('0.01', StockExchange::formatRate(1));
        self::assertSame('4,99', StockExchange::formatRate(499, ','));
    }

    public function testGainsAreRoundedDownWithoutFloatErrors(): void
    {
        self::assertSame(0, StockExchange::gain(99, 100));
        self::assertSame(1, StockExchange::gain(100, 100));
        self::assertSame(499, StockExchange::gain(10000, 499));
        self::assertSame(23_700_000_000, StockExchange::gain(1_000_000_000_000, 237));
        self::assertSame(intdiv(123_456_789 * 321, 10000), StockExchange::gain(123_456_789, 321));
    }

    public function testWithdrawalsTakeThePendingAmountFirst(): void
    {
        self::assertSame([300, 0], StockExchange::split(300, 500, 1000));
        self::assertSame([500, 700], StockExchange::split(1200, 500, 1000));
        self::assertSame([0, 0], StockExchange::split(0, 500, 1000));
        self::assertNull(StockExchange::split(1501, 500, 1000));
        self::assertNull(StockExchange::split(-1, 500, 1000));
    }

    public function testFormAmountsAreWholeNumbers(): void
    {
        self::assertSame(['metal' => 1000, 'crystal' => 0, 'deuterium' => 25000], StockExchange::amounts(['metal' => '1 000', 'deuterium' => '25.000']));
        self::assertNull(StockExchange::amounts(['metal' => '-5']));
        self::assertNull(StockExchange::amounts(['crystal' => '1e5']));
        self::assertNull(StockExchange::amounts(['metal' => ['1']]));
    }

    public function testStatementsAreWrittenInThePlayersLanguage(): void
    {
        $before = $GLOBALS['lang'] ?? null;
        $french = Language::strings('fr', ['tech', 'stockexchange']);
        self::assertSame(',', $french['stock_decimal_point']);
        self::assertSame('Métal', $french['Metal']);
        // An unknown code gets the server language, which a local database may set.
        self::assertSame(
            Language::strings(Language::server(), ['stockexchange'])['stock_decimal_point'],
            Language::strings('xx', ['stockexchange'])['stock_decimal_point']
        );
        self::assertSame($before, $GLOBALS['lang'] ?? null);
        $this->expectException(\InvalidArgumentException::class);
        Language::strings('fr', ['../config']);
    }

    public function testThePageIsRouted(): void
    {
        self::assertNotNull(Routes::find('stock_exchange'));
    }
}
