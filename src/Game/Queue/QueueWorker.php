<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Queue;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Planet\ResourceWorker;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Shipyard;

/**
 * Background worker of the queues (install/queue-worker.php runs it in a loop): the pages only
 * change the queues (add, remove, cancel, order); this worker makes them progress.
 *
 * Each tick, for each universe:
 *  - buildings: the entries whose end time has passed are completed (construction: level + 1,
 *    demolition: level - 1, fields, points, mining experience), and a waiting entry is paid
 *    and started, or dropped with a message to the player when it cannot be paid;
 *  - research: the research whose end time has passed is completed;
 *  - shipyard: ships, defenses and missiles are delivered as soon as each unit is ready.
 *
 * Concurrency:
 *  - one planet per transaction, its row locked (SELECT ... FOR UPDATE) while it is processed:
 *    a player's action on the same queue waits for it (milliseconds), then finds the new state;
 *  - every write is guarded on the queue state read (completion, start, delivery): a step
 *    whose queue changed meanwhile is not applied, the next tick reads it again;
 *  - levels, fields, units, resources, experience and points move by difference, so a fleet
 *    landing, a debit or the resource worker writing the same row at the same moment is never
 *    overwritten;
 *  - before a construction is paid, the resources of the planet are brought up to date with
 *    the resource worker's own statements (credits are idempotent: either worker may run them);
 *  - deadlocks and lock wait timeouts roll the planet's transaction back and run it again.
 */
final class QueueWorker
{
    /** Planets of each kind processed per tick and universe: the rest at the next tick. */
    public const int BATCH = 500;

    /** @var array{buildings: int, research: int, shipyards: int} steps applied by the last tick */
    public array $stats = ['buildings' => 0, 'research' => 0, 'shipyards' => 0];

    /** @var array<string, array<string|int, mixed>> language code => catalogs of the messages */
    private array $languages = [];

    /** @var array<int, float> universe => last cleanup of the research flags */
    private array $lastCleanup = [];

    public function __construct(private readonly ResourceWorker $resources = new ResourceWorker())
    {
    }

    /** @param list<int> $universes */
    public function tick(array $universes, float $now): void
    {
        $this->stats = ['buildings' => 0, 'research' => 0, 'shipyards' => 0];
        foreach ($universes as $universe) {
            Universe::within($universe, function () use ($universe, $now): void {
                global $game_config;
                // Speeds and running events, as the pages see them (build times, costs).
                $game_config = ResourceWorker::settings($universe, (int) $now);
                $this->buildings($game_config, (int) $now);
                $this->research((int) $now);
                $this->shipyards((int) $now);
                if ($now - ($this->lastCleanup[$universe] ?? 0) >= 60) {
                    $this->clearResearchFlags();
                    $this->lastCleanup[$universe] = $now;
                }
            });
        }
    }

    /** Completes and starts the building queue entries that are due. */
    public function buildings(array $config, int $now): void
    {
        $ids = array_map('intval', array_column(BackgroundWorker::retry(static fn () => Database::fetchAll(
            "SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND destroyed = 0
               AND ((b_building BETWEEN 1 AND ?) OR (b_building = 0 AND b_building_id > '0'))
             ORDER BY id LIMIT " . self::BATCH,
            'planets', [$now]
        )), 'id'));
        if ($ids === []) {
            return;
        }
        // A construction that starts is paid with the resources produced up to now.
        $this->resources->refreshPlanets($ids, $config, microtime(true));
        foreach ($ids as $id) {
            $this->stats['buildings'] += BackgroundWorker::retry(fn (): int => Database::transaction(function () use ($id, $now): int {
                [$planet, $player] = $this->load($id);
                if ($planet === null || $player === null) {
                    return 0;
                }
                return BuildingQueue::process($planet, $player, $now);
            }));
        }
    }

    /** Completes the research whose end time has passed. */
    public function research(int $now): void
    {
        $ids = array_map('intval', array_column(BackgroundWorker::retry(static fn () => Database::fetchAll(
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND b_tech BETWEEN 1 AND ? AND b_tech_id <> 0 ORDER BY id LIMIT ' . self::BATCH,
            'planets', [$now]
        )), 'id'));
        foreach ($ids as $id) {
            $this->stats['research'] += BackgroundWorker::retry(fn (): int => Database::transaction(function () use ($id, $now): int {
                [$planet, $player] = $this->load($id);
                return $planet !== null && $player !== null && ResearchQueue::complete($planet, $player, $now) ? 1 : 0;
            }));
        }
    }

    /** Delivers the ships, defenses and missiles whose build time has passed. */
    public function shipyards(int $now): void
    {
        $planets = BackgroundWorker::retry(static fn () => Database::fetchAll(
            'SELECT p.*, ps.*, pd.* FROM ' . PlanetUnits::JOIN . " WHERE p.universe_id = {{universe}} AND p.destroyed = 0 AND p.b_hangar_id > '' ORDER BY p.id LIMIT " . self::BATCH,
            ''
        ));
        if ($planets === []) {
            return;
        }
        $players = self::players(array_values(array_unique(array_map(static fn (array $planet): int => (int) $planet['id_owner'], $planets))));
        foreach ($planets as $planet) {
            $player = $players[(int) $planet['id_owner']] ?? null;
            if ($player === null) {
                continue;
            }
            // Read without a lock first: most queues have no unit ready at this tick.
            $next = (new Shipyard($planet, $player))->nextUnitAt();
            if ($next === null || $next > $now) {
                continue;
            }
            $this->stats['shipyards'] += BackgroundWorker::retry(fn (): int => Database::transaction(function () use ($planet): int {
                [$locked, $owner] = $this->load((int) $planet['id']);
                if ($locked === null || $owner === null) {
                    return 0;
                }
                $shipyard = new Shipyard($locked, $owner);
                $shipyard->updateQueue();
                $shipyard->save(false);
                return $shipyard->saved ? 1 : 0;
            }));
        }
    }

    /**
     * A research flag left on a player whose planet no longer researches (interrupted request,
     * planet destroyed): cleared, so that a research can start again.
     */
    private function clearResearchFlags(): void
    {
        BackgroundWorker::retry(static fn () => Database::query(
            'UPDATE {{table}}users AS u LEFT JOIN {{table}}planets AS p ON p.id = u.b_tech_planet AND p.universe_id = u.universe_id
             SET u.b_tech_planet = 0
             WHERE u.universe_id = {{universe}} AND u.b_tech_planet <> 0 AND (p.id IS NULL OR p.b_tech_id = 0)',
            ''
        ));
    }

    /**
     * The planet (with its units), locked until the end of the transaction, and its owner with
     * technologies and officers; the messages in the owner's language.
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
     */
    private function load(int $id): array
    {
        $planet = Database::fetch(
            'SELECT p.*, ps.*, pd.* FROM ' . PlanetUnits::JOIN . ' WHERE p.universe_id = {{universe}} AND p.id = ? AND p.destroyed = 0 FOR UPDATE',
            '', [$id]
        );
        if ($planet === null) {
            return [null, null];
        }
        $player = self::players([(int) $planet['id_owner']])[(int) $planet['id_owner']] ?? null;
        if ($player !== null) {
            global $lang;
            $code = Language::resolve($player['lang'] ?? null);
            $lang = $this->languages[$code] ??= Language::strings($code, ['system', 'tech']);
        }
        return [$planet, $player];
    }

    /**
     * Owners with their technologies and officers.
     * @param list<int> $ids
     * @return array<int, array<string, mixed>>
     */
    private static function players(array $ids): array
    {
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $players = [];
        foreach (array_chunk($ids, self::BATCH) as $chunk) {
            foreach (Database::fetchAll(
                'SELECT u.*, t.*, ur.* FROM {{table}}users AS u' . Player::JOIN_RPG . '
                 LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id
                 WHERE u.universe_id = {{universe}} AND u.id IN (' . Database::placeholders(count($chunk)) . ')',
                '', $chunk
            ) as $row) {
                $row['id'] = $row['player_id'] ?? $row['id'];
                $players[(int) $row['id']] = $row;
            }
        }
        return $players;
    }
}
