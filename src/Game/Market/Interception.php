<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Market;

use Xmke\Xnova\Common\FleetDeparture;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Combat\BattleEngine;
use Xmke\Xnova\Game\Combat\CombatReport;
use Xmke\Xnova\Game\Combat\CombatTechnology;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\FleetInsurance;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Score\ScoreChange;
use Xmke\Xnova\View\Html;

/**
 * Interception of the market convoys: a fleet lies in wait at the convoy's destination and
 * falls on it when it arrives, before it unloads. The fleet must reach the destination before
 * the convoy; it then waits (fleet_mess 2) and fights the convoy at its arrival
 * (Convoys::deliver). The cargo of the convoy's destroyed cargos spills into space: the
 * interceptor takes what its holds can carry, the rest is lost; the surviving cargos deliver
 * their share. The interceptor then flies home with its loot.
 */
final class Interception
{
    public const int MISSION = 11;

    /**
     * Send a fleet of the current planet against a convoy in flight. '' or an error code:
     * convoy, own, ships, speed, late, launch.
     * @param array<string, mixed> $user users row with the research (Player::withTechnology)
     * @param array<string, mixed> $planet planets row of the departure
     * @param array<int|string, mixed> $ships ship id => count
     */
    public static function send(array $user, array $planet, int $convoyFleetId, array $ships, int $speed, int $now): string
    {
        $convoy = Database::fetch(
            "SELECT c.arrival_at, c.recipient_id, c.sender_id, f.fleet_end_galaxy, f.fleet_end_system, f.fleet_end_planet, f.fleet_end_type
             FROM {{table}}market_convoys AS c JOIN {{table}}fleets AS f ON f.fleet_id = c.fleet_id AND f.universe_id = c.universe_id
             WHERE c.universe_id = {{universe}} AND c.fleet_id = ? AND c.status = 'transit'",
            '', [$convoyFleetId]
        );
        if ($convoy === null) {
            return 'convoy';
        }
        $userId = (int) $user['id'];
        if (in_array($userId, [(int) $convoy['sender_id'], (int) $convoy['recipient_id']], true)) {
            return 'own';
        }
        $fleet = [];
        foreach ($ships as $ship => $count) {
            $ship = (int) $ship;
            $count = (int) filter_var($count, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
            if ($count <= 0) {
                continue;
            }
            $column = GameData::column($ship);
            if (!GameData::isOfType($ship, Element::TYPE_SHIP) || $column === null || Navigation::shipSpeed($ship, $user) <= 0
                || $count > (int) ($planet[$column] ?? 0)) {
                return 'ships';
            }
            $fleet[$ship] = $count;
        }
        if ($fleet === []) {
            return 'ships';
        }
        if ($speed < 1 || $speed > 10) {
            return 'speed';
        }
        $distance = Navigation::distance((int) $planet['galaxy'], (int) $convoy['fleet_end_galaxy'], (int) $planet['system'], (int) $convoy['fleet_end_system'], (int) $planet['planet'], (int) $convoy['fleet_end_planet']);
        $factor = Navigation::speedFactor();
        $duration = Navigation::duration($speed, min(Navigation::fleetSpeeds($fleet, $user)), $distance, $factor);
        $fuel = Navigation::consumption($fleet, $speed, $distance, $user);
        $meeting = (int) $convoy['arrival_at'];
        if ($now + $duration >= $meeting) {
            return 'late';
        }
        $launched = FleetDeparture::launch(
            $userId, $planet, $fleet,
            [(int) $convoy['fleet_end_galaxy'], (int) $convoy['fleet_end_system'], (int) $convoy['fleet_end_planet'], (int) $convoy['fleet_end_type']],
            self::MISSION, [$now + $duration, $meeting + $duration, $meeting, $now], [0, 0, 0], $fuel, (int) $convoy['recipient_id'],
            static fn (int $fleetId): bool => Database::query(
                'UPDATE {{table}} SET fleet_target_fleet = ? WHERE universe_id = {{universe}} AND fleet_id = ?',
                'fleets', [$convoyFleetId, $fleetId]
            )->rowCount() === 1
        );
        return $launched ? '' : 'launch';
    }

    /**
     * Arrival time of the fleet sent at $speed (for the form).
     * @param array<int, int> $fleet
     */
    public static function travelTime(array $user, array $planet, array $target, array $fleet, int $speed): int
    {
        $distance = Navigation::distance((int) $planet['galaxy'], (int) $target['galaxy'], (int) $planet['system'], (int) $target['system'], (int) $planet['planet'], (int) $target['planet']);
        return Navigation::duration($speed, min(Navigation::fleetSpeeds($fleet, $user)), $distance, Navigation::speedFactor());
    }

    /**
     * The convoy arrives: every fleet waiting for it fights it in turn, earliest first.
     * @param array<string, mixed> $convoyFleet fleets row of the convoy (locked)
     * @return array<string, mixed> the convoy after the interceptions
     */
    public static function resolve(array $convoyFleet, string $resource): array
    {
        global $pricelist;
        $time = (int) $convoyFleet['fleet_start_time'];
        $interceptors = Database::fetchAll(
            'SELECT fleet_id, fleet_owner, fleet_target_owner, fleet_array, fleet_resource_metal, fleet_resource_crystal,
                 fleet_resource_deuterium, fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_end_galaxy,
                 fleet_end_system, fleet_end_planet
                 FROM {{table}} WHERE universe_id = {{universe}} AND fleet_mission = ? AND fleet_target_fleet = ?
             AND fleet_mess IN (0, 2) AND fleet_start_time <= ? ORDER BY fleet_start_time, fleet_id FOR UPDATE',
            'fleets', [self::MISSION, (int) $convoyFleet['fleet_id'], $time]
        );
        $column = 'fleet_resource_' . $resource;
        foreach ($interceptors as $fleet) {
            $cargos = (int) $convoyFleet['fleet_amount'];
            if ($cargos <= 0) {
                break;
            }
            $ownerId = (int) $fleet['fleet_owner'];
            $owner = \Xmke\Xnova\Game\Player::combatProfile($ownerId) ?? [];
            $attackerUnits = FleetArray::decode($fleet['fleet_array'], GameData::elementsOfType(Element::TYPE_SHIP));
            $technology = CombatTechnology::fromPlayer($owner, $owner)
                ->withAttackBonus(FleetCommanders::bonus(FleetCommanders::forFleet((int) $fleet['fleet_id']))['attack']);
            $result = (new BattleEngine(0.0, 0.0))->fight($attackerUnits, $technology, [Convoys::SHIP => $cargos], new CombatTechnology());

            $survivors = array_filter($result->attackerSurvivors);
            $left = (int) ($result->defenderSurvivors[Convoys::SHIP] ?? 0);
            $cargo = (int) floor((float) $convoyFleet[$column]);
            $spilled = intdiv($cargo * ($cargos - $left), $cargos);
            $capacity = 0;
            foreach ($survivors as $ship => $count) {
                $capacity += (int) ($pricelist[$ship]['capacity'] ?? 0) * $count;
            }
            $capacity -= (int) ($fleet['fleet_resource_metal'] + $fleet['fleet_resource_crystal'] + $fleet['fleet_resource_deuterium']);
            $loot = $survivors === [] ? 0 : max(0, min($capacity, $spilled));

            (new ScoreChange())->losses($attackerUnits, $result->attackerSurvivors)->apply($ownerId);
            FleetInsurance::claim($fleet, $attackerUnits, $result->attackerSurvivors, $time);
            FleetCommanders::afterCombat($fleet, $result->attackerSurvivors, $result->outcome->value, (float) $result->defenderLosses, 0, $time);
            if ($survivors === []) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ?', 'fleets', [(int) $fleet['fleet_id']]);
            } else {
                Database::query(
                    'UPDATE {{table}} SET fleet_array = ?, fleet_amount = ?, fleet_mess = 1, ' . Database::identifier($column) . ' = ' . Database::identifier($column) . ' + ?
                     WHERE universe_id = {{universe}} AND fleet_id = ?',
                    'fleets', [FleetArray::encode($survivors), array_sum($survivors), $loot, (int) $fleet['fleet_id']]
                );
            }
            $convoyFleet['fleet_amount'] = $left;
            $convoyFleet['fleet_array'] = $left > 0 ? Convoys::SHIP . ',' . $left . ';' : '';
            $convoyFleet[$column] = $cargo - $spilled;
            Database::query(
                'UPDATE {{table}} SET fleet_array = ?, fleet_amount = ?, ' . Database::identifier($column) . ' = ? WHERE universe_id = {{universe}} AND fleet_id = ?',
                'fleets', [$convoyFleet['fleet_array'], $left, $convoyFleet[$column], (int) $convoyFleet['fleet_id']]
            );
            self::report($fleet, $owner, $result, $loot, $spilled, $resource, $time);
        }
        return $convoyFleet;
    }

    /** Combat report of an interception, and its summary to the interceptor. */
    private static function report(array $fleet, array $owner, \Xmke\Xnova\Game\Combat\BattleResult $result, int $loot, int $spilled, string $resource, int $time): void
    {
        global $lang;
        Language::load('market');
        $place = "{$fleet['fleet_end_galaxy']}:{$fleet['fleet_end_system']}:{$fleet['fleet_end_planet']}";
        $attacker = Language::format($lang['sys_attack_attacker_pos'] ?? '{name} ({galaxy}:{system}:{planet})', [
            'name' => Html::escape((string) ($owner['username'] ?? '')),
            'galaxy' => $fleet['fleet_start_galaxy'],
            'system' => $fleet['fleet_start_system'],
            'planet' => $fleet['fleet_start_planet'],
        ]);
        $defender = Language::format($lang['sys_attack_defender_pos'] ?? '{name} ({galaxy}:{system}:{planet})', [
            'name' => $lang['mkt_company'],
            'galaxy' => $fleet['fleet_end_galaxy'],
            'system' => $fleet['fleet_end_system'],
            'planet' => $fleet['fleet_end_planet'],
        ]);
        $outcome = Language::format($lang['mkt_intercept_result'], [
            'spilled' => Format::number($spilled),
            'recovered' => Format::number($loot),
            'resource' => $lang[ucfirst($resource)] ?? $resource,
        ]);
        $report = \Xmke\Xnova\View\Template::render('interception_report', [
            'title' => Language::format($lang['mkt_intercept_title'], ['coordinates' => $place, 'date' => date('r', $time)]),
            'rounds' => (new CombatReport($result, $attacker, $defender))->rounds(), 'result' => $outcome,
        ]);
        $rid = md5($report . $fleet['fleet_id']);
        Database::query(
            'INSERT INTO {{table}} SET universe_id = {{universe}}, `time` = ?, id_owner1 = ?, id_owner2 = ?, rid = ?, attacker_destroyed = ?, report = ?',
            'combat_reports', [$time, (int) $fleet['fleet_owner'], (int) $fleet['fleet_target_owner'], $rid, (int) $result->lostContact(), addslashes($report)]
        );
        $summary = \Xmke\Xnova\View\Template::render('interception_summary', ['rid' => $rid, 'title' => Language::format($lang['mkt_intercept_title'], [
            'coordinates' => $place,
            'date' => date('d/m H:i:s', $time),
        ]), 'result' => $outcome]);
        Mailbox::send((int) $fleet['fleet_owner'], 0, $time, 3, $lang['mkt_company'], $lang['mkt_intercept_subject'], $summary);
    }
}
