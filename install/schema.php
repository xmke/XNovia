<?php

function installSchema(PDO $connection, string $prefix, array $tables, string $seedConfig, array $triggers, string $foreignKey): void
{
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
        throw new InvalidArgumentException('Invalid database table prefix.');
    }

    // PDO executes static schema definitions. Only the validated prefix is substituted.
    foreach ($tables as $table => $definition) {
        $definition = preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $definition);
        $connection->exec(str_replace('{{table}}', $prefix . $table, $definition));
    }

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
}
