<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Support;

use PDO;
use PDOStatement;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;

/**
 * Connection without a server for Core\Database: every prepared statement is recorded, and a
 * statement whose SQL matches a route returns that route's rows. Count the queries of code
 * that only runs against MySQL.
 */
final class ScriptedPdo extends PDO
{
    /** @var list<array{sql: string, parameters: array<int|string, mixed>}> */
    public array $statements = [];

    /** @param array<string, list<array<string, mixed>>> $routes regex => rows */
    public function __construct(private array $routes = [])
    {
    }

    private static ?int $previousUniverse = null;

    /** Use a new scripted connection in universe 1; call reset() in tearDown(). */
    public static function install(array $routes = []): self
    {
        $connection = new self($routes);
        self::$previousUniverse = Universe::isSet() ? Universe::id() : null;
        Database::useConnection($connection, 'game_');
        Universe::set(1);
        return $connection;
    }

    /** Back to the settings-file connection and to the universe selected before install(). */
    public static function reset(): void
    {
        (new \ReflectionProperty(Database::class, 'connection'))->setValue(null, null);
        Universe::set(self::$previousUniverse);
        self::$previousUniverse = null;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $rows = [];
        foreach ($this->routes as $pattern => $routeRows) {
            if (preg_match($pattern, $query)) {
                $rows = $routeRows;
                break;
            }
        }
        $index = count($this->statements);
        $this->statements[] = ['sql' => preg_replace('/\s+/', ' ', $query), 'parameters' => []];
        return new ScriptedStatement($rows, function (int|string $position, mixed $value) use ($index): void {
            $this->statements[$index]['parameters'][$position] = $value;
        });
    }

    public function beginTransaction(): bool
    {
        return true;
    }

    public function commit(): bool
    {
        return true;
    }

    public function rollBack(): bool
    {
        return true;
    }

    public function inTransaction(): bool
    {
        return false;
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return '1';
    }

    /** @return list<string> SQL of the statements matching $pattern */
    public function matching(string $pattern): array
    {
        return array_values(array_filter(array_column($this->statements, 'sql'), static fn (string $sql): bool => (bool) preg_match($pattern, $sql)));
    }
}
