<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Admin\UniverseReset;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Tests\Support\ScriptedPdo;
use Xmke\Xnova\View\Template;

final class UniverseResetTest extends TestCase
{
    private const int NOW = 1_800_000_000;

    private mixed $savedConfig = null;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        $this->savedConfig = $GLOBALS['game_config'] ?? null;
        $GLOBALS['game_config'] = ['metal_basic_income' => 20, 'crystal_basic_income' => 10, 'deuterium_basic_income' => 0, 'initial_fields' => 163];
    }

    protected function tearDown(): void
    {
        ScriptedPdo::reset();
        $GLOBALS['game_config'] = $this->savedConfig;
    }

    public function testEveryGameTableOfTheUniverseIsEmptiedAndThePlayersLast(): void
    {
        // Tables holding universe rows (or rows of its players) that a reset must not leave behind.
        foreach ([...Database::UNIVERSE_TABLES, 'fleet_insurances', 'fleet_commanders', 'market_offers', 'market_convoys', 'resource_transfers', 'points_history', 'combat_log', 'ip_log', 'sanctions', 'tickets', 'ticket_messages'] as $table) {
            self::assertContains($table, UniverseReset::TABLES);
        }
        self::assertSame('users', UniverseReset::TABLES[array_key_last(UniverseReset::TABLES)]);
        self::assertNotContains('accounts', UniverseReset::TABLES);
        self::assertNotContains('config', UniverseReset::TABLES);
    }

    public function testDefaultResetKeepsTheActivePlayersAndTheAccounts(): void
    {
        $connection = ScriptedPdo::install(['/onlinetime > \?/' => []]);

        $result = UniverseReset::run(false, self::NOW);

        self::assertSame(['kept' => 0, 'accounts' => 0], $result);
        $deletes = $connection->matching('/^DELETE FROM game_\w+ WHERE universe_id = 1$/');
        self::assertCount(count(UniverseReset::TABLES), $deletes);
        self::assertSame('DELETE FROM game_users WHERE universe_id = 1', $deletes[array_key_last($deletes)]);
        self::assertSame([self::NOW - UniverseReset::ACTIVE_PERIOD], array_values($this->statement($connection, '/onlinetime > \?/')['parameters']));
        self::assertSame([], $connection->matching('/game_accounts|game_auth_tokens|universe_id <> /'));
        self::assertCount(1, $connection->matching("/^UPDATE game_config SET config_value = \\? WHERE universe_id = 1 AND config_name = 'users_amount'/"));
    }

    public function testKeptPlayersGetANewPlayerRowAndHomePlanetAfterTheDeletes(): void
    {
        $connection = ScriptedPdo::install([
            '/onlinetime > \?/' => [[
                'account_id' => 4, 'username' => 'Kept', 'lang' => 'fr', 'authlevel' => 0, 'galaxy' => 1, 'system' => 2,
                'planet' => 8, 'register_time' => 100, 'planet_name' => 'Home',
            ]],
            '/`id_owner` = \?/' => [['id' => 5]],
        ]);

        self::assertSame(['kept' => 1, 'accounts' => 0], UniverseReset::run(false, self::NOW));

        $sql = array_column($connection->statements, 'sql');
        $lastDelete = max(array_keys(array_filter($sql, static fn (string $s): bool => str_starts_with($s, 'DELETE FROM'))));
        $insert = array_key_first(array_filter($sql, static fn (string $s): bool => str_starts_with($s, 'INSERT INTO game_users ')));
        self::assertGreaterThan($lastDelete, $insert);
        self::assertSame([4, 'Kept', 'fr', 0, 1, 2, 8, 100], array_values($connection->statements[$insert]['parameters']));
        self::assertNotSame([], $connection->matching('/^INSERT INTO game_planets /'));
    }

    public function testDeletingTheAccountsKeepsOnlyTheAdministrators(): void
    {
        $connection = ScriptedPdo::install([
            '/lobby_admin = 1/' => [['id' => 11], ['id' => 1]],
            '/LEFT JOIN game_planets/' => [],
            '/universe_id <> 1/' => [],
        ]);

        $result = UniverseReset::run(true, self::NOW);

        self::assertSame(['kept' => 0, 'accounts' => 1], $result);
        $kept = $this->statement($connection, '/LEFT JOIN game_planets/');
        self::assertStringContainsString('u.authlevel >= ? OR u.account_id IN (?, ?)', $kept['sql']);
        self::assertSame([LEVEL_ADMIN, 1, 11], array_values($kept['parameters']));
        self::assertStringNotContainsString('onlinetime', $kept['sql']);
        foreach (['/^DELETE FROM game_auth_tokens WHERE account_id NOT IN \(\?, \?\)$/', '/^DELETE FROM game_accounts WHERE id NOT IN \(\?, \?\)$/', '/FROM game_users WHERE universe_id <> 1 AND account_id IS NOT NULL AND account_id NOT IN \(\?, \?\)/'] as $pattern) {
            self::assertSame([1, 11], array_values($this->statement($connection, $pattern)['parameters']));
        }
        // The accounts go once the universe is emptied.
        $sql = array_column($connection->statements, 'sql');
        self::assertGreaterThan(array_search('DELETE FROM game_users WHERE universe_id = 1', $sql, true), array_search('DELETE FROM game_accounts WHERE id NOT IN (?, ?)', $sql, true));
    }

    public function testNoAccountIsDeletedWithoutAnyAdministratorAccount(): void
    {
        $connection = ScriptedPdo::install(['/lobby_admin = 1/' => [], '/LEFT JOIN game_planets/' => []]);

        self::assertSame(['kept' => 0, 'accounts' => 0], UniverseReset::run(true, self::NOW));
        self::assertSame([], $connection->matching('/^DELETE FROM game_(accounts|auth_tokens)|universe_id <> /'));
        self::assertStringContainsString('u.account_id IN (0)', $connection->matching('/LEFT JOIN game_planets/')[0]);
    }

    public function testTheFormOffersToDeleteTheAccounts(): void
    {
        $html = Template::render('admin/reset_body', ['csrf_token' => 't', 'adm_rz_accounts' => 'Delete accounts']);

        self::assertMatchesRegularExpression('/<input id="rz-accounts" name="delete_accounts" value="1" type="checkbox">/', $html);
        self::assertStringContainsString('Delete accounts', $html);
        self::assertStringNotContainsString(' checked', $html);
    }

    /** @return array{sql: string, parameters: array<int|string, mixed>} */
    private function statement(ScriptedPdo $connection, string $pattern): array
    {
        foreach ($connection->statements as $statement) {
            if (preg_match($pattern, $statement['sql'])) {
                return $statement;
            }
        }
        self::fail("No statement matches {$pattern}");
    }
}
