<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Support;

use PDO;
use PDOStatement;

/** @internal statement of ScriptedPdo */
final class ScriptedStatement extends PDOStatement
{
    /** @param list<array<string, mixed>> $rows */
    public function __construct(private array $rows, private \Closure $bind)
    {
    }

    public function bindValue(int|string $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        ($this->bind)($param, $value);
        return true;
    }

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        return array_shift($this->rows) ?? false;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        $rows = $this->rows;
        $this->rows = [];
        return $rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        $row = array_shift($this->rows);
        return $row === null ? false : array_values($row)[$column];
    }

    public function rowCount(): int
    {
        return 1;
    }
}
