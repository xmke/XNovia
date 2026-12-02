<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Lobby\UniverseSettings;

/**
 * Lobby and universes: accounts sign in on the lobby and play one player per universe.
 *
 * - "accounts" holds the sign-in data (name, password, email) taken out of "users", whose
 *   rows become the players of the accounts (users.account_id);
 * - "universes" lists the universes; every game table gets a universe_id and the existing
 *   game becomes universe 1;
 * - config rows get a universe_id: 0 for the lobby settings, 1 for the existing universe;
 * - auth_tokens belong to accounts.
 *
 * Each step checks the schema first, so running the migration again after a failure finishes it.
 */
final class M0004Lobby implements Migration
{
    /**
     * Tables holding the rows of one universe when this migration was written (tables added
     * later are created with their universe_id by their own migration).
     */
    public const array UNIVERSE_TABLES = [
        'alliance', 'announcements', 'banned', 'buddy', 'combat_reports', 'declared', 'fleet_groups',
        'fleets', 'galaxy', 'messages', 'missile_attacks', 'moons', 'multi', 'notes', 'planets',
        'statpoints', 'users', 'users_tech',
    ];

    /** Indexes rebuilt with universe_id first: table => index => columns. */
    private const array INDEXES = [
        'fleets' => [
            'fleet_origin' => 'universe_id, fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_start_type',
            'fleet_destination' => 'universe_id, fleet_end_galaxy, fleet_end_system, fleet_end_planet, fleet_end_type',
            'fleet_start_time' => 'universe_id, fleet_start_time',
            'fleet_end_time' => 'universe_id, fleet_end_time',
            'fleet_end_stay' => 'universe_id, fleet_end_stay',
        ],
        'galaxy' => ['galaxy_coordinates' => 'universe_id, `galaxy`, `system`, planet'],
        'missile_attacks' => ['missile_impact_time' => 'universe_id, impact_time'],
        'messages' => ['message_type_time' => 'universe_id, message_type, message_time'],
        'moons' => ['moon_coordinates' => 'universe_id, `galaxy`, `system`, planet'],
        'planets' => ['planet_coordinates' => 'universe_id, `galaxy`, `system`, planet, planet_type'],
        'statpoints' => ['stat_universe' => 'universe_id, stat_type, stat_code'],
        'users' => [
            'user_name' => 'universe_id, username',
            'user_online' => 'universe_id, onlinetime',
        ],
        'alliance' => ['alliance_universe' => 'universe_id'],
        'combat_reports' => ['report_universe' => 'universe_id, `time`'],
    ];

    public function id(): string
    {
        return '0004_lobby';
    }

    public function description(): string
    {
        return 'Lobby: accounts, universes, universe_id in every game table (the existing game becomes universe 1)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $this->createLobbyTables($connection, $prefix);
        foreach (self::UNIVERSE_TABLES as $table) {
            if (!$this->hasColumn($connection, $prefix . $table, 'universe_id')) {
                // Existing rows join universe 1; new rows must say their universe (no default).
                $connection->exec("ALTER TABLE `{$prefix}{$table}` ADD `universe_id` INT UNSIGNED NOT NULL DEFAULT 1 FIRST");
                $connection->exec("ALTER TABLE `{$prefix}{$table}` ALTER `universe_id` DROP DEFAULT");
            }
        }
        $this->createAccounts($connection, $prefix);
        $this->splitSettings($connection, $prefix);
        $this->createFirstUniverse($connection, $prefix);
        $this->rebuildIndexes($connection, $prefix);
        $this->rebuildTriggers($connection, $prefix);
        Config::forgetCache();
    }

    private function createLobbyTables(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}accounts` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `username` VARCHAR(64) NOT NULL,
                `password` VARCHAR(255) NOT NULL DEFAULT '',
                `email` VARCHAR(64) NOT NULL DEFAULT '',
                `verified_email` VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
                `lang` VARCHAR(8) NOT NULL DEFAULT 'en',
                `lobby_admin` TINYINT NOT NULL DEFAULT 0,
                `register_time` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_login` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_ip` VARCHAR(45) NOT NULL DEFAULT '',
                `banned` TINYINT NOT NULL DEFAULT 0,
                `banned_until` INT UNSIGNED NOT NULL DEFAULT 0,
                `ban_reason` VARCHAR(255) NOT NULL DEFAULT '',
                UNIQUE KEY `account_name` (`username`),
                UNIQUE KEY `account_verified_email` (`verified_email`),
                KEY `account_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}universes` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(64) NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `opens_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `registration_open` TINYINT NOT NULL DEFAULT 1,
                `archived_at` INT UNSIGNED NOT NULL DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }

    /** Each player of universe 1 gets an account with the same id, name, password and email. */
    private function createAccounts(PDO $connection, string $prefix): void
    {
        $users = "`{$prefix}users`";
        if (!$this->hasColumn($connection, $prefix . 'users', 'account_id')) {
            $connection->exec("ALTER TABLE {$users} ADD `account_id` BIGINT UNSIGNED DEFAULT NULL AFTER `universe_id`,
                ADD UNIQUE KEY `player_account` (`universe_id`, `account_id`)");
        }
        if (!$this->hasColumn($connection, $prefix . 'users', 'delete_at')) {
            // Players who leave a universe are deleted at this time (Game\PlayerCleanup).
            $connection->exec("ALTER TABLE {$users} ADD `delete_at` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `delete_account`");
            $connection->exec("UPDATE {$users} SET delete_at = UNIX_TIMESTAMP() + 604800 WHERE delete_account = 1");
        }
        if ($this->hasColumn($connection, $prefix . 'users', 'password')) {
            // Names are unique per account: a later duplicate gets its id appended.
            $connection->exec(
                "INSERT INTO `{$prefix}accounts` (id, username, password, email, verified_email, lang, lobby_admin, register_time, last_login, last_ip)
                 SELECT u.id,
                        IF(u.id = (SELECT MIN(d.id) FROM {$users} AS d WHERE d.username = u.username),
                           u.username, CONCAT(LEFT(u.username, 40), '-', u.id)),
                        u.password, u.email, u.verified_email, u.lang, u.authlevel >= 3,
                        u.register_time, u.onlinetime, LEFT(u.user_lastip, 45)
                 FROM {$users} AS u
                 WHERE u.account_id IS NULL AND NOT EXISTS (SELECT 1 FROM `{$prefix}accounts` AS a WHERE a.id = u.id)"
            );
            $connection->exec("UPDATE {$users} SET account_id = id WHERE account_id IS NULL");
            $drop = [];
            foreach (['password', 'email', 'verified_email'] as $column) {
                if ($this->hasColumn($connection, $prefix . 'users', $column)) {
                    $drop[] = "DROP `{$column}`";
                }
            }
            $connection->exec("ALTER TABLE {$users} " . implode(', ', $drop));
        }
        if ($this->hasColumn($connection, $prefix . 'auth_tokens', 'user_id')) {
            $connection->exec("ALTER TABLE `{$prefix}auth_tokens` CHANGE `user_id` `account_id` BIGINT UNSIGNED NOT NULL");
        }
    }

    /** Lobby settings keep universe_id 0, the others move to universe 1. */
    private function splitSettings(PDO $connection, string $prefix): void
    {
        $config = "`{$prefix}config`";
        if (!$this->hasColumn($connection, $prefix . 'config', 'universe_id')) {
            // Rebuilt through a copy: the old table may hold duplicate names (no key).
            $connection->exec("DROP TABLE IF EXISTS `{$prefix}config_lobby`");
            $connection->exec(
                "CREATE TABLE `{$prefix}config_lobby` (
                    `universe_id` INT UNSIGNED NOT NULL DEFAULT 0,
                    `config_name` VARCHAR(64) NOT NULL DEFAULT '',
                    `config_value` MEDIUMTEXT NOT NULL,
                    PRIMARY KEY (`universe_id`, `config_name`)
                ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
            $lobby = implode(', ', array_map([$connection, 'quote'], Config::LOBBY_SETTINGS));
            $connection->exec(
                "INSERT IGNORE INTO `{$prefix}config_lobby` (universe_id, config_name, config_value)
                 SELECT IF(config_name IN ({$lobby}), 0, 1), config_name, config_value FROM {$config}"
            );
            $connection->exec("RENAME TABLE {$config} TO `{$prefix}config_old`, `{$prefix}config_lobby` TO {$config}");
            $connection->exec("DROP TABLE `{$prefix}config_old`");
        }
        $insert = $connection->prepare("INSERT IGNORE INTO {$config} (universe_id, config_name, config_value) VALUES (1, ?, ?)");
        foreach (UniverseSettings::DEFAULTS as $name => $value) {
            $insert->execute([$name, $value]);
        }
        $connection->exec("INSERT IGNORE INTO {$config} (universe_id, config_name, config_value) VALUES (0, 'game_name', 'XNovia')");
    }

    private function createFirstUniverse(PDO $connection, string $prefix): void
    {
        if ($connection->query("SELECT 1 FROM `{$prefix}universes` WHERE id = 1")->fetchColumn() !== false) {
            return;
        }
        $name = $connection->query("SELECT config_value FROM `{$prefix}config` WHERE universe_id = 0 AND config_name = 'game_name'")->fetchColumn();
        $created = (int) $connection->query("SELECT COALESCE(MIN(NULLIF(register_time, 0)), UNIX_TIMESTAMP()) FROM `{$prefix}users`")->fetchColumn();
        $connection->prepare("INSERT INTO `{$prefix}universes` (id, name, created_at, registration_open) VALUES (1, ?, ?, 1)")
            ->execute([mb_substr(is_string($name) && $name !== '' ? $name : 'Universe 1', 0, 64), $created]);
    }

    private function rebuildIndexes(PDO $connection, string $prefix): void
    {
        $columns = $connection->prepare(
            'SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        foreach (self::INDEXES as $table => $indexes) {
            $clauses = [];
            foreach ($indexes as $name => $definition) {
                $columns->execute([$prefix . $table, $name]);
                $current = $columns->fetchColumn();
                $columns->closeCursor();
                $wanted = str_replace([' ', '`'], '', $definition);
                if ($current === $wanted) {
                    continue;
                }
                if (is_string($current)) {
                    $clauses[] = "DROP INDEX `{$name}`";
                }
                $clauses[] = "ADD INDEX `{$name}` ({$definition})";
            }
            if ($clauses !== []) {
                $connection->exec("ALTER TABLE `{$prefix}{$table}` " . implode(', ', $clauses));
            }
        }
    }

    /** The rows a new player gets from triggers belong to the player's universe. */
    private function rebuildTriggers(PDO $connection, string $prefix): void
    {
        $users = "`{$prefix}users`";
        $points = [];
        foreach (['tech', 'build', 'defs', 'fleet', 'total'] as $kind) {
            $points[] = "`{$kind}_points` = 0, `{$kind}_count` = 0, `{$kind}_rank` = 0, `{$kind}_old_rank` = 0";
        }
        $triggers = [
            'stats_add_record' => "AFTER INSERT ON {$users} FOR EACH ROW INSERT INTO `{$prefix}statpoints` SET
                `universe_id` = NEW.universe_id, `id_owner` = NEW.id, `id_ally` = 0, `stat_type` = 1, `stat_code` = 1, "
                . implode(', ', $points) . ', `stat_date` = UNIX_TIMESTAMP()',
            'tech_add_record' => "AFTER INSERT ON {$users} FOR EACH ROW INSERT INTO `{$prefix}users_tech` SET
                `universe_id` = NEW.universe_id, `uid` = NEW.id",
        ];
        foreach ($triggers as $name => $body) {
            $connection->exec("DROP TRIGGER IF EXISTS `{$prefix}{$name}`");
            $connection->exec("DROP TRIGGER IF EXISTS `{$name}`");
            $connection->exec("CREATE TRIGGER `{$prefix}{$name}` {$body}");
        }
    }

    private function hasColumn(PDO $connection, string $table, string $column): bool
    {
        $statement = $connection->prepare(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $statement->execute([$table, $column]);
        return $statement->fetchColumn() !== false;
    }
}
