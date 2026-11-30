<?php

function installQueryIndexes(PDO $connection, string $prefix): int
{
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
        throw new InvalidArgumentException('Invalid database table prefix.');
    }

    $indexes = [
        'fleets' => [
            'fleet_owner_mission' => 'fleet_owner, fleet_mission',
            'fleet_target_owner' => 'fleet_target_owner',
            'fleet_origin' => 'fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_start_type',
            'fleet_destination' => 'fleet_end_galaxy, fleet_end_system, fleet_end_planet, fleet_end_type',
        ],
        'iraks' => ['missile_owner_time' => 'owner, impact_time'],
        'messages' => ['message_owner_type' => 'message_owner, message_type'],
        'notes' => ['note_owner' => 'owner'],
        'planets' => [
            'planet_coordinates' => '`galaxy`, `system`, planet, planet_type',
            'planet_owner' => 'id_owner',
        ],
        'statpoints' => [
            'stat_owner_type_code' => 'id_owner, stat_type, stat_code',
            'stat_type_alliance' => 'stat_type, id_ally',
        ],
        'users' => ['user_alliance' => 'ally_id'],
    ];
    $lookup = $connection->prepare(
        'SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $added = 0;
    foreach ($indexes as $table => $definitions) {
        $table = $prefix . $table;
        $lookup->execute([$table]);
        $existing = $lookup->fetchAll(PDO::FETCH_COLUMN);
        $clauses = [];
        foreach ($definitions as $name => $columns) {
            if (!in_array($name, $existing, true)) {
                $clauses[] = "ADD INDEX `{$name}` ({$columns})";
            }
        }
        if ($clauses !== []) {
            $connection->exec("ALTER TABLE `{$table}` " . implode(', ', $clauses));
            $added += count($clauses);
        }
    }
    return $added;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/../db/mysql.php';
    try {
        $config = require __DIR__ . '/../config.php';
        $database = $config['global']['database'];
        $options = $database['options'];
        $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
        echo installQueryIndexes($connection, $database['table_prefix']), " indexes added.", PHP_EOL;
    } catch (Throwable $exception) {
        fwrite(STDERR, "Could not install database indexes.\n");
        exit(1);
    }
}
