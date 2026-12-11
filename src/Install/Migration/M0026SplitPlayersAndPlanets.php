<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Install\Schema;

/**
 * Narrower users and planets rows: the officers (rpg_*), the account settings and the unread
 * message counters (mnl_*) of a player move to users_rpg, users_settings and users_mnl; the
 * ships and defenses of a planet move to planets_ships and planets_defense. One row per player
 * or planet, keyed by its id, created by a trigger and deleted with it by a foreign key.
 *
 * The pages that read a whole users or planets row (resources, queues, rankings...) no longer
 * carry the 25 unit and 35 player columns, and the frequent writes of one side (resources,
 * queues, online time) touch shorter rows.
 *
 * Each step checks the schema first: the data is copied before the columns are dropped, so
 * running the migration again after a failure finishes it.
 */
final class M0026SplitPlayersAndPlanets implements Migration
{
    /** New table => [parent table, key column, moved columns]. */
    private const array SPLITS = [
        'users_rpg' => ['users', 'player_id', Player::RPG],
        'users_settings' => ['users', 'player_id', Player::SETTINGS],
        'users_mnl' => ['users', 'player_id', Player::MNL],
        'planets_ships' => ['planets', 'planet_id', PlanetUnits::SHIPS],
        'planets_defense' => ['planets', 'planet_id', PlanetUnits::DEFENSES],
    ];

    public function id(): string
    {
        return '0026_split_players_and_planets';
    }

    public function description(): string
    {
        return 'Officers, settings and message counters out of users; ships and defenses out of planets';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $definitions = Schema::definitions();
        $drops = [];
        foreach (self::SPLITS as $table => [$parent, $key, $columns]) {
            $connection->exec(str_replace(
                '{{table}}', $prefix . $table,
                preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $definitions['tables'][$table])
            ));
            $present = array_values(array_intersect($columns, $this->columns($connection, $prefix . $parent)));
            $list = implode(', ', array_map(static fn (string $column): string => "`{$column}`", $present));
            // Rows already copied by an interrupted run hold the same values: they are kept.
            $connection->exec(
                "INSERT IGNORE INTO `{$prefix}{$table}` (`{$key}`" . ($list !== '' ? ", {$list}" : '') . ')
                 SELECT `id`' . ($list !== '' ? ", {$list}" : '') . " FROM `{$prefix}{$parent}`"
            );
            foreach ($present as $column) {
                $drops[$parent][] = "DROP `{$column}`";
            }
        }

        $constraint = $connection->prepare(
            "SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        );
        foreach (self::SPLITS as $table => $split) {
            [$name, $definition] = $definitions['foreignKeys'][$table];
            $constraint->execute([$prefix . $table, str_replace('{{table}}', $prefix, $name)]);
            if ($constraint->fetchColumn() === false) {
                $connection->exec(str_replace('{{table}}', $prefix, $definition));
            }
            $constraint->closeCursor();
        }

        foreach ($definitions['triggers'] as $trigger) {
            preg_match('/^CREATE TRIGGER `([a-z_]+)`/', $trigger, $matches);
            if (!in_array($matches[1], ['player_rows_add', 'planet_units_add'], true)) {
                continue;
            }
            $name = $prefix . $matches[1];
            $connection->exec("DROP TRIGGER IF EXISTS `{$name}`");
            $connection->exec(str_replace(
                ["TRIGGER `{$matches[1]}`", '{{table}}'], ["TRIGGER `{$name}`", $prefix], $trigger
            ));
        }

        foreach ($drops as $parent => $clauses) {
            $connection->exec("ALTER TABLE `{$prefix}{$parent}` " . implode(', ', $clauses));
        }
    }

    /** @return list<string> */
    private function columns(PDO $connection, string $table): array
    {
        $statement = $connection->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $statement->execute([$table]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }
}
