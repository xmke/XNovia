<?php

// Installer code moved from install/: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Install;

use PDO;
use InvalidArgumentException;

use Xmke\Xnova\Install\EnglishSchema;
use Xmke\Xnova\Install\QueryIndexes;
use Xmke\Xnova\Install\AuthenticationSchema;
use Xmke\Xnova\Install\PointsSchema;

/**
 * Database schema of a new installation and its upgrades.
 */
final class Schema
{
    public static function definitions(): array
    {
        require dirname(__DIR__, 2) . '/includes/databaseinfos.php';

        return [
            'tables' => [
                'fleet_groups' => $QryTableFleetGroups,
                'announcements' => $QryTableAnnonce,
                'alliance' => $QryTableAlliance,
                'banned' => $QryTableBanned,
                'buddy' => $QryTableBuddy,
                'config' => $QryTableConfig,
                'declared' => $QryTabledeclared,
                'errors' => $QryTableErrors,
                'fleets' => $QryTableFleets,
                'galaxy' => $QryTableGalaxy,
                'missile_attacks' => $QryTableMissileAttacks,
                'moons' => $QryTableLunas,
                'messages' => $QryTableMessages,
                'notes' => $QryTableNotes,
                'planets' => $QryTablePlanets,
                'combat_reports' => $QryTableRw,
                'statpoints' => $QryTableStatPoints,
                'users' => $QryTableUsers,
                'users_tech' => $QryTableUsersTech,
                'users_rpg' => $QryTableUsersRpg,
                'users_settings' => $QryTableUsersSettings,
                'users_mnl' => $QryTableUsersMnl,
                'planets_ships' => $QryTablePlanetsShips,
                'planets_defense' => $QryTablePlanetsDefense,
                'multi' => $QryTableMulti,
            ],
            'seed' => $QryInsertConfig,
            'triggers' => $QryTriggersUsers,
            'foreignKeys' => $QryForeignKeys,
        ];
    }

    public static function install(PDO $connection, string $prefix, array $tables, string $seedConfig, array $triggers, array $foreignKeys): void
    {
        \Xmke\Xnova\Core\Config::forgetCache();
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }
        // Existing installations keep their data: legacy identifiers are renamed before tables are created.
        EnglishSchema::migrate($connection, $prefix);
        TableRenames::apply($connection, $prefix);

        // PDO executes static schema definitions. Only the validated prefix is substituted.
        foreach ($tables as $table => $definition) {
            $definition = preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $definition);
            $connection->exec(str_replace('{{table}}', $prefix . $table, $definition));
        }
        QueryIndexes::install($connection, $prefix);
        AuthenticationSchema::install($connection, $prefix);

        if ($connection->query("SELECT 1 FROM `{$prefix}config` LIMIT 1")->fetchColumn() === false) {
            $connection->exec(str_replace('{{table}}', $prefix . 'config', $seedConfig));
        }

        $triggerNames = $connection
            ->query('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()')
            ->fetchAll(PDO::FETCH_COLUMN);
        foreach ($triggers as $definition) {
            preg_match('/^CREATE TRIGGER `([a-z_]+)`/', $definition, $matches);
            $name = $matches[1];
            $prefixedName = $prefix . $name;
            if (in_array($name, $triggerNames, true) || in_array($prefixedName, $triggerNames, true)) {
                continue;
            }
            $definition = str_replace("TRIGGER `{$name}`", "TRIGGER `{$prefixedName}`", $definition);
            $connection->exec(str_replace('{{table}}', $prefix, $definition));
        }

        $constraint = $connection->prepare(
            "SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        );
        foreach ($foreignKeys as $table => [$name, $definition]) {
            $constraint->execute([$prefix . $table, str_replace('{{table}}', $prefix, $name)]);
            if ($constraint->fetchColumn() === false) {
                $connection->exec(str_replace('{{table}}', $prefix, $definition));
            }
            $constraint->closeCursor();
        }
        PointsSchema::install($connection, $prefix);
        BannedSchema::install($connection, $prefix);
    }

    public static function unicodeMigrationPlan(PDO $connection, string $prefix): array
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }

        $collation = 'utf8mb4_unicode_ci';
        $lookup = $connection->prepare(
            "SELECT t.TABLE_COLLATION AS table_collation,
                    EXISTS (SELECT 1 FROM information_schema.COLUMNS AS c
                            WHERE c.TABLE_SCHEMA = t.TABLE_SCHEMA AND c.TABLE_NAME = t.TABLE_NAME
                              AND c.COLLATION_NAME IS NOT NULL AND c.COLLATION_NAME <> ?
                              -- ASCII columns (verified_email) are ASCII on purpose
                              AND c.CHARACTER_SET_NAME <> 'ascii') AS columns_need_conversion
             FROM information_schema.TABLES AS t
             WHERE t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = ? AND t.TABLE_TYPE = 'BASE TABLE'"
        );

        $plan = [];
        foreach (array_keys(Schema::definitions()['tables']) as $name) {
            $table = $prefix . $name;
            $lookup->execute([$collation, $table]);
            $row = $lookup->fetch(PDO::FETCH_ASSOC);
            $lookup->closeCursor();
            if ($row === false) {
                continue;
            }
            if ((int) $row['columns_need_conversion'] === 1) {
                $plan[$table] = "ALTER TABLE `{$table}` CONVERT TO CHARACTER SET utf8mb4 COLLATE {$collation}";
            } elseif ($row['table_collation'] !== $collation) {
                $plan[$table] = "ALTER TABLE `{$table}` DEFAULT CHARACTER SET utf8mb4 COLLATE {$collation}";
            }
        }
        return $plan;
    }

    public static function applyUnicodeMigration(PDO $connection, array $plan): void
    {
        foreach ($plan as $statement) {
            $connection->exec($statement);
        }
    }
}
