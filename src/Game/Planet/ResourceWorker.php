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
 * Maintain production rates. MySQL projects balances between mutations.
 * Explicit checkpoints remain available to --once and fleet/queue transactions.
 */
final class ResourceWorker
{
    /** Planets per credit statement: short locks. */
    public const int CHUNK = 500;
    /** Planets whose rates are computed per batch. */
    public const int RATES_BATCH = 500;

    /** @var array<int, string> universe => signature of the settings the rates depend on */
    private array $signatures = [];
    /** Earliest sweep or production event across universes. */
    private ?float $next = null;
    /** @var array<int, float> universe => time of the last full sweep */
    private array $lastSweep = [];
    /** @var array<int, list<int>> */
    private array $skipped = [];

    /** @var array{credited: int, rates: int, statements: int} counters of the last tick */
    public array $stats = ['credited' => 0, 'rates' => 0, 'statements' => 0];

    public function __construct(
        private readonly float $sweepInterval = 300.0,
    ) {
    }

    /**
     * One pass over every given universe.
     * @param list<int> $universes
     */
    public function tick(array $universes, float $now, bool $checkpoint = false): void
    {
        $this->next = null;
        $this->stats = ['credited' => 0, 'rates' => 0, 'statements' => 0];
        foreach ($universes as $universe) {
            Universe::within($universe, function () use ($universe, $now, $checkpoint): void {
                $this->tickUniverse($universe, $now);
                if ($checkpoint) {
                    $this->creditAll(self::databaseTime());
                }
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
        $retry = $this->skipped[$universe] ?? [];
        $this->skipped[$universe] = [];
        if (!$sweep && $retry !== []) {
            $this->rates($config, true, $retry);
        }
        $this->rates($config, $sweep);
        if ($sweep) {
            $this->lastSweep[$universe] = $now;
        }

        $this->schedule($this->lastSweep[$universe] + $this->sweepInterval);
        foreach (json_decode((string) ($config[Config::EVENTS] ?? '[]'), true) ?: [] as $event) {
            if ($event['type'] === 'production') {
                foreach (['starts_at', 'ends_at'] as $key) {
                    if ($event[$key] > $now) {
                        $this->schedule((float) $event[$key]);
                    }
                }
            }
        }
    }

    private function schedule(float $at): void
    {
        $this->next = min($this->next ?? INF, $at);
    }

    public static function databaseTime(): float
    {
        return (float) Database::fetchColumn('SELECT ' . LiveResources::NOW, '');
    }

    public function nextDeadline(): ?float
    {
        return $this->next;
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
        $config['__rate_time'] = $now;
        return $config;
    }

    public static function boundary(array $config, int $now): int
    {
        $next = PHP_INT_MAX;
        foreach (json_decode((string) ($config[Config::EVENTS] ?? '[]'), true) ?: [] as $event) {
            if ($event['type'] === 'production') {
                foreach (['starts_at', 'ends_at'] as $key) {
                    if ($event[$key] > $now) {
                        $next = min($next, (int) $event[$key]);
                    }
                }
            }
        }
        return $next === PHP_INT_MAX ? 0 : $next;
    }

    /** Settings the stored rates depend on. */
    public static function signature(array $config): string
    {
        $keys = ['resource_multiplier', 'energy_multiplier', 'metal_basic_income', 'crystal_basic_income', 'deuterium_basic_income'];
        return self::boundary($config, (int) ($config['__rate_time'] ?? time())) . '|' . implode('|', array_map(static fn (string $key): string => (string) ($config[$key] ?? ''), $keys));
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
        $boundary = self::boundary($config, (int) ($config['__rate_time'] ?? time()));
        $after = 0;
        do {
            $where = $sweep ? 'p.id > ?' : 'p.production_dirty > 0 AND p.id > ?';
            $parameters = [$after];
            if ($ids !== null) {
                $where .= ' AND p.id IN (' . Database::placeholders(count($ids)) . ')';
                array_push($parameters, ...$ids);
            }
            $planets = $this->retry(static fn () => Database::fetchAll(
                'SELECT p.id, p.id_owner, p.planet_type, p.production_dirty, p.production_version, p.rate_until, p.temp_max, p.metal_store, p.crystal_store, p.deuterium_store,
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
                $values['rate_until'] = $boundary;
                if ((int) $planet['production_dirty'] === 0 && !self::changed($planet, $values)) {
                    continue;
                }
                $rows[] = [(int) $planet['id'], (int) $planet['production_dirty'], $values, (int) $planet['production_version']];
            }
            if ($rows !== []) {
                $this->storeRates($rows, $skipLocked);
            }
        } while (count($planets) === self::RATES_BATCH);
    }

    /**
     * Stores the production of a batch of planets in one transaction. With
     * $skipLocked, a planet held by another transaction stays marked: computed at the next tick.
     * @param list<array{0: int, 1: int, 2: array<string, float|int>, 3: int}> $rows id, production_dirty read, values
     */
    private function storeRates(array $rows, bool $skipLocked = true): void
    {
        if (!$skipLocked) {
            $this->retry(fn () => Database::transaction(fn () => $this->updateRates($rows)));
            return;
        }
        $this->retry(fn () => Database::transaction(function () use ($rows): void {
            $free = array_flip(self::lockFree(array_map(static fn (array $row): int => $row[0], $rows)));
            if (count($free) < count($rows)) {
                foreach ($rows as [$id]) {
                    if (!isset($free[$id])) {
                        $this->skipped[Universe::id()][] = $id;
                    }
                }
                $this->schedule(microtime(true) + 0.25);
            }
            $rows = array_values(array_filter($rows, static fn (array $row): bool => isset($free[$row[0]])));
            if ($rows !== []) {
                $this->updateRates($rows);
            }
        }));
    }

    /** @param list<array{0: int, 1: int, 2: array<string, float|int>, 3: int}> $rows */
    private function updateRates(array $rows): void
    {
        // Close the old rate interval under the same row locks as the rate change.
        // A separate statement avoids relying on assignment order in a joined UPDATE.
        $ids = array_column($rows, 0);
        $set = LiveResources::checkpoint();
        Database::query('UPDATE {{table}} SET ' . implode(', ', $set)
            . ' WHERE universe_id = {{universe}} AND id IN (' . Database::placeholders(count($ids)) . ')'
            . ' AND produced_at > 0 AND produced_at < ' . LiveResources::NOW, 'planets', $ids);
        $this->stats['statements']++;
        $columns = array_keys($rows[0][2]);
        $select = [];
        $parameters = [];
        foreach ($rows as $index => [$id, $dirty, $values, $version]) {
            $fields = ['? AS id', '? AS dirty', '? AS revision'];
            foreach ($columns as $column) {
                $fields[] = '? AS `' . $column . '`';
            }
            // Column names on the first row only (UNION takes them from it).
            $select[] = 'SELECT ' . ($index === 0 ? implode(', ', $fields) : implode(', ', array_fill(0, count($fields), '?')));
            // Strings: PDO binds every other value as a string anyway, and floats keep their digits.
            array_push($parameters, $id, $dirty, $version, ...array_map(static fn ($value): string => (string) $value, array_values($values)));
        }
        $set = array_map(static fn (string $column): string => "p.`{$column}` = v.`{$column}`", $columns);
        // Cleared only if nobody marked the planet meanwhile: otherwise computed again.
        // A planet never credited (new) counts its production from its creation.
        $set[] = 'p.production_dirty = 0';
        $set[] = 'p.production_version = p.production_version + 1';
        $set[] = 'p.produced_at = IF(p.produced_at = 0, COALESCE(NULLIF(p.last_update, 0), ' . LiveResources::NOW . '), p.produced_at)';
        // A concurrent invalidation leaves this row marked for the next pass.
        Database::query(
            'UPDATE {{table}}planets AS p JOIN (' . implode(' UNION ALL ', $select) . ') AS v ON v.id = p.id
             SET ' . implode(', ', $set) . ' WHERE p.universe_id = {{universe}} AND p.production_dirty = v.dirty AND p.production_version = v.revision',
            '', $parameters
        );
        $this->stats['rates'] += count($rows);
        $this->stats['statements']++;
    }

    /** Caller holds a transaction. Settle the old rates before changing any production input. */
    public static function changeSettings(int $id, int $owner, array $settings, array $config): array
    {
        $allowed = array_map('trim', explode(',', PlanetUnits::PRODUCTION_PERCENTAGES));
        foreach ($settings as $column => $value) {
            if (!in_array($column, $allowed, true) || !is_int($value) || $value < 0 || $value > 10) {
                throw new \InvalidArgumentException('Invalid production setting');
            }
        }
        $read = static fn () => Database::fetch('SELECT p.planet_type, p.temp_max, p.metal_store, p.crystal_store,
            p.deuterium_store, p.metal_mine, p.crystal_mine, p.deuterium_synthesizer, p.solar_plant, p.fusion_plant,
            ps.solar_satellite, p.metal, p.crystal, p.deuterium, p.metal_rate, p.crystal_rate, p.deuterium_rate,
            p.energy_max, p.energy_used, p.metal_max, p.crystal_max, p.deuterium_max, p.produced_at,
            ' . PlanetUnits::PRODUCTION_PERCENTAGES . ' FROM ' . PlanetUnits::JOIN_SHIPS
            . ' WHERE p.universe_id = {{universe}} AND p.id = ? AND p.id_owner = ?
                AND p.destroyed = 0 AND p.planet_type = 1 FOR UPDATE', '', [$id, $owner]);
        $planet = $read();
        if (!$planet) {
            return [];
        }
        $values = $settings + ResourceUpdate::production($settings + $planet, self::players([$owner])[$owner], $config);
        $values['rate_until'] = self::boundary($config, time());
        $set = LiveResources::checkpoint();
        foreach (array_keys($values) as $column) {
            $set[] = Database::identifier($column) . ' = ?';
        }
        Database::query('UPDATE {{table}} SET ' . implode(', ', $set)
            . ', production_dirty = 0, production_version = production_version + 1
               WHERE universe_id = {{universe}} AND id = ? AND id_owner = ?', 'planets', [...array_values($values), $id, $owner]);
        return $read() ?? [];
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
                       AND destroyed = 0 AND production_dirty = 0 AND (rate_until = 0 OR rate_until >= ?) AND produced_at < ? ORDER BY id FOR UPDATE SKIP LOCKED',
                    'planets', [$low, $low + self::CHUNK - 1, $now, $now]
                ), 'id'));
                return $ids === [] ? 0 : $this->credit($ids, $now);
            }));
        }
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
               AND destroyed = 0 AND production_dirty = 0 AND (rate_until = 0 OR rate_until >= ?) AND produced_at < ?',
            'planets', [$now, $now, $now, $now, ...$ids, $now, $now]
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
