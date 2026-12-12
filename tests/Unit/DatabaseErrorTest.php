<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\DatabaseException;
use Xmke\Xnova\Lobby\Account;

/**
 * An SQL error keeps its SQLSTATE, MySQL error code, driver message, statement and calling line,
 * and is logged under the reference the visitor sees.
 */
final class DatabaseErrorTest extends TestCase
{
    private string $log = '';
    private string|false $previousLog = false;

    protected function setUp(): void
    {
        $this->log = (string) tempnam(sys_get_temp_dir(), 'xnsql');
        $this->previousLog = ini_set('error_log', $this->log);
    }

    protected function tearDown(): void
    {
        ini_set('error_log', (string) $this->previousLog);
        @unlink($this->log);
        (new \ReflectionProperty(Database::class, 'connection'))->setValue(null, null);
        (new \ReflectionProperty(Database::class, 'queryLog'))->setValue(null, null);
        Account::set(null);
        unset($GLOBALS['user']);
    }

    private static function pdoError(string $message, ?array $info, int|string $code = 0): PDOException
    {
        $error = new PDOException($message, is_int($code) ? $code : 0);
        if (is_string($code)) {
            (new \ReflectionProperty(PDOException::class, 'code'))->setValue($error, $code);
        }
        $error->errorInfo = $info;
        return $error;
    }

    /** Connection whose statements fail with $error. */
    private static function failingConnection(PDOException $error, bool $failCommit = false): PDO
    {
        return new class ($error, $failCommit) extends PDO {
            public function __construct(private PDOException $error, private bool $failCommit)
            {
            }

            public function prepare(string $query, array $options = []): \PDOStatement|false
            {
                throw $this->error;
            }

            public function beginTransaction(): bool
            {
                return true;
            }

            public function commit(): bool
            {
                if ($this->failCommit) {
                    throw $this->error;
                }
                return true;
            }

            public function inTransaction(): bool
            {
                return true;
            }

            public function rollBack(): bool
            {
                return true;
            }
        };
    }

    private function logged(): string
    {
        return (string) file_get_contents($this->log);
    }

    public function testFailedStatementKeepsTheDriverCodeAndIsLogged(): void
    {
        $pdo = self::pdoError("SQLSTATE[42S02]: Base table or view not found: 1146 Table 'game_universes' doesn't exist",
            ['42S02', 1146, "Table 'game_universes' doesn't exist"], '42S02');
        Database::useConnection(self::failingConnection($pdo), 'game_');

        try {
            Database::fetch('SELECT id FROM {{table}} WHERE name = ? AND secret = ?', 'universes', ['Andromeda', 'hunter2-secret']);
            self::fail('No exception');
        } catch (DatabaseException $error) {
            $line = __LINE__ - 3;
        }

        self::assertInstanceOf(\RuntimeException::class, $error);
        self::assertSame(1146, $error->getCode());
        self::assertSame(1146, $error->driverCode);
        self::assertSame('42S02', $error->sqlState);
        self::assertSame("Table 'game_universes' doesn't exist", $error->driverMessage);
        self::assertSame($pdo, $error->getPrevious());
        self::assertSame('SELECT id FROM game_universes WHERE name = ? AND secret = ?', $error->statement);
        self::assertSame('2 (string, string)', $error->parameterTypes);
        self::assertSame('tests/Unit/DatabaseErrorTest.php', $error->callerFile);
        self::assertSame($line, $error->callerLine);
        self::assertMatchesRegularExpression('/^[0-9a-f]{12}$/', $error->reference);
        self::assertStringContainsString("[{$error->reference}]", $error->getMessage());
        self::assertStringContainsString('SQLSTATE[42S02] error 1146', $error->getMessage());

        $log = $this->logged();
        self::assertStringContainsString("XNovia SQL error [{$error->reference}] SQLSTATE[42S02] error 1146: Table 'game_universes' doesn't exist", $log);
        self::assertStringContainsString("at tests/Unit/DatabaseErrorTest.php:{$line}", $log);
        self::assertStringContainsString('statement: SELECT id FROM game_universes WHERE name = ? AND secret = ?', $log);
        self::assertStringNotContainsString('hunter2-secret', $log);
        self::assertStringNotContainsString('Andromeda', $log);
        self::assertSame(1, substr_count(trim($log), "\n") + 1, 'one log line');
        self::assertSame(1146, BackgroundWorker::driverCode($error));
    }

    public function testValuesQuotedByTheServerAreMasked(): void
    {
        $pdo = self::pdoError("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'alice@example.com' for key 'email'",
            ['23000', 1062, "Duplicate entry 'alice@example.com' for key 'email'"]);
        Database::useConnection(self::failingConnection($pdo), 'game_');

        try {
            Database::query('INSERT INTO {{table}} (email, note) VALUES (?, ?)', 'accounts', ['alice@example.com', 'private note']);
            self::fail('No exception');
        } catch (DatabaseException $error) {
        }

        self::assertSame(1062, $error->getCode());
        self::assertSame("Duplicate entry '...' for key 'email'", $error->driverMessage);
        self::assertStringNotContainsString('alice@example.com', $this->logged());
        self::assertStringNotContainsString('alice@example.com', $error->getMessage());
    }

    public function testConnectionErrorsWithoutErrorInfo(): void
    {
        $error = DatabaseException::fromPdo(self::pdoError('SQLSTATE[HY000] [2002] Connection refused', null, 2002));

        self::assertSame('HY000', $error->sqlState);
        self::assertSame(2002, $error->getCode());
        self::assertSame('Connection refused', $error->driverMessage);
        self::assertSame('', $error->statement);
        self::assertStringContainsString("[{$error->reference}] SQLSTATE[HY000] error 2002: Connection refused", $this->logged());
    }

    public function testFailedCommitIsWrappedAndRolledBack(): void
    {
        $pdo = self::pdoError('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock',
            ['40001', 1213, 'Deadlock found when trying to get lock']);
        Database::useConnection(self::failingConnection($pdo, true), 'game_');

        try {
            Database::transaction(static fn (): int => 1);
            self::fail('No exception');
        } catch (DatabaseException $error) {
        }

        self::assertSame(1213, $error->getCode());
        self::assertSame('COMMIT', $error->statement);
        self::assertStringContainsString('error 1213', $this->logged());
    }

    public function testRawPdoErrorsFoundInAChainAreWrappedOnce(): void
    {
        $pdo = self::pdoError("SQLSTATE[42000]: Syntax error or access violation: 1142 ALTER command denied",
            ['42000', 1142, 'ALTER command denied']);
        $wrapped = DatabaseException::find(new \RuntimeException('Migration failed', 0, $pdo));

        self::assertNotNull($wrapped);
        self::assertSame(1142, $wrapped->driverCode);
        self::assertSame($wrapped, DatabaseException::find(new \LogicException('outer', 0, $wrapped)));
        self::assertNull(DatabaseException::find(new \RuntimeException('no SQL')));
    }

    public function testErrorPageShowsTheReferenceAndDetailsOnlyWhenGiven(): void
    {
        $page = (string) xnovia_error_page('0123456789ab', []);
        self::assertStringContainsString('0123456789ab', $page);
        self::assertStringNotContainsString('<li>', $page);

        $page = (string) xnovia_error_page('0123456789ab', ['statement: SELECT <b> FROM x']);
        self::assertStringContainsString('statement: SELECT &lt;b&gt; FROM x', $page);
    }

    public function testDetailsAreForAdministratorsInSqlDebugMode(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
        $GLOBALS['user'] = ['authlevel' => LEVEL_ADMIN];
        self::assertFalse(xnovia_error_details_allowed(), 'debug mode off');

        Database::enableQueryLog();
        self::assertTrue(xnovia_error_details_allowed());
        $GLOBALS['user'] = ['authlevel' => 0];
        self::assertFalse(xnovia_error_details_allowed());
        Account::set(['id' => 1, 'lobby_admin' => 1]);
        self::assertTrue(xnovia_error_details_allowed());
    }
}
