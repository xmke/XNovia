<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;

/**
 * Player records (users table rows).
 *
 * Officers and dark matter (rpg_*), account settings and unread message counters (mnl_*) are
 * in users_rpg, users_settings and users_mnl: one row per player keyed by player_id, created by
 * a trigger on users and deleted with the player by their foreign key. Their columns keep their
 * former names, so a player row read with self::JOIN holds them as before. These tables have
 * no universe_id: they are reached through a player id read with the universe filter, or
 * joined to users (alias u). Their column names appear in no other table.
 */
final class Player
{
    /** @var list<string> columns of users_rpg */
    public const array RPG = [
        'rpg_geologist', 'rpg_admiral', 'rpg_engineer', 'rpg_technocrat', 'rpg_spy', 'rpg_constructor',
        'rpg_scientist', 'rpg_commander', 'rpg_points', 'rpg_storekeeper', 'rpg_defender', 'rpg_destroyer',
        'rpg_general', 'rpg_bunker', 'rpg_raider', 'rpg_emperor',
    ];

    /** @var list<string> columns of users_settings */
    public const array SETTINGS = [
        'planet_sort', 'planet_sort_order', 'spy_probe_count', 'settings_tooltiptime', 'settings_fleetactions',
        'settings_allylogo', 'settings_esp', 'settings_wri', 'settings_bud', 'settings_mis',
    ];

    /** @var list<string> columns of users_mnl (new_message, their total, stays in users) */
    public const array MNL = [
        'mnl_alliance', 'mnl_player', 'mnl_attack', 'mnl_spy', 'mnl_exploit', 'mnl_transport',
        'mnl_expedition', 'mnl_general', 'mnl_buildlist',
    ];

    /** Join of the officers (ur) of users AS u. */
    public const string JOIN_RPG = ' JOIN {{table}}users_rpg AS ur ON ur.player_id = u.id';

    /**
     * Joins of the officers (ur) and settings (us) of users AS u: what the pages read on every
     * request. The message counters (users_mnl) are read by the messages page alone (self::MNL).
     */
    public const string JOIN = ' JOIN {{table}}users_rpg AS ur ON ur.player_id = u.id'
        . ' JOIN {{table}}users_settings AS us ON us.player_id = u.id';

    /**
     * The player row completed with its research levels (users_tech) when they are missing.
     *
     * @param array<string, mixed>|mixed $player
     * @return array<string, mixed>|mixed
     */
    public static function withTechnology(mixed $player): mixed
    {
        if (!is_array($player) || !isset($player['id']) || array_key_exists('spy_tech', $player)) {
            return $player;
        }
        return $player + (Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `uid` = ? LIMIT 1;', 'users_tech', [$player['id']]) ?? []);
    }

    /**
     * Player row with its officers (combat, production and cost bonuses), or null.
     *
     * @return array<int|string, mixed>|null
     */
    public static function withOfficers(mixed $id): ?array
    {
        return Database::fetch(
            'SELECT u.*, ur.* FROM {{table}}users AS u' . self::JOIN_RPG . ' WHERE u.universe_id = {{universe}} AND u.id = ?',
            '', [$id]
        );
    }
}
