<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Planet\PlanetFactory;

/**
 * Reset of the universe of the request: every game row of the universe is deleted, then the
 * kept players get a new player row and a new home planet at their former coordinates.
 *
 * - default: the players active during the last 15 days are kept, the lobby accounts stay;
 * - with $deleteAccounts: only the administrators are kept, and every lobby account without an
 *   administrator role is deleted with its players in the other universes.
 *
 * The universe is emptied and refilled in one transaction: a failure leaves it as it was, and
 * the rows are written to disk once. The triggers and foreign keys of the users rows find their
 * dependent rows already deleted by universe (planets, statistics, technologies) instead of
 * removing them player by player.
 */
final class UniverseReset
{
    /** Players seen during this period are kept by a default reset. */
    public const int ACTIVE_PERIOD = 15 * 24 * 60 * 60;

    /**
     * Game tables emptied for the universe, users last (planets_ships, planets_defense,
     * users_rpg, users_settings and users_mnl follow their parent by foreign key).
     */
    public const array TABLES = [
        'fleet_groups', 'fleets', 'missile_attacks', 'fleet_insurances', 'fleet_commanders',
        'market_convoys', 'market_offers', 'resource_transfers', 'stock_accounts',
        'alliance', 'announcements', 'banned', 'buddy', 'multi', 'declared', 'notes', 'messages',
        'combat_reports', 'combat_log', 'statpoints', 'points_history', 'ip_log', 'sanctions',
        'ticket_messages', 'tickets', 'galaxy', 'moons', 'planets', 'users_tech', 'users',
    ];

    /**
     * @return array{kept: int, accounts: int} players kept in the universe, lobby accounts deleted
     */
    public static function run(bool $deleteAccounts, int $now): array
    {
        $adminAccounts = $deleteAccounts ? self::adminAccounts() : [];
        $kept = $deleteAccounts ? self::administrators($adminAccounts) : self::activePlayers($now);

        Database::transaction(static function () use ($kept): void {
            foreach (self::TABLES as $table) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}}', $table);
            }
            foreach ($kept as $player) {
                self::recreate($player);
            }
            Database::query(
                "UPDATE {{table}} SET config_value = ? WHERE universe_id = {{universe}} AND config_name = 'users_amount'",
                'config', [(string) count($kept)]
            );
        });

        return ['kept' => count($kept), 'accounts' => $deleteAccounts ? self::deleteAccounts($adminAccounts) : 0];
    }

    /**
     * Accounts with an administrator role: lobby administrators and accounts of an
     * administrator player in any universe.
     *
     * @return list<int>
     */
    public static function adminAccounts(): array
    {
        $ids = array_map('intval', array_column(Database::fetchAll(
            'SELECT id FROM {{table}}accounts WHERE lobby_admin = 1
             UNION SELECT account_id FROM {{table}}users WHERE universe_id > 0 AND authlevel >= ? AND account_id IS NOT NULL',
            '', [LEVEL_ADMIN]
        ), 'id'));
        sort($ids);
        return array_values(array_unique($ids));
    }

    /** @return list<array<string, mixed>> */
    private static function activePlayers(int $now): array
    {
        return Database::fetchAll(
            'SELECT u.account_id, u.username, u.lang, u.authlevel, u.galaxy, u.`system`, u.planet, u.register_time, p.name AS planet_name
             FROM {{table}}users AS u JOIN {{table}}planets AS p ON p.id = u.id_planet AND p.universe_id = {{universe}}
             WHERE u.universe_id = {{universe}} AND u.onlinetime > ? AND p.name <> \'\'',
            '', [$now - self::ACTIVE_PERIOD]
        );
    }

    /**
     * Players of the universe with an administrator role or account, whatever their activity.
     *
     * @param list<int> $adminAccounts
     * @return list<array<string, mixed>>
     */
    private static function administrators(array $adminAccounts): array
    {
        $accounts = $adminAccounts === [] ? '0' : implode(', ', array_fill(0, count($adminAccounts), '?'));
        return Database::fetchAll(
            "SELECT u.account_id, u.username, u.lang, u.authlevel, u.galaxy, u.`system`, u.planet, u.register_time, COALESCE(p.name, '') AS planet_name
             FROM {{table}}users AS u LEFT JOIN {{table}}planets AS p ON p.id = u.id_planet AND p.universe_id = {{universe}}
             WHERE u.universe_id = {{universe}} AND u.galaxy > 0 AND (u.authlevel >= ? OR u.account_id IN ({$accounts}))",
            '', [LEVEL_ADMIN, ...$adminAccounts]
        );
    }

    /** New player row and home planet of a kept player (the triggers add its companion rows). */
    private static function recreate(array $player): void
    {
        Database::query(
            'INSERT INTO {{table}} SET universe_id = {{universe}}, `account_id` = ?, `username` = ?, `lang` = ?, `id_planet` = 0, `authlevel` = ?, `galaxy` = ?, `system` = ?, `planet` = ?, `register_time` = ?',
            'users', [$player['account_id'], $player['username'], $player['lang'], $player['authlevel'], $player['galaxy'], $player['system'], $player['planet'], $player['register_time']]
        );
        $playerId = Database::lastInsertId();
        PlanetFactory::createPlanet($player['galaxy'], $player['system'], $player['planet'], $playerId, $player['planet_name'], true);
        $planetId = (int) Database::fetchColumn('SELECT `id` FROM {{table}} WHERE universe_id = {{universe}} AND `id_owner` = ? LIMIT 1', 'planets', [$playerId]);
        Database::query(
            'UPDATE {{table}} SET `id_planet` = ?, `current_planet` = ? WHERE universe_id = {{universe}} AND `id` = ?',
            'users', [$planetId, $planetId, $playerId]
        );
    }

    /**
     * Lobby accounts without an administrator role, their sign-in tokens and their players in
     * the other universes (deleted with everything they own) are deleted.
     *
     * @param list<int> $adminAccounts
     */
    private static function deleteAccounts(array $adminAccounts): int
    {
        // Without any administrator account, nothing tells which accounts to keep: none is deleted.
        if ($adminAccounts === []) {
            return 0;
        }
        $keep = implode(', ', array_fill(0, count($adminAccounts), '?'));
        $players = Database::fetchAll(
            "SELECT universe_id, id FROM {{table}} WHERE universe_id <> {{universe}} AND account_id IS NOT NULL AND account_id NOT IN ({$keep})",
            'users', $adminAccounts
        );
        foreach ($players as $player) {
            Universe::within((int) $player['universe_id'], static fn (): bool => UserDeletion::delete((int) $player['id']));
        }
        Database::query("DELETE FROM {{table}} WHERE account_id NOT IN ({$keep})", 'auth_tokens', $adminAccounts);
        return Database::query("DELETE FROM {{table}} WHERE id NOT IN ({$keep})", 'accounts', $adminAccounts)->rowCount();
    }
}
