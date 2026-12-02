<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Install\Migration\M0004Lobby;
use Xmke\Xnova\Lobby\Universes;
use Xmke\Xnova\Lobby\UniverseSettings;

/**
 * Universes share the game tables: every statement on them must name its universe.
 */
final class UniverseTest extends TestCase
{
    /** @return iterable<array{string, string}> */
    public static function unscopedStatements(): iterable
    {
        yield ['SELECT * FROM {{table}} WHERE id = ?', 'planets'];
        yield ['UPDATE {{table}} SET metal = 0', 'planets'];
        yield ['SELECT u.id FROM {{table}}users AS u JOIN {{table}}planets AS p ON p.id_owner = u.id', ''];
        yield ['DELETE FROM {{table}} WHERE fleet_id = ?', 'fleets'];
    }

    #[DataProvider('unscopedStatements')]
    public function testStatementsWithoutUniverseAreRefused(string $sql, string $table): void
    {
        $this->expectException(LogicException::class);
        Database::requireUniverseFilter($sql, $table);
    }

    public function testScopedAndLobbyStatementsPass(): void
    {
        Database::requireUniverseFilter('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'planets');
        Database::requireUniverseFilter('SELECT * FROM {{table}} WHERE id = ?', 'accounts');
        Database::requireUniverseFilter('SELECT * FROM {{table}} WHERE id = ?', 'universes');
        $this->addToAssertionCount(3);
    }

    public function testMigrationScopesEveryGameTable(): void
    {
        // Tables created later (stock_accounts) get their universe_id from their own migration.
        self::assertSame([], array_diff(M0004Lobby::UNIVERSE_TABLES, Database::UNIVERSE_TABLES));
        self::assertSame(['stock_accounts'], array_values(array_diff(Database::UNIVERSE_TABLES, M0004Lobby::UNIVERSE_TABLES)));
    }

    public function testNoUniverseMeansNoGameStatement(): void
    {
        Universe::set(null);
        $this->expectException(LogicException::class);
        Universe::id();
    }

    public function testWithinRestoresTheUniverse(): void
    {
        Universe::set(1);
        self::assertSame(2, Universe::within(2, static fn (): int => Universe::id()));
        self::assertSame(1, Universe::id());
        Universe::set(null);
    }

    public function testEditableSettingsAreChecked(): void
    {
        self::assertSame('5000', UniverseSettings::clean('game_speed', '5000'));
        self::assertNull(UniverseSettings::clean('game_speed', '0'));
        self::assertNull(UniverseSettings::clean('game_speed', '1e3'));
        self::assertNull(UniverseSettings::clean('max_planet', '16'));
        self::assertSame('1', UniverseSettings::clean('enable_marchand', 'on'));
        self::assertSame('0', UniverseSettings::clean('enable_marchand', '0'));
        self::assertNull(UniverseSettings::clean('users_amount', '3'));
        foreach (array_keys(UniverseSettings::EDITABLE) as $name) {
            self::assertArrayHasKey($name, UniverseSettings::DEFAULTS);
        }
    }

    public function testEnteringAUniverse(): void
    {
        $now = 1000;
        $open = ['opens_at' => 0, 'archived_at' => 0, 'registration_open' => 1];
        $later = ['opens_at' => 2000] + $open;
        $archived = ['archived_at' => 500] + $open;
        $player = ['authlevel' => 0];
        $staff = ['authlevel' => 1];

        self::assertTrue(Universes::canEnter($open, $player, false, $now));
        self::assertFalse(Universes::canEnter($open, null, true, $now));
        self::assertFalse(Universes::canEnter($later, $player, false, $now));
        self::assertTrue(Universes::canEnter($later, $staff, false, $now));
        self::assertTrue(Universes::canEnter($later, $player, true, $now));
        self::assertFalse(Universes::canEnter($archived, $staff, true, $now));
        self::assertTrue(Universes::acceptsPlayers($open, $now));
        self::assertFalse(Universes::acceptsPlayers($archived, $now));
        self::assertFalse(Universes::acceptsPlayers($archived, $now, true));
        self::assertFalse(Universes::acceptsPlayers($later, $now));
        self::assertTrue(Universes::acceptsPlayers($later, 2000));
        self::assertTrue(Universes::acceptsPlayers($later, $now, true));
        self::assertFalse(Universes::acceptsPlayers(['registration_open' => 0] + $open, $now));
    }
}
