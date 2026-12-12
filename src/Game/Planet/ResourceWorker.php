<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Planet;

use Xmke\Xnova\Admin\GameEvents;
use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Player;

/**
 * Background production of the resources (install/resource-worker.php runs it in a loop).
 *
 * Each tick, for each universe:
 *  1. rates(): the planets marked production_dirty get their production computed again in PHP
 *     (ResourceUpdate::production()) and stored: per hour, energy, storage, per second.
 *  2. credit(): the resources produced since produced_at are added by SQL, a few hundred
 *     planets per statement, with the stored rates: never above the storage, never below zero.
 *
 * Concurrency with the pages and the fleets:
 *  - every credit is relative (metal = metal + produced) and computed by the database from the
 *    row it locks, so a debit or a credit made by the game at the same moment (metal = metal - ?)
 *    is never lost, and the game no longer writes absolute resource values;
 *  - the worker's session uses READ COMMITTED and short transactions: a chunk locks only the
 *    rows it changes, for a few milliseconds, in id order; a deadlock or a lock wait timeout
 *    is retried, and a lost connection opened again;
 *  - the worker never waits for a planet another transaction holds (a battle locks its target
 *    while it is computed, a page while it pays): its chunks lock their rows with SKIP LOCKED
 *    and leave a held planet to the next tick (produced_at keeps its credit exact). Otherwise
 *    one held planet stopped the whole tick for up to innodb_lock_wait_timeout per attempt.
 *    refreshPlanets() (queue and fleet workers, before a payment) waits instead: it must see
 *    the planet up to date;
 *  - a planet marked while its rates are computed stays marked (production_dirty is cleared only
 *    when it still holds the value read), and is not credited until its rates are computed:
 *    the time since its last credit is then counted with the new production, as the pages did.
 *
 * Planets of the players seen in the last minutes, and the planets targeted by a fleet that
 * arrives soon, are credited at every tick; the others every idleInterval seconds (fewer row
 * writes, hence less disk and binary log). A full sweep computes every rate again every
 * sweepInterval seconds, in case a change was not marked.
 */
final class ResourceWorker
{
    /** Planets per credit statement: short locks. */
    public const int CHUNK = 500;
    /** Planets whose rates are computed per batch. */
    public const int RATES_BATCH = 500;

    /** @var array<int, string> universe => signature of the settings the rates depend on */
    private array $signatures = [];
    /** @var array<int, float> universe => time of the last idle credit */
    private array $lastIdle = [];
    /** @var array<int, float> universe => time of the last full sweep */
    private array $lastSweep = [];

    /** @var array{credited: int, rates: int, statements: int} counters of the last tick */
    public array $stats = ['credited' => 0, 'rates' => 0, 'statements' => 0];

    public function __construct(
        private readonly float $idleInterval = 30.0,
        private readonly float $sweepInterval = 300.0,
        private readonly int $activeSeconds = 900,
        private readonly int $fleetLookahead = 120,
    ) {
    }

    /**
     * One pass over every given universe.
     * @param list<int> $universes
     */
    public function tick(array $universes, float $now): void
    {
        $this->stats = ['credited' => 0, 'rates' => 0, 'statements' => 0];
        foreach ($universes as $universe) {
            Universe::within($universe, function () use ($universe, $now): void {
                $this->tickUniverse($universe, $now);
            });
        }
    }

    private function tickUniverse(int $universe, float $now): void
    {
        $config = self::settings($universe, (int) $now);
        // Settings or events that change every production: every planet is computed again.
        $signature = self::signature($config);
        if (($this->signatures[$universe] ?? null) !== $signature) {
            if (isset($this->signatures[$universe])) {
                $this->retry(static fn () => Database::query(
                    'UPDATE {{table}} SET ' . ResourceUpdate::INVALIDATE . ' WHERE universe_id = {{universe}} AND destroyed = 0', 'planets'
                ));
            }
            $this->signatures[$universe] = $signature;
        }

        $sweep = $now - ($this->lastSweep[$universe] ?? 0) >= $this->sweepInterval;
        $this->rates($config, $sweep);
        if ($sweep) {
            $this->lastSweep[$universe] = $now;
        }

        if ($now - ($this->lastIdle[$universe] ?? 0) >= $this->idleInterval) {
            $this->creditAll($now);
            $this->lastIdle[$universe] = $now;
        } else {
            $this->creditActive($now);
        }
    }

    /**
     * Settings of the universe as the game pages see them: running production events applied.
     * Read again at every tick (the cache file is rewritten when the settings change).
     * @return array<string, string>
     */
    public static function settings(int $universe, int $now): array
    {
        Config::forgetMemory();
        GameEvents::forget();
        $config = Config::forUniverse($universe);
        GameEvents::apply($config, $now);
        return $config;
    }

    /** Settings the stored rates depend on. */
    public static function signature(array $config): string
    {
        $keys = ['resource_multiplier', 'energy_multiplier', 'metal_basic_income', 'crystal_basic_income', 'deuterium_basic_income'];
        return implode('|', array_map(static fn (string $key): string => (string) ($config[$key] ?? ''), $keys));
    }

    /**
     * Computes and stores the production of the marked planets (every planet on a sweep).
     * On a sweep, a planet whose values did not change is not written.
     */
    public function rates(array $config, bool $sweep = false, ?array $ids = null, bool $skipLocked = true): void
    {
        if ($ids === []) {
            return;
        }
        $after = 0;
        do {
            $where = $sweep ? 'p.id > ?' : 'p.production_dirty > 0 AND p.id > ?';
            $parameters = [$after];
            if ($ids !== null) {
                $where .= ' AND p.id IN (' . Database::placeholders(count($ids)) . ')';
                array_push($parameters, ...$ids);
            }
            $planets = $this->retry(static fn () => Database::fetchAll(
                'SELECT p.id, p.id_owner, p.planet_type, p.production_dirty, p.temp_max, p.metal_store, p.crystal_store, p.deuterium_store,
                p.metal_mine, p.crystal_mine, p.deuterium_synthesizer, p.solar_plant, p.fusion_plant, ps.solar_satellite,
                p.metal_max, p.crystal_max, p.deuterium_max, p.energy_max, p.energy_used, p.metal_perhour, p.crystal_perhour,
                p.deuterium_perhour, p.metal_rate, p.crystal_rate, p.deuterium_rate, ' . PlanetUnits::PRODUCTION_PERCENTAGES . ' FROM ' . PlanetUnits::JOIN_SHIPS . " WHERE p.universe_id = {{universe}} AND p.destroyed = 0 AND {$where} ORDER BY p.id LIMIT " . self::RATES_BATCH,
                '', $parameters
            ));
            if ($planets === []) {
                return;
            }
            $after = (int) end($planets)['id'];
            $players = self::players(array_values(array_unique(array_map(static fn (array $p): int => (int) $p['id_owner'], $planets))));
            $rows = [];
            foreach ($planets as $planet) {
                $values = ResourceUpdate::production($planet, $players[(int) $planet['id_owner']] ?? [], $config);
                if ((int) $planet['production_dirty'] === 0 && !self::changed($planet, $values)) {
                    continue;
                }
                $rows[] = [(int) $planet['id'], (int) $planet['production_dirty'], $values];
            }
            if ($rows !== []) {
                $this->storeRates($rows, $skipLocked);
            }
        } while (count($planets) === self::RATES_BATCH);
    }

    /**
     * Stores the production of a batch of planets in one statement (one commit). With
     * $skipLocked, a planet held by another transaction stays marked: computed at the next tick.
     * @param list<array{0: int, 1: int, 2: array<string, float|int>}> $rows id, production_dirty read, values
     */
    private function storeRates(array $rows, bool $skipLocked = true): void
    {
        if (!$skipLocked) {
            $this->retry(fn () => $this->updateRates($rows));
            return;
        }
        $this->retry(fn () => Database::transaction(function () use ($rows): void {
            $free = array_flip(self::lockFree(array_map(static fn (array $row): int => $row[0], $rows)));
            $rows = array_values(array_filter($rows, static fn (array $row): bool => isset($free[$row[0]])));
            if ($rows !== []) {
                $this->updateRates($rows);
            }
        }));
    }

    /** @param list<array{0: int, 1: int, 2: array<string, float|int>}> $rows */
    private function updateRates(array $rows): void
    {
        $columns = array_keys($rows[0][2]);
        $select = [];
        $parameters = [];
        foreach ($rows as $index => [$id, $dirty, $values]) {
            $fields = ['? AS id', '? AS dirty'];
            foreach ($columns as $column) {
                $fields[] = '? AS `' . $column . '`';
            }
            // Column names on the first row only (UNION takes them from it).
            $select[] = 'SELECT ' . ($index === 0 ? implode(', ', $fields) : implode(', ', array_fill(0, count($fields), '?')));
            // Strings: PDO binds every other value as a string anyway, and floats keep their digits.
            array_push($parameters, $id, $dirty, ...array_map(static fn ($value): string => (string) $value, array_values($values)));
        }
        $set = array_map(static fn (string $column): string => "p.`{$column}` = v.`{$column}`", $columns);
        // Cleared only if nobody marked the planet meanwhile: otherwise computed again.
        // A planet never credited (new) counts its production from its creation.
        $set[] = 'p.production_dirty = IF(p.production_dirty = v.dirty, 0, p.production_dirty)';
        $set[] = 'p.produced_at = IF(p.produced_at = 0, COALESCE(p.last_update, ?), p.produced_at)';
        $parameters[] = time();
        // Run inside the caller's transaction, or retried alone (autocommit).
        Database::query(
            'UPDATE {{table}}planets AS p JOIN (' . implode(' UNION ALL ', $select) . ') AS v ON v.id = p.id
             SET ' . implode(', ', $set) . ' WHERE p.universe_id = {{universe}}',
            '', $parameters
        );
        $this->stats['rates'] += count($rows);
        $this->stats['statements']++;
    }

    /** Whether the stored production differs from the one just computed. */
    private static function changed(array $planet, array $values): bool
    {
        foreach ($values as $column => $value) {
            if (abs((float) $planet[$column] - (float) $value) > 1e-9) {
                return true;
            }
        }
        return false;
    }

    /**
     * Officers and energy technology of the owners.
     * @param list<int> $ids
     * @return array<int, array<string, mixed>>
     */
    private static function players(array $ids): array
    {
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $rows = Database::fetchAll(
            'SELECT u.id, t.energy_tech, ur.rpg_geologist, ur.rpg_engineer, ur.rpg_storekeeper
             FROM {{table}}users AS u' . Player::JOIN_RPG . '
             LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id
             WHERE u.universe_id = {{universe}} AND u.id IN (' . Database::placeholders(count($ids)) . ')',
            '', $ids
        );
        $players = [];
        foreach ($rows as $row) {
            $players[(int) $row['id']] = $row;
        }
        return $players;
    }

    /**
     * Assignments that add the resources produced between produced_at and :now (first
     * parameter, repeated), as the pages did: a full storage produces nothing, production never
     * goes above the storage nor below zero (fusion plants consume deuterium).
     */
    private static function creditSet(): string
    {
        $set = [];
        foreach (['metal', 'crystal', 'deuterium'] as $type) {
            $set[] = "`{$type}` = IF(`{$type}` >= `{$type}_max`, `{$type}`,"
                . " LEAST(`{$type}_max`, GREATEST(0, `{$type}` + (? - produced_at) * `{$type}_rate`)))";
        }
        // Assigned last: the expressions above read the previous value.
        $set[] = 'produced_at = ?';
        return implode(', ', $set);
    }

    /** Credits every producing planet of the universe, by ranges of ids. */
    public function creditAll(float $now): void
    {
        $bounds = $this->retry(static fn () => Database::fetch(
            'SELECT MIN(id) AS low, MAX(id) AS high FROM {{table}} WHERE universe_id = {{universe}} AND planet_type = 1 AND destroyed = 0',
            'planets'
        ));
        if ($bounds === null || $bounds['low'] === null) {
            return;
        }
        for ($low = (int) $bounds['low'], $high = (int) $bounds['high']; $low <= $high; $low += self::CHUNK) {
            $this->stats['credited'] += $this->retry(fn (): int => Database::transaction(function () use ($low, $now): int {
                // Due planets of the range not held by another transaction, locked in id order.
                $ids = array_map('intval', array_column(Database::fetchAll(
                    'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id BETWEEN ? AND ? AND planet_type = 1
                       AND destroyed = 0 AND production_dirty = 0 AND produced_at < ? ORDER BY id FOR UPDATE SKIP LOCKED',
                    'planets', [$low, $low + self::CHUNK - 1, $now]
                ), 'id'));
                return $ids === [] ? 0 : $this->credit($ids, $now);
            }));
        }
    }

    /**
     * Credits the planets that someone may look at now: those of the players seen in the last
     * activeSeconds, and the targets of the fleets that arrive within fleetLookahead seconds.
     */
    public function creditActive(float $now): void
    {
        $ids = $this->retry(fn () => Database::fetchAll(
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND onlinetime >= ?',
            'users', [(int) $now - $this->activeSeconds]
        ));
        $owners = array_map(static fn (array $row): int => (int) $row['id'], $ids);
        $planets = [];
        if ($owners !== []) {
            foreach (array_chunk($owners, self::CHUNK) as $chunk) {
                foreach ($this->retry(static fn () => Database::fetchAll(
                    'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id_owner IN (' . Database::placeholders(count($chunk)) . ') AND planet_type = 1 AND destroyed = 0',
                    'planets', $chunk
                )) as $row) {
                    $planets[(int) $row['id']] = true;
                }
            }
        }
        foreach ($this->retry(fn () => Database::fetchAll(
            'SELECT DISTINCT p.id FROM {{table}}fleets AS f
             JOIN {{table}}planets AS p ON p.universe_id = f.universe_id AND p.galaxy = f.fleet_end_galaxy
                AND p.system = f.fleet_end_system AND p.planet = f.fleet_end_planet AND p.planet_type = 1
             WHERE f.universe_id = {{universe}} AND f.fleet_mess = 0 AND f.fleet_start_time <= ?',
            '', [(int) $now + $this->fleetLookahead]
        )) as $row) {
            $planets[(int) $row['id']] = true;
        }
        $this->creditIds(array_keys($planets), $now);
    }

    /**
     * Brings the resources of these planets up to $now: their production computed if marked,
     * then credited. For the queue worker, before a construction is paid.
     * @param list<int> $ids
     */
    public function refreshPlanets(array $ids, array $config, float $now): void
    {
        $this->rates($config, false, $ids, false);
        $this->creditIds($ids, $now, false);
    }

    /**
     * @param list<int> $ids
     * @param bool $skipLocked leave the planets held by another transaction to the next tick
     */
    private function creditIds(array $ids, float $now, bool $skipLocked = true): void
    {
        $ids = array_values(array_unique($ids));
        sort($ids); // stable lock order
        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            $this->stats['credited'] += $skipLocked
                ? $this->retry(fn (): int => Database::transaction(function () use ($chunk, $now): int {
                    $free = self::lockFree($chunk);
                    return $free === [] ? 0 : $this->credit($free, $now);
                }))
                : $this->retry(fn (): int => $this->credit($chunk, $now));
        }
    }

    /**
     * Locks the given planets that no other transaction holds (call inside a transaction), in
     * id order, without waiting for the others.
     * @param list<int> $ids
     * @return list<int> ids locked
     */
    private static function lockFree(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        return array_map('intval', array_column(Database::fetchAll(
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id IN (' . Database::placeholders(count($ids)) . ')
             ORDER BY id FOR UPDATE SKIP LOCKED',
            'planets', $ids
        ), 'id'));
    }

    /**
     * Adds the production up to $now to these planets (guarded: a marked or already credited
     * planet is left as it is).
     * @param list<int> $ids
     * @return int planets credited
     */
    private function credit(array $ids, float $now): int
    {
        $statement = Database::query(
            'UPDATE {{table}} SET ' . self::creditSet() . '
             WHERE universe_id = {{universe}} AND id IN (' . Database::placeholders(count($ids)) . ')
               AND destroyed = 0 AND production_dirty = 0 AND produced_at < ?',
            'planets', [$now, $now, $now, $now, ...$ids, $now]
        );
        $this->stats['statements']++;
        return $statement->rowCount();
    }

    /**
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    private function retry(callable $operation): mixed
    {
        return BackgroundWorker::retry($operation);
    }

    /** Session settings of the worker's connection. */
    public static function prepareSession(): void
    {
        BackgroundWorker::prepareSession();
    }
}
