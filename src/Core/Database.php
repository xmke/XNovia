<?php

declare(strict_types=1);

namespace Xmke\Xnova\Core;

use InvalidArgumentException;
use LogicException;
use PDO;
use PDOException;
use PDOStatement;
use SensitiveParameter;
use Throwable;
use Xmke\Xnova\Game\Planet\LiveResources;

/**
 * PDO access layer. Every statement is prepared; values are always bound.
 *
 * "{{table}}" in a statement is replaced by the prefixed table name given as
 * second argument (or by the bare prefix when it is '', for joins written as
 * "{{table}}users").
 *
 * "{{universe}}" is replaced by the id of the current universe (Core\Universe): every
 * statement on a game table filters on it ("WHERE universe_id = {{universe}}").
 */
final class Database
{
    private static ?PDO $connection = null;
    private static string $tablePrefix = '';
    private static int $queryCount = 0;
    /** @var list<array{sql: string, ms: float}>|null */
    private static ?array $queryLog = null;

    /**
     * @template T of PDO
     * @param class-string<T> $class PDO or a subclass, such as the installer's TracedConnection
     * @return T
     */
    public static function connect(string $host, string $user, #[SensitiveParameter] string $password, string $database, string $class = PDO::class): PDO
    {
        // Preserve the host:port form accepted by the installer.
        $port = 3306;
        if (preg_match('/^(.+):(\d+)$/D', $host, $matches) && !str_contains($matches[1], ':')) {
            $host = $matches[1];
            $port = (int) $matches[2];
        }
        if (strpbrk($host . $database, ";\0") !== false || $port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Invalid database connection settings.');
        }

        return new $class(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => true,
                // One statement per call: an injected "; DROP ..." can never run.
                \Pdo\Mysql::ATTR_MULTI_STATEMENTS => false,
            ]
        );
    }

    /** Use this connection instead of the settings file (the installer, before the file is written). */
    public static function useConnection(PDO $connection, string $tablePrefix): void
    {
        self::$connection = $connection;
        self::$tablePrefix = $tablePrefix;
    }

    /** Close the connection: the next statement opens a new one (long-running workers). */
    public static function reset(): void
    {
        self::$connection = null;
    }

    private static function connection(): PDO
    {
        if (self::$connection === null) {
            $config = Config::installation();
            $database = $config['global']['database'];
            $options = $database['options'];
            self::$tablePrefix = (string) $database['table_prefix'];
            self::$connection = self::connect(
                $options['hostname'],
                $options['username'],
                $options['password'],
                $options['database']
            );
        }
        return self::$connection;
    }

    public static function query(#[SensitiveParameter] string $sql, string $table, #[SensitiveParameter] array $parameters = []): PDOStatement
    {
        self::$queryCount++;
        $start = self::$queryLog !== null ? hrtime(true) : 0;
        $prepared = '';
        try {
            $connection = self::connection();
            $identifier = self::$tablePrefix . $table;
            if (!preg_match('/^[A-Za-z0-9_]*$/D', $identifier)) {
                throw new InvalidArgumentException('Invalid database table name.');
            }
            self::requireUniverseFilter($sql, $table);
            if (str_contains($sql, '{{universe}}')) {
                // An integer from the session, never from the request: safe to inline.
                $sql = str_replace('{{universe}}', (string) Universe::id(), $sql);
            }
            $prepared = str_replace('{{table}}', $identifier, LiveResources::statement($sql, $table));
            $statement = $connection->prepare($prepared);
            foreach ($parameters as $position => $value) {
                $type = match (true) {
                    $value === null => PDO::PARAM_NULL,
                    is_bool($value) => PDO::PARAM_BOOL,
                    is_int($value) => PDO::PARAM_INT,
                    default => PDO::PARAM_STR,
                };
                $statement->bindValue(is_int($position) ? $position + 1 : $position, $value, $type);
            }
            $statement->execute();
            if (PHP_OS_FAMILY !== 'Windows' && preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $sql)
                && $statement->rowCount() > 0) {
                WorkerWakeup::changed($table, $sql, $connection->inTransaction());
            }
            // A write that changed no row (e.g. an interval claim that is not due) leaves the
            // settings as they are: the cache files stay valid.
            if ($table === 'config' && !preg_match('/^\s*SELECT\b/i', $sql)
                && ($statement->rowCount() > 0 || !preg_match('/^\s*(UPDATE|INSERT|DELETE|REPLACE)\b/i', $sql))) {
                Config::forgetCache();
            }
        } catch (PDOException $exception) {
            // Logged with its SQLSTATE, MySQL error code, statement and calling line.
            throw DatabaseException::fromPdo($exception, $prepared, $parameters);
        }
        if (self::$queryLog !== null) {
            self::$queryLog[] = ['sql' => preg_replace('/\s+/', ' ', $statement->queryString), 'ms' => (hrtime(true) - $start) / 1e6];
        }
        return $statement;
    }

    /**
     * Tables of the game: their rows belong to one universe (universe_id).
     */
    public const array UNIVERSE_TABLES = [
        'alliance', 'announcements', 'banned', 'buddy', 'combat_reports', 'declared', 'fleet_groups',
        'fleets', 'galaxy', 'messages', 'missile_attacks', 'moons', 'multi', 'notes', 'planets',
        'statpoints', 'stock_accounts', 'users', 'users_tech',
    ];

    /**
     * A statement on a game table that does not name universe_id would read or change the
     * rows of every universe: it is refused before reaching the database.
     */
    public static function requireUniverseFilter(string $sql, string $table): void
    {
        if (str_contains($sql, 'universe_id')) {
            return;
        }
        $tables = $table !== '' ? [$table] : [];
        if (preg_match_all('/\{\{table\}\}(\w+)/', $sql, $matches)) {
            $tables = [...$tables, ...$matches[1]];
        }
        // The live view shares the planets scope but has no rows of its own to reset.
        if (array_intersect($tables, self::UNIVERSE_TABLES) !== [] || in_array('planets_live', $tables, true)) {
            throw new LogicException('Statement on a game table without universe_id: ' . preg_replace('/\s+/', ' ', substr($sql, 0, 200)));
        }
    }

    /**
     * First row (numeric and named keys) or null.
     */
    public static function fetch(#[SensitiveParameter] string $sql, string $table, #[SensitiveParameter] array $parameters = []): ?array
    {
        return self::query($sql, $table, $parameters)->fetch(PDO::FETCH_BOTH) ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function fetchAll(#[SensitiveParameter] string $sql, string $table, #[SensitiveParameter] array $parameters = []): array
    {
        return self::query($sql, $table, $parameters)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function fetchColumn(#[SensitiveParameter] string $sql, string $table, #[SensitiveParameter] array $parameters = []): mixed
    {
        $value = self::query($sql, $table, $parameters)->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function transaction(callable $operation): mixed
    {
        try {
            $connection = self::connection();
            $connection->beginTransaction();
        } catch (PDOException $exception) {
            throw DatabaseException::fromPdo($exception, 'START TRANSACTION');
        }
        try {
            $result = $operation();
            try {
                $connection->commit();
                WorkerWakeup::finish(true);
            } catch (PDOException $exception) {
                throw DatabaseException::fromPdo($exception, 'COMMIT');
            }
            return $result;
        } catch (Throwable $error) {
            WorkerWakeup::finish(false);
            try {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
            } catch (PDOException $exception) {
                // Logged; the error that caused the rollback is the one thrown.
                DatabaseException::fromPdo($exception, 'ROLLBACK');
            }
            throw $error;
        }
    }

    /**
     * Quote a column name that cannot be bound as a parameter (e.g. an element
     * column taken from $resource). Anything but a plain identifier is rejected.
     */
    public static function identifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/D', $name)) {
            throw new InvalidArgumentException('Invalid SQL identifier.');
        }
        return '`' . $name . '`';
    }

    /**
     * Comma separated "?" placeholders for an IN (...) list of $count values.
     */
    public static function placeholders(int $count): string
    {
        if ($count < 1) {
            throw new InvalidArgumentException('An IN list needs at least one value.');
        }
        return implode(', ', array_fill(0, $count, '?'));
    }

    /**
     * "%term%" pattern for LIKE with the LIKE wildcards of the term escaped.
     */
    public static function containsPattern(string $term): string
    {
        return '%' . addcslashes($term, '\\%_') . '%';
    }

    public static function lastInsertId(): int
    {
        try {
            return (int) self::connection()->lastInsertId();
        } catch (PDOException $exception) {
            throw DatabaseException::fromPdo($exception, 'LAST_INSERT_ID()');
        }
    }

    public static function queryCount(): int
    {
        return self::$queryCount;
    }

    /**
     * Start recording executed statements (debug mode).
     */
    public static function enableQueryLog(): void
    {
        self::$queryLog ??= [];
    }

    /** Debug mode: administrators see statements and the details of SQL errors. */
    public static function queryLogEnabled(): bool
    {
        return self::$queryLog !== null;
    }

    /**
     * @return list<array{sql: string, ms: float}>
     */
    public static function queryLog(): array
    {
        return self::$queryLog ?? [];
    }
}
