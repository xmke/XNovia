<?php

declare(strict_types=1);

namespace Xmke\Xnova\Lobby;

use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;

/**
 * Universes listed in the lobby: creation and settings (lobby administration), and the rules
 * to join and enter them.
 */
final class Universes
{
    /** @return list<array<string, mixed>> every universe, newest first */
    public static function all(): array
    {
        return Database::fetchAll('SELECT id, name, created_at, opens_at, registration_open, archived_at
             FROM {{table}} ORDER BY archived_at <> 0, id DESC', 'universes');
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        // Kept with the lobby settings (Config::UNIVERSES): no query on the pages.
        $cached = json_decode((string) (Config::forUniverse(0)[Config::UNIVERSES] ?? 'null'), true);
        if (!is_array($cached)) {
            return Database::fetch('SELECT id, name, opens_at, registration_open, archived_at FROM {{table}} WHERE id = ?', 'universes', [$id]);
        }
        foreach ($cached as $universe) {
            if ((int) $universe['id'] === $id) {
                return $universe;
            }
        }
        return null;
    }

    public static function isArchived(array $universe): bool
    {
        return (int) $universe['archived_at'] > 0;
    }

    public static function isOpen(array $universe, int $now): bool
    {
        return !self::isArchived($universe) && (int) $universe['opens_at'] <= $now;
    }

    /**
     * New players are accepted: registration open, opening date reached and not archived. The lobby
     * administrators may join before the opening date to prepare the universe.
     */
    public static function acceptsPlayers(array $universe, int $now, bool $lobbyAdmin = false): bool
    {
        return !self::isArchived($universe) && (int) $universe['registration_open'] === 1
            && ($lobbyAdmin || (int) $universe['opens_at'] <= $now);
    }

    /**
     * Whether a player may enter: the universe is open, or the player belongs to its staff
     * (or administers the lobby) and prepares it before the opening date.
     *
     * @param array<string, mixed>|null $player users row of the account in this universe
     */
    public static function canEnter(array $universe, ?array $player, bool $lobbyAdmin, int $now): bool
    {
        if ($player === null || self::isArchived($universe)) {
            return false;
        }
        return self::isOpen($universe, $now) || $lobbyAdmin || (int) $player['authlevel'] > 0;
    }

    /**
     * Create a universe with the default settings overridden by $settings.
     *
     * @param array<string, string> $settings editable settings (UniverseSettings::EDITABLE)
     */
    public static function create(string $name, int $opensAt, bool $registrationOpen, array $settings): int
    {
        $id = Database::transaction(static function () use ($name, $opensAt, $registrationOpen, $settings): int {
            Database::query(
                'INSERT INTO {{table}} (name, created_at, opens_at, registration_open) VALUES (?, ?, ?, ?)',
                'universes', [$name, time(), $opensAt, (int) $registrationOpen]
            );
            $id = Database::lastInsertId();
            $values = array_merge(UniverseSettings::DEFAULTS, ['game_disable' => '0'], $settings);
            foreach ($values as $setting => $value) {
                Database::query(
                    'INSERT INTO {{table}} (universe_id, config_name, config_value) VALUES (?, ?, ?)',
                    'config', [$id, $setting, (string) $value]
                );
            }
            return $id;
        });
        Config::forgetCache(); // the universes are kept with the lobby settings
        return $id;
    }

    /** @param array<string, string> $settings */
    public static function update(int $id, string $name, int $opensAt, bool $registrationOpen, array $settings): void
    {
        // Stock exchange switched on again: no close is paid for the days it was off.
        if (($settings['stock_enabled'] ?? '0') === '1' && (Config::forUniverse($id)['stock_enabled'] ?? '0') !== '1') {
            Database::query(
                "DELETE FROM {{table}} WHERE universe_id = ? AND config_name IN ('stock_closed_at', 'stock_rate')",
                'config', [$id]
            );
        }
        Database::query(
            'UPDATE {{table}} SET name = ?, opens_at = ?, registration_open = ? WHERE id = ?',
            'universes', [$name, $opensAt, (int) $registrationOpen, $id]
        );
        foreach ($settings as $setting => $value) {
            Config::set($setting, $value, $id);
        }
        Config::forgetCache(); // the universes are kept with the lobby settings
    }

    /** Close a universe for good: the lobby only shows its final ranking. */
    public static function archive(int $id): void
    {
        Database::query('UPDATE {{table}} SET archived_at = ?, registration_open = 0 WHERE id = ? AND archived_at = 0', 'universes', [time(), $id]);
        Config::forgetCache(); // the universes are kept with the lobby settings
    }

    /**
     * Number of players and players seen in the last 15 minutes, by universe id.
     *
     * @return array<int, array{players: int, online: int}>
     */
    public static function population(): array
    {
        $counts = [];
        $rows = Database::fetchAll(
            'SELECT universe_id, COUNT(*) AS players, SUM(onlinetime > UNIX_TIMESTAMP() - 900) AS online
             FROM {{table}} WHERE authlevel < 3 GROUP BY universe_id',
            'users'
        );
        foreach ($rows as $row) {
            $counts[(int) $row['universe_id']] = ['players' => (int) $row['players'], 'online' => (int) $row['online']];
        }
        return $counts;
    }

    /**
     * Ranking of a universe (total points), best first.
     *
     * @return list<array<string, mixed>>
     */
    public static function ranking(int $universe, int $limit): array
    {
        return Universe::within($universe, static fn (): array => Database::fetchAll(
            'SELECT u.username, s.total_points, s.total_rank, a.ally_name
             FROM {{table}}statpoints AS s
             JOIN {{table}}users AS u ON u.id = s.id_owner AND u.universe_id = {{universe}}
             LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id AND a.universe_id = {{universe}}
             WHERE s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1 AND u.authlevel < 3
             ORDER BY s.total_points DESC, s.id_owner LIMIT ' . max(1, $limit),
            ''
        ));
    }
}
