<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use SensitiveParameter;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;

/**
 * First account of a new installation: lobby administrator, with a player in universe 1
 * (created by the lobby migration) whose home planet is at 1:1:1. It also records the server
 * language (Common\Language::server()), that of the administrator and of every new player.
 */
final class AdminAccount
{
    private const int UNIVERSE = 1;

    public static function exists(): bool
    {
        return Database::fetchColumn('SELECT 1 FROM {{table}} LIMIT 1', 'accounts') !== null;
    }

    public static function create(
        string $name,
        string $email,
        #[SensitiveParameter] string $password,
        string $planetName,
        string $language = Language::DEFAULT_LANGUAGE,
    ): void {
        $now = time();
        $universe = self::UNIVERSE;
        Language::useServer($language);
        $language = Language::server();
        Database::transaction(static function () use ($name, $email, $password, $planetName, $language, $now, $universe): void {
            Database::query(
                'INSERT INTO {{table}} (universe_id, config_name, config_value) VALUES (0, ?, ?)
                 ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)',
                'config', [Language::SERVER_SETTING, $language]
            );
            Database::query(
                'INSERT INTO {{table}} SET `username` = ?, `email` = ?, `password` = ?, `lang` = ?, `lobby_admin` = 1, `register_time` = ?',
                'accounts',
                [$name, $email, Authentication::hash($password), $language, $now]
            );
            $accountId = Database::lastInsertId();
            Database::query(
                "INSERT INTO {{table}} SET `universe_id` = {$universe}, `account_id` = ?, `username` = ?, `lang` = ?, `authlevel` = 3,
                 `galaxy` = 1, `system` = 1, `planet` = 1, `register_time` = ?",
                'users',
                [$accountId, $name, $language, $now]
            );
            $playerId = Database::lastInsertId();
            Database::query(
                "INSERT INTO {{table}} SET `universe_id` = {$universe}, `name` = ?, `id_owner` = ?, `galaxy` = 1, `system` = 1, `planet` = 1,
                 `last_update` = ?, `planet_type` = 1, `image` = 'normaltempplanet02', `diameter` = 12750,
                 `field_max` = 163, `temp_min` = 47, `temp_max` = 87,
                 `metal` = 500, `metal_perhour` = 0, `metal_max` = 1000000,
                 `crystal` = 500, `crystal_perhour` = 0, `crystal_max` = 1000000,
                 `deuterium` = 500, `deuterium_perhour` = 0, `deuterium_max` = 1000000",
                'planets',
                [$planetName, $playerId, $now]
            );
            $planetId = Database::lastInsertId();
            Database::query(
                "UPDATE {{table}} SET `id_planet` = ?, `current_planet` = ? WHERE `universe_id` = {$universe} AND `id` = ?",
                'users', [$planetId, $planetId, $playerId]
            );
            Database::query("INSERT INTO {{table}} SET `universe_id` = {$universe}, `galaxy` = 1, `system` = 1, `planet` = 1, `id_planet` = ?", 'galaxy', [$planetId]);
            Database::query(
                "UPDATE {{table}} SET `config_value` = '1' WHERE `universe_id` = {$universe}
                 AND `config_name` IN ('LastAssignedGalaxyPos', 'LastAssignedSystemPos', 'LastAssignedPlanetPos')",
                'config'
            );
            Database::query("UPDATE {{table}} SET `config_value` = `config_value` + 1 WHERE `universe_id` = {$universe} AND `config_name` = 'users_amount'", 'config');
        });
        \Xmke\Xnova\Core\Config::forgetCache();
    }
}
