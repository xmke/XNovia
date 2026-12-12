<?php

namespace Xmke\Xnova\Common;

use Xmke\Xnova\Core\Database;

final class FleetDeparture
{
    public static function launch(
        int $owner, array $origin, array $ships, array $destination, int $mission,
        array $times, array $cargo, int $fuel, int $targetOwner = 0, ?callable $onLaunched = null
    ): bool {
        global $resource, $reslist;
        [$metal, $crystal, $deuterium] = $cargo;
        $debits = ['metal' => $metal, 'crystal' => $crystal, 'deuterium' => $deuterium + $fuel];
        if ($ships === [] || $fuel < 0 || min($cargo) < 0 || !is_int($debits['deuterium'])) {
            return false;
        }
        $manifest = '';
        $amount = 0;
        foreach ($ships as $ship => $count) {
            $count = filter_var($count, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($count === false || !in_array($ship, $reslist['fleet'], true)
                || !isset($resource[$ship]) || $count > PHP_INT_MAX - $amount) {
                return false;
            }
            $debits[$resource[$ship]] = $count;
            $manifest .= $ship . ',' . $count . ';';
            $amount += $count;
        }

        $assignments = [];
        $minimums = [];
        foreach ($debits as $field => $count) {
            $assignments[] = "`{$field}` = `{$field}` - ?";
            $minimums[] = "`{$field}` >= ?";
        }
        $values = array_values($debits);
        // Cargo and fuel from the planet, ships from planets_ships: one statement.
        $debitSql = 'UPDATE ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN_SHIPS . ' SET ' . implode(', ', $assignments)
            . ' WHERE p.universe_id = {{universe}} AND p.id = ? AND id_owner = ? AND destroyed = 0 AND ' . implode(' AND ', $minimums);

        try {
            return self::insert($owner, $origin, $destination, $mission, $times, $cargo, $targetOwner, $amount, $manifest, $debitSql, $values, $onLaunched);
        } catch (\UnexpectedValueException $refused) {
            if ($refused->getCode() !== self::REFUSED) {
                throw $refused;
            }
            return false;
        }
    }

    /** Code of the exception that rolls a departure back when $onLaunched refuses it. */
    private const int REFUSED = 409;

    private static function insert(
        int $owner, array $origin, array $destination, int $mission, array $times, array $cargo, int $targetOwner,
        int $amount, string $manifest, string $debitSql, array $values, ?callable $onLaunched
    ): bool {
        return Database::transaction(static function () use (
            $owner, $origin, $destination, $mission, $times, $cargo, $targetOwner, $amount, $manifest, $debitSql, $values, $onLaunched
        ): bool {
            $player = Database::fetch(
                'SELECT u.vacation_mode, t.computer_tech, t.expedition_tech
                 FROM {{table}}users AS u LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id
                 WHERE u.universe_id = {{universe}} AND u.id = ? FOR UPDATE',
                '', [$owner]
            );
            if ($player === null || (int) $player['vacation_mode'] !== 0) {
                return false;
            }
            $usage = Database::fetch(
                'SELECT COUNT(*) AS slots, COALESCE(SUM(fleet_mission = 15), 0) AS expeditions
                 FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = ?',
                'fleets', [$owner]
            );
            $expeditionLevel = (int) $player['expedition_tech'];
            if ($usage['slots'] >= 1 + (int) $player['computer_tech']
                || ($mission === 15 && ($expeditionLevel < 1 || $usage['expeditions'] >= 1 + intdiv($expeditionLevel, 3)))) {
                return false;
            }
            // Rows changed in both tables are counted: none means a missing ship or resource.
            if (Database::query($debitSql, '', [...$values, $origin['id'], $owner, ...$values])->rowCount() === 0) {
                return false;
            }
            Database::query(
                'INSERT INTO {{table}} (universe_id, fleet_owner, fleet_mission, fleet_amount, fleet_array,
                 fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_start_type,
                 fleet_end_galaxy, fleet_end_system, fleet_end_planet, fleet_end_type,
                 fleet_start_time, fleet_end_time, fleet_end_stay, start_time,
                 fleet_resource_metal, fleet_resource_crystal, fleet_resource_deuterium, fleet_target_owner)
                 VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'fleets', [$owner, $mission, $amount, $manifest,
                    $origin['galaxy'], $origin['system'], $origin['planet'], $origin['planet_type'],
                    ...$destination, ...$times, ...$cargo, $targetOwner]
            );
            // Extra debits or records of the same departure (insurance premium, commander):
            // when one is refused, the whole departure is rolled back.
            if ($onLaunched !== null && !$onLaunched(Database::lastInsertId())) {
                throw new \UnexpectedValueException('Fleet departure refused.', self::REFUSED);
            }
            return true;
        });
    }
}
