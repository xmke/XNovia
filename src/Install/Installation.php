<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use SensitiveParameter;
use Throwable;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;

/**
 * A fresh installation, all or nothing: schema, administrator account, then settings file.
 *
 * MySQL and MariaDB commit implicitly on every CREATE/ALTER, so a database transaction cannot
 * cover the schema. The installation starts from a prefix with no table, and on any failure it
 * drops every table it created (their triggers go with them) and removes the settings file:
 * the database and the files are left as they were before.
 */
final class Installation
{
    /** Exception codes of the RuntimeException thrown by run(). */
    public const int TABLES_EXIST = 1;
    public const int CONFIG_NOT_WRITTEN = 2;

    public function __construct(
        private readonly PDO $connection,
        private readonly string $prefix,
    ) {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }
    }

    /**
     * @param array{host: string, user: string, password: string, database: string} $access written to the settings file
     * @throws RuntimeException TABLES_EXIST (nothing done) or CONFIG_NOT_WRITTEN (rolled back)
     * @throws Throwable any database error, after the rollback
     */
    public function run(
        string $configPath,
        #[SensitiveParameter] array $access,
        string $adminName,
        string $adminEmail,
        #[SensitiveParameter] string $adminPassword,
        string $planetName,
        string $language,
        ?Progress $progress = null,
    ): void {
        $progress ??= Progress::silent();
        $before = $progress->step('prefix', ['prefix' => $this->prefix], function (): array {
            $tables = $this->tables();
            if ($tables !== []) {
                throw new RuntimeException('Tables with this prefix already exist.', self::TABLES_EXIST);
            }
            return $tables;
        });
        $configExisted = is_file($configPath);
        try {
            Database::useConnection($this->connection, $this->prefix);
            $progress->section($progress->label('schema'));
            (new Migrator($this->connection, $this->prefix))->migrate($progress->section(...));
            $progress->section($progress->label('finish'));
            $progress->step('admin', ['username' => $adminName], static function () use ($adminName, $adminEmail, $adminPassword, $planetName, $language): void {
                AdminAccount::create($adminName, $adminEmail, $adminPassword, $planetName, $language);
            });
            $progress->step('config', [], function () use ($configPath, $access): void {
                if (!ConfigFile::write($configPath, $access['host'], $access['user'], $access['password'], $access['database'], $this->prefix)) {
                    throw new RuntimeException('The settings file could not be written.', self::CONFIG_NOT_WRITTEN);
                }
            });
        } catch (Throwable $error) {
            $progress->section($progress->label('rollback'));
            if (!$configExisted && is_file($configPath)) {
                $progress->step('remove_config', [], static fn (): bool => @unlink($configPath));
            }
            try {
                $this->dropTablesCreatedSince($before);
            } catch (Throwable $cleanup) {
                $database = \Xmke\Xnova\Core\DatabaseException::find($cleanup);
                error_log('XNova installer could not drop the tables it created: ' . ($database ?? $cleanup)->getMessage());
            }
            Config::forgetCache();
            throw $error;
        }
    }

    /**
     * Tables and views whose name starts with the prefix: name => type.
     *
     * @return array<string, string>
     */
    private function tables(): array
    {
        $statement = $this->connection->prepare(
            "SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ? ESCAPE '!'"
        );
        $statement->execute([strtr($this->prefix, ['!' => '!!', '_' => '!_', '%' => '!%']) . '%']);
        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** @param array<string, string> $before */
    private function dropTablesCreatedSince(array $before): void
    {
        $created = array_diff_key($this->tables(), $before);
        if ($created === []) {
            return;
        }
        $this->connection->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($created as $name => $type) {
                $quoted = '`' . str_replace('`', '``', $name) . '`';
                $this->connection->exec(($type === 'VIEW' ? 'DROP VIEW IF EXISTS ' : 'DROP TABLE IF EXISTS ') . $quoted);
            }
        } finally {
            $this->connection->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
