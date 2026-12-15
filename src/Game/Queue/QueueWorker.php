<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Queue;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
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
    /** @var array<int, float> */
    private array $speed = [];
    private ?float $nextUnit = null;
    private float $backoff = 0.05;

    /** @param list<int> $universes */
    public function nextDeadline(array $universes): ?float
    {
        $next = $this->nextUnit;
        foreach ($universes as $id) {
            $at = Universe::within($id, static fn () => Database::fetchColumn(
                "SELECT MIN(at_time) FROM (
                    SELECT MIN(b_building) AS at_time FROM {{table}}planets
                    WHERE universe_id = {{universe}} AND destroyed = 0
                      AND (b_building > 0 OR (b_building = 0 AND b_building_id > '0'))
                    UNION ALL SELECT MIN(shipyard_due) FROM {{table}}planets
                    WHERE universe_id = {{universe}} AND destroyed = 0 AND shipyard_due > 0
                    UNION ALL SELECT MIN(b_tech) FROM {{table}}planets
                    WHERE universe_id = {{universe}} AND destroyed = 0 AND b_tech > 0 AND b_tech_id <> 0
                ) AS deadlines", ''
            ));
            if ($at !== null && ($next === null || (float) $at < $next)) {
                $next = (float) $at;
            }
        }
        $now = microtime(true);
        if ($next !== null && $next <= $now && array_sum($this->stats) === 0) {
            $this->backoff = min(2.0, $this->backoff * 2);
            return $now + $this->backoff;
        }
        $this->backoff = 0.05;
        return $next;
    }

    private function scheduleUnit(?float $at): void
    {
        if ($at !== null && ($this->nextUnit === null || $at < $this->nextUnit)) {
            $this->nextUnit = ceil($at);
        }
    }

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
        $this->nextUnit = null;
        $this->stats = ['buildings' => 0, 'research' => 0, 'shipyards' => 0];
        foreach ($universes as $universe) {
            Universe::within($universe, function () use ($universe, $now): void {
                global $game_config;
                // Speeds and running events, as the pages see them (build times, costs).
                $game_config = ResourceWorker::settings($universe, (int) $now);
                foreach (json_decode((string) ($game_config[\Xmke\Xnova\Core\Config::EVENTS] ?? '[]'), true) ?: [] as $event) {
                    if ($event['type'] === 'build') {
                        foreach (['starts_at', 'ends_at'] as $key) {
                            if ($event[$key] > $now) {
                                $this->scheduleUnit((float) $event[$key]);
                            }
                        }
                    }
                }
                $speed = (float) $game_config['game_speed'];
                if (($this->speed[$universe] ?? null) !== $speed) {
                    Database::query('UPDATE {{table}} SET shipyard_due = 0 WHERE universe_id = {{universe}}
                        AND destroyed = 0 AND shipyard_due > 0', 'planets');
                    $this->speed[$universe] = $speed;
                }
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
        $this->resources->refreshPlanets($ids, $config, ResourceWorker::databaseTime());
        foreach ($ids as $id) {
            $this->stats['buildings'] += BackgroundWorker::retry(fn (): int => Database::transaction(function () use ($id, $now): int {
                [$planet, $player] = $this->load($id, 'buildings');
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
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND destroyed = 0 AND b_tech BETWEEN 1 AND ? AND b_tech_id <> 0 ORDER BY id LIMIT ' . self::BATCH,
            'planets', [$now]
        )), 'id'));
        foreach ($ids as $id) {
            $this->stats['research'] += BackgroundWorker::retry(fn (): int => Database::transaction(function () use ($id, $now): int {
                [$planet, $player] = $this->load($id, 'research');
                return $planet !== null && $player !== null && ResearchQueue::complete($planet, $player, $now) ? 1 : 0;
            }));
        }
    }

    /** @return \Generator<int, array<string, mixed>> */
    private function activeShipyards(int $now): \Generator
    {
        // A later page may contain the earliest completion.
        $after = 0;
        do {
            $planets = BackgroundWorker::retry(static fn () => Database::fetchAll(
                "SELECT p.id, p.b_hangar_id, p.b_hangar, p.hangar, p.nano_factory, ur.rpg_technocrat, ur.rpg_defender
                 FROM {{table}}planets AS p JOIN {{table}}users_rpg AS ur ON ur.player_id = p.id_owner
                 WHERE p.universe_id = {{universe}} AND p.destroyed = 0 AND p.b_hangar_id > ''
                   AND p.shipyard_due <= ? AND p.id > ? ORDER BY p.id LIMIT " . self::BATCH, '', [$now, $after]
            ));
            foreach ($planets as $planet) {
                $after = (int) $planet['id'];
                yield $planet;
            }
        } while (count($planets) === self::BATCH);
    }

    /** Delivers the ships, defenses and missiles whose build time has passed. */
    public function shipyards(int $now): void
    {
        foreach ($this->activeShipyards($now) as $planet) {
            // Read without a lock first: most queues have no unit ready at this tick.
            $bonuses = ['rpg_technocrat' => $planet['rpg_technocrat'], 'rpg_defender' => $planet['rpg_defender']];
            $next = (new Shipyard($planet, $bonuses))->nextUnitAt();
            if ($next === null || $next > $now) {
                Database::query('UPDATE {{table}} SET shipyard_due = ?
                    WHERE universe_id = {{universe}} AND id = ? AND b_hangar_id = ? AND b_hangar = ?
                      AND hangar = ? AND nano_factory = ? AND shipyard_due <= ?', 'planets',
                    [$next === null ? null : (int) ceil($next), $planet['id'], $planet['b_hangar_id'],
                        $planet['b_hangar'], $planet['hangar'], $planet['nano_factory'], $now]);
                $this->scheduleUnit($next);
                continue;
            }
            $this->stats['shipyards'] += BackgroundWorker::retry(fn (): int => Database::transaction(function () use ($planet): int {
                [$locked, $owner] = $this->load((int) $planet['id'], 'shipyard');
                if ($locked === null || $owner === null) {
                    return 0;
                }
                $shipyard = new Shipyard($locked, $owner);
                $shipyard->updateQueue();
                $shipyard->save(false);
                $this->scheduleUnit($shipyard->nextUnitAt());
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
     * Lock only the planet and the unit tables needed by this queue. Read the owner separately
     * so other planets of the same player can be processed concurrently.
     * @param 'buildings'|'research'|'shipyard' $queue
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
     */
    private function load(int $id, string $queue): array
    {
        [$fields, $ownerFields, $ownerJoin] = match ($queue) {
            'buildings' => [
                'planet_type, b_building, b_building_id, field_current, field_max, metal, crystal, deuterium, '
                    . GameData::selectColumns(Element::TYPE_BUILDING),
                'u.lang, u.xp_miner, u.vacation_mode', '',
            ],
            'research' => [
                'b_tech, b_tech_id', Player::researchColumns(),
                ' LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id',
            ],
            'shipyard' => [
                'b_hangar, b_hangar_id, hangar, nano_factory, ' . implode(', ', [...PlanetUnits::SHIPS, ...PlanetUnits::DEFENSES]),
                'ur.rpg_technocrat, ur.rpg_defender', Player::JOIN_RPG,
            ],
        };
        $from = $queue === 'shipyard' ? PlanetUnits::JOIN : '{{table}}planets AS p';
        $planet = Database::fetch(
            "SELECT p.id, p.id_owner, {$fields} FROM {$from} WHERE p.universe_id = {{universe}} AND p.id = ? AND p.destroyed = 0 FOR UPDATE",
            '', [$id]
        );
        if ($planet === null) {
            return [null, null];
        }
        $player = Database::fetch(
            "SELECT u.id, {$ownerFields} FROM {{table}}users AS u{$ownerJoin} WHERE u.universe_id = {{universe}} AND u.id = ?",
            '', [(int) $planet['id_owner']]
        );
        if ($player !== null && $queue === 'buildings') {
            global $lang;
            $code = Language::resolve($player['lang'] ?? null);
            $lang = $this->languages[$code] ??= Language::strings($code, ['system', 'tech']);
        }
        return [$planet, $player];
    }
}
