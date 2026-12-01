<?php

require_once __DIR__ . '/query-indexes.php';
require_once __DIR__ . '/migrate-authentication.php';
require_once __DIR__ . '/migrate-english-schema.php';
require_once __DIR__ . '/migrate-points.php';

function installDefinitions(): array
{
    require __DIR__ . '/../includes/databaseinfos.php';

    return [
        'tables' => [
            'acs' => $QryTableAks,
            'announcements' => $QryTableAnnonce,
            'alliance' => $QryTableAlliance,
            'banned' => $QryTableBanned,
            'buddy' => $QryTableBuddy,
            'config' => $QryTableConfig,
            'declared' => $QryTabledeclared,
            'errors' => $QryTableErrors,
            'fleets' => $QryTableFleets,
            'galaxy' => $QryTableGalaxy,
            'iraks' => $QryTableIraks,
            'moons' => $QryTableLunas,
            'messages' => $QryTableMessages,
            'notes' => $QryTableNotes,
            'planets' => $QryTablePlanets,
            'combat_reports' => $QryTableRw,
            'statpoints' => $QryTableStatPoints,
            'users' => $QryTableUsers,
            'users_tech' => $QryTableUsersTech,
            'multi' => $QryTableMulti,
        ],
        'seed' => $QryInsertConfig,
        'triggers' => $QryTriggersUsers,
        'foreignKey' => $QryFKUsersTech,
    ];
}

function installSchema(PDO $connection, string $prefix, array $tables, string $seedConfig, array $triggers, string $foreignKey): void
{
    \Xmke\Xnova\Core\Config::forgetCache();
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
        throw new InvalidArgumentException('Invalid database table prefix.');
    }
    // Existing installations keep their data: legacy identifiers are renamed before tables are created.
    migrateEnglishSchema($connection, $prefix);

    // PDO executes static schema definitions. Only the validated prefix is substituted.
    foreach ($tables as $table => $definition) {
        $definition = preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $definition);
        $connection->exec(str_replace('{{table}}', $prefix . $table, $definition));
    }
    installQueryIndexes($connection, $prefix);
    installAuthenticationSchema($connection, $prefix);

    if ($connection->query("SELECT 1 FROM `{$prefix}config` LIMIT 1")->fetchColumn() === false) {
        $connection->exec(str_replace('{{table}}', $prefix . 'config', $seedConfig));
    }

    $existing = $connection->prepare(
        'SELECT TRIGGER_NAME FROM information_schema.TRIGGERS
         WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = ?'
    );
    $existing->execute([$prefix . 'users']);
    $triggerNames = $existing->fetchAll(PDO::FETCH_COLUMN);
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
    $constraint->execute([$prefix . 'users_tech', $prefix . 'users_tech_ibfk_1']);
    if ($constraint->fetchColumn() === false) {
        $connection->exec(str_replace('{{table}}', $prefix, $foreignKey));
    }
    installPointsSchema($connection, $prefix);
}

function unicodeMigrationPlan(PDO $connection, string $prefix): array
{
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
        throw new InvalidArgumentException('Invalid database table prefix.');
    }

    $collation = 'utf8mb4_unicode_ci';
    $lookup = $connection->prepare(
        "SELECT t.TABLE_COLLATION AS table_collation,
                EXISTS (SELECT 1 FROM information_schema.COLUMNS AS c
                        WHERE c.TABLE_SCHEMA = t.TABLE_SCHEMA AND c.TABLE_NAME = t.TABLE_NAME
                          AND c.COLLATION_NAME IS NOT NULL AND c.COLLATION_NAME <> ?) AS columns_need_conversion
         FROM information_schema.TABLES AS t
         WHERE t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = ? AND t.TABLE_TYPE = 'BASE TABLE'"
    );

    $plan = [];
    foreach (array_keys(installDefinitions()['tables']) as $name) {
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

function applyUnicodeMigration(PDO $connection, array $plan): void
{
    foreach ($plan as $statement) {
        $connection->exec($statement);
    }
}
