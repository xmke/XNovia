<?php
/**
 * Tis file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

final class Database
{
    private static ?PDO $connection = null;
    private static ?string $tablePrefix = null;

    public static function connect(string $host, string $user, #[SensitiveParameter] string $password, string $database): PDO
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

        return new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => true,
            ]
        );
    }

    private static function connection(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/../config.php';
            $database = $config['global']['database'];
            $options = $database['options'];
            self::$tablePrefix = $database['table_prefix'];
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
        global $SqlQueries;
        $SqlQueries++;
        try {
            $connection = self::connection();
            $identifier = self::$tablePrefix . $table;
            if (!preg_match('/^[A-Za-z0-9_]*$/D', $identifier)) {
                throw new InvalidArgumentException('Invalid database table name.');
            }
            $statement = $connection->prepare(str_replace('{{table}}', $identifier, $sql));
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
        } catch (PDOException $exception) {
            error_log('Database operation failed: ' . $exception->getMessage());
            throw new RuntimeException('Database operation failed.');
        }
        return $statement;
    }

    public static function transaction(callable $operation): mixed
    {
        $connection = self::connection();
        $connection->beginTransaction();
        try {
            $result = $operation();
            $connection->commit();
            return $result;
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    public static function fetch(#[SensitiveParameter] string $sql, string $table, #[SensitiveParameter] array $parameters = []): ?array
    {
        $statement = self::query($sql, $table, $parameters);
        return $statement->fetch(PDO::FETCH_BOTH) ?: null;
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
        return (int) self::connection()->lastInsertId();
    }
}
