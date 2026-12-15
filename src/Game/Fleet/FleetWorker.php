<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\DueEvents;
use Xmke\Xnova\Game\Missile\MissileImpacts;
use Xmke\Xnova\Game\Planet\ResourceWorker;

/**
 * Background worker of the fleets (install/fleet-worker.php runs it in a loop): the pages only
 * send, recall and order fleets; this worker runs every mission when its time comes (arrival,
 * end of a hold or of an expedition, return), and the interplanetary missiles at their impact.
 *
 * Concurrency:
 *  - one fleet (or missile) per transaction, its row locked (SELECT ... FOR UPDATE) and its due
 *    time checked again under the lock (MissionDispatcher): a recall by the player at the same
 *    moment either comes first (the fleet turns back) or finds the mission already done;
 *  - the target planet of a combat is locked for the battle (planet, ships, defenses), so the
 *    queue worker delivers its units before or after the battle, never in the middle;
 *  - resources and units move by difference (loot, deliveries, returns, debris), so the
 *    resource worker and the pages writing the same rows are never overwritten;
 *  - before the missions run, the planets they reach (targets of the arriving fleets, origins of
 *    the returning ones) get their resources brought up to now with the resource worker's own
 *    statements: the loot and the reports see the resources of the moment;
 *  - a deadlock or a lock wait timeout rolls the fleet's transaction back and runs it again.
 */
final class FleetWorker
{
    /** Rounds of due events per tick and universe (DueEvents::LIMIT each): the rest at the next tick. */
    private const int ROUNDS = 20;

    /** @var array{fleets: int, missiles: int} events processed by the last tick */
    public array $stats = ['fleets' => 0, 'missiles' => 0];

    /** @var array<string, array<string|int, mixed>> */
    private array $languages = [];

    public function __construct(private readonly ResourceWorker $resources = new ResourceWorker())
    {
    }

    /** @param list<int> $universes */
    public function tick(array $universes, float $now): void
    {
        $this->stats = ['fleets' => 0, 'missiles' => 0];
        foreach ($universes as $universe) {
            Universe::within($universe, function () use ($universe, $now): void {
                global $game_config, $lang;
                $game_config = ResourceWorker::settings($universe, (int) $now);
                // Reports and messages in the server language (they go to several players).
                $code = Language::server();
                $lang = $this->languages[$code] ??= Language::strings($code, ['system', 'tech']);
                $this->process($game_config, (int) $now);
            });
        }
    }

    /** @param list<int> $universes */
    public function nextDeadline(array $universes): ?int
    {
        $next = null;
        foreach ($universes as $id) {
            $at = Universe::within($id, static fn () => DueEvents::nextDeadline());
            if ($at !== null && ($next === null || $at < $next)) {
                $next = $at;
            }
        }
        return $next;
    }

    /** Runs the fleets and missiles due at $now in the current universe. */
    public function process(array $config, int $now): void
    {
        for ($round = 0; $round < self::ROUNDS; $round++) {
            $due = BackgroundWorker::retry(static fn (): array => DueEvents::find($now));
            if ($due['fleets'] === [] && $due['missiles'] === []) {
                return;
            }
            $this->refreshPlanets($due['fleets'], $config);
            foreach ($due['fleets'] as $id) {
                BackgroundWorker::retry(static fn () => FleetProcessor::processDue([$id], $now));
                $this->stats['fleets']++;
            }
            foreach ($due['missiles'] as $id) {
                BackgroundWorker::retry(static fn () => MissileImpacts::process([$id], $now));
                $this->stats['missiles']++;
            }
            if (count($due['fleets']) < DueEvents::LIMIT && count($due['missiles']) < DueEvents::LIMIT) {
                return;
            }
        }
    }

    /**
     * Resources of the planets the due fleets reach, brought up to now: the target of an outbound
     * fleet, the origin of a returning one.
     * @param list<int> $fleetIds
     */
    private function refreshPlanets(array $fleetIds, array $config): void
    {
        if ($fleetIds === []) {
            return;
        }
        $planets = BackgroundWorker::retry(static fn (): array => Database::fetchAll(
            'SELECT DISTINCT p.id FROM {{table}}fleets AS f
             JOIN {{table}}planets AS p ON p.universe_id = f.universe_id AND p.planet_type = 1 AND (
                (f.fleet_mess = 0 AND p.galaxy = f.fleet_end_galaxy AND p.system = f.fleet_end_system AND p.planet = f.fleet_end_planet)
                OR (f.fleet_mess <> 0 AND p.galaxy = f.fleet_start_galaxy AND p.system = f.fleet_start_system AND p.planet = f.fleet_start_planet))
             WHERE f.universe_id = {{universe}} AND f.fleet_id IN (' . Database::placeholders(count($fleetIds)) . ')',
            '', $fleetIds
        ));
        $this->resources->refreshPlanets(array_map(static fn (array $row): int => (int) $row['id'], $planets), $config, ResourceWorker::databaseTime());
    }
}
